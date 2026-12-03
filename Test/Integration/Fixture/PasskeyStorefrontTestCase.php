<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Integration\Fixture;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignIn\Model\Session\SignInStampInterface;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\WebAuthn\Test\Fixture\SoftwareAuthenticator;
use Laminas\Http\Header\HeaderInterface;
use Laminas\Http\Headers;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * One browser with a software passkey device on a storefront at https://passkeys.example.test, across several
 * requests, with the enforcing test method in the method pool
 *
 * Every endpoint is called as the storefront's scripts call it: a form post of the session's form key and of the
 * device's answer as a JSON string. Each request after the first starts from an empty request and response, as the
 * browser's next request does, while the session goes on.
 */
abstract class PasskeyStorefrontTestCase extends AbstractController
{
    /**
     * The origin of the storefront; each test that runs a ceremony configures it as the store's secure base URL
     *
     * The test framework applies configuration attributes of the test method only, never of the class.
     */
    protected const ORIGIN = 'https://passkeys.example.test';

    /**
     * The password the customer data fixture gives every customer
     */
    protected const PASSWORD = 'password';

    /**
     * @var MethodsWithTestApp
     */
    private MethodsWithTestApp $methods;

    /**
     * @var SentMails
     */
    protected SentMails $mails;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->methods = MethodsWithTestApp::install();
        $this->mails = SentMails::capture();
        $this->object(PasswordCheckRegistry::class)->_resetState();
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $this->object(SignInFlowInterface::class)->cancelPending();
        $this->session()->logout();
        $this->object(SignInStampInterface::class)->clear();
        $this->object(PasswordCheckRegistry::class)->_resetState();
        $this->object(ManagerInterface::class)->getMessages(true);
        $this->mails->stop();
        $this->methods->restore();
        parent::tearDown();
    }

    /**
     * A new passkey device of the storefront's origin
     *
     * @return SoftwareAuthenticator
     */
    protected function device(): SoftwareAuthenticator
    {
        return new SoftwareAuthenticator(self::ORIGIN);
    }

    /**
     * Add a passkey from the account of a customer who just signed in, then sign the customer out
     *
     * @param int $customerId
     * @param SoftwareAuthenticator $device
     * @return void
     */
    protected function registerPasskey(int $customerId, SoftwareAuthenticator $device): void
    {
        $this->signedInMinutesAgo($customerId, 1);
        $this->postForm('customersignin/passkey/registerOptions');
        $options = $this->json()['options'] ?? null;
        self::assertIsArray($options, 'The account gets creation options');
        $this->nextRequest();
        $this->postCredential('customersignin/passkey/register', $device->create($options), ['label' => 'Laptop']);
        self::assertTrue($this->json()['ok'] ?? null, 'The passkey is added');
        $this->session()->logout();
        $this->nextRequest();
    }

    /**
     * Sign in with a passkey device as the sign-in page does, without an address
     *
     * @param SoftwareAuthenticator $device
     * @return void
     */
    protected function signInWithPasskey(SoftwareAuthenticator $device): void
    {
        $this->postForm('customersignin/passkey/signInOptions');
        $options = $this->json()['options'] ?? null;
        self::assertIsArray($options, 'The sign-in page gets request options');
        $this->nextRequest();
        $this->postCredential('customersignin/passkey/signIn', $device->get($options));
    }

    /**
     * Enrol a factor of the enforcing test method for a customer, which gives them a second step
     *
     * @param int $customerId
     * @return void
     */
    protected function enrolSecondStep(int $customerId): void
    {
        $this->object(FactorEnrolmentInterface::class)
            ->enrol($customerId, EnforcingTestMethod::CODE, 'My phone', new NoMethodData());
    }

    /**
     * The customer's factors of a method
     *
     * @param int $customerId
     * @param string $methodCode
     * @return list<FactorInterface>
     */
    protected function factorsOf(int $customerId, string $methodCode): array
    {
        return array_values(array_filter(
            $this->object(CustomerFactorsInterface::class)->listFor($customerId),
            static fn (FactorInterface $factor): bool => $factor->getMethodCode() === $methodCode
        ));
    }

    /**
     * Open a session for a customer whose identity was proven some minutes ago
     *
     * @param int $customerId
     * @param int $minutesAgo
     * @return void
     */
    protected function signedInMinutesAgo(int $customerId, int $minutesAgo): void
    {
        $this->session()->loginById($customerId);
        $this->object(SignInStampInterface::class)->record(
            $customerId,
            $this->object(UtcClockInterface::class)->now()->modify(sprintf('-%d minutes', $minutesAgo))
        );
    }

    /**
     * Post the storefront's sign-in form
     *
     * @param string $email
     * @return void
     */
    protected function signInWithPassword(string $email): void
    {
        $this->postForm('customer/account/loginPost', [
            'login' => ['username' => $email, 'password' => self::PASSWORD],
        ]);
    }

    /**
     * Post a device's answer as the storefront's scripts do: the JSON as a form field, beside the form key
     *
     * @param string $uri
     * @param array<string, mixed> $credential
     * @param array<string, string> $fields
     * @return void
     */
    protected function postCredential(string $uri, array $credential, array $fields = []): void
    {
        $this->postForm($uri, ['credential' => (string)json_encode($credential)] + $fields);
    }

    /**
     * Post a form with the session's form key, unless the fields carry one
     *
     * @param string $uri
     * @param array<string, mixed> $fields
     * @return void
     */
    protected function postForm(string $uri, array $fields = []): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue($fields + ['form_key' => $this->object(FormKey::class)->getFormKey()]);
        $this->dispatch($uri);
    }

    /**
     * Send the next request as a page script that says so in its headers
     *
     * @return void
     */
    protected function asPageScript(): void
    {
        $headers = $this->httpRequest()->getHeaders();
        if (!$headers instanceof Headers) {
            throw new \LogicException('The storefront request has no header list.');
        }
        $headers->addHeaderLine('X-Requested-With', 'XMLHttpRequest');
    }

    /**
     * Start the browser's next request: an empty request and response, in the same session
     *
     * The framework's reset of a request keeps the path the request first resolved, so the next dispatch would route
     * the previous address; a new request has none.
     *
     * @return void
     */
    protected function nextRequest(): void
    {
        $request = $this->httpRequest();
        $request->_resetState();
        (new \ReflectionProperty(HttpRequest::class, 'originalPathInfo'))->setValue($request, '');
        $headers = $request->getHeaders();
        if ($headers instanceof Headers) {
            $headers->clearHeaders();
        }
        $request->setContent('');
        $response = $this->httpResponse();
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
        $response->setBody('');
        $this->object(PasswordCheckRegistry::class)->_resetState();
        $this->object(ManagerInterface::class)->getMessages(true);
        unset($_COOKIE['mage-messages']);
    }

    /**
     * The JSON the response carries
     *
     * @return array<mixed>
     */
    protected function json(): array
    {
        $json = json_decode($this->httpResponse()->getBody(), true);
        self::assertIsArray($json, 'The endpoint answers JSON: ' . $this->httpResponse()->getBody());

        return $json;
    }

    /**
     * The address the response redirects to, or an empty string
     *
     * @return string
     */
    protected function location(): string
    {
        $header = $this->httpResponse()->getHeader('Location');

        return $this->httpResponse()->isRedirect() && $header instanceof HeaderInterface
            ? $header->getFieldValue()
            : '';
    }

    /**
     * The id of the customer signed in to the session, or null
     *
     * @return int|null
     */
    protected function signedInCustomerId(): ?int
    {
        $id = $this->session()->getCustomerId();

        return $this->session()->isLoggedIn() && is_numeric($id) ? (int)$id : null;
    }

    /**
     * The id of a customer a data fixture made
     *
     * @param string $name
     * @return int
     */
    protected function fixtureId(string $name): int
    {
        $id = $this->fixture($name)->getId();
        if (!is_numeric($id)) {
            throw new \LogicException(sprintf('The data fixture "%s" made no entity with an id.', $name));
        }

        return (int)$id;
    }

    /**
     * The e-mail address of a customer a data fixture made
     *
     * @param string $name
     * @return string
     */
    protected function fixtureEmail(string $name): string
    {
        $email = $this->fixture($name)->getData('email');
        if (!is_string($email)) {
            throw new \LogicException(sprintf('The data fixture "%s" made no customer with an e-mail.', $name));
        }

        return $email;
    }

    /**
     * @return Session
     */
    protected function session(): Session
    {
        return $this->object(Session::class);
    }

    /**
     * The shared instance of a type
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    protected function object(string $type): object
    {
        $object = Bootstrap::getObjectManager()->get($type);
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('The test application made no %s.', $type));
        }

        return $object;
    }

    /**
     * @param string $name
     * @return AbstractModel
     */
    private function fixture(string $name): AbstractModel
    {
        $entity = DataFixtureStorageManager::getStorage()->get($name);
        if (!$entity instanceof AbstractModel) {
            throw new \LogicException(sprintf('No data fixture "%s" was made.', $name));
        }

        return $entity;
    }

    /**
     * @return HttpRequest
     */
    private function httpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        if (!$request instanceof HttpRequest) {
            throw new \LogicException('The storefront request is not an HTTP request.');
        }

        return $request;
    }

    /**
     * @return HttpResponse
     */
    private function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('The storefront response is not an HTTP response.');
        }

        return $response;
    }
}
