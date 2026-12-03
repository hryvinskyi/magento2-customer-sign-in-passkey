<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Controller\Passkey;

use Hryvinskyi\CustomerSignInFrontend\Model\NewRecoveryCodesFlashInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\StepUpResponderInterface;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\CredentialRequest;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\FormKeyGuard;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\JsonAnswers;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\SignedInCustomer;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyNotices;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRefusedException;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRegistration;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;

/**
 * Adds the passkey the customer's device just created to their account, for a customer who signed in recently
 *
 * The answer sends the customer to the Sign-in & Security page, which shows the passkey, the notice that it was
 * added, and any recovery codes the enrolment created.
 */
class Register implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * The route of the Sign-in & Security page
     */
    private const SECURITY_PAGE = 'customersignin/security';

    /**
     * @param RequestInterface $request
     * @param StepUpResponderInterface $stepUp
     * @param SignedInCustomer $customer
     * @param CredentialRequest $fields
     * @param PasskeyRegistration $registration
     * @param NewRecoveryCodesFlashInterface $newRecoveryCodes
     * @param ManagerInterface $messages
     * @param PasskeyNotices $notices
     * @param JsonAnswers $answers
     * @param FormKeyGuard $formKeys
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly StepUpResponderInterface $stepUp,
        private readonly SignedInCustomer $customer,
        private readonly CredentialRequest $fields,
        private readonly PasskeyRegistration $registration,
        private readonly NewRecoveryCodesFlashInterface $newRecoveryCodes,
        private readonly ManagerInterface $messages,
        private readonly PasskeyNotices $notices,
        private readonly JsonAnswers $answers,
        private readonly FormKeyGuard $formKeys
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $customerId = $this->customer->id();
        if ($this->stepUp->respond() !== null || $customerId === null) {
            return $this->answers->signInAgain();
        }
        try {
            $enrolled = $this->registration->register(
                $customerId,
                $this->fields->credential($this->request),
                $this->fields->label($this->request)
            );
        } catch (PasskeyRefusedException $refusal) {
            return $this->answers->refusal($refusal);
        }
        $recoveryCodes = $enrolled->getRecoveryCodes();
        if ($recoveryCodes !== null) {
            $this->newRecoveryCodes->put($recoveryCodes);
        }
        $this->messages->addSuccessMessage((string)$this->notices->added());

        return $this->answers->continueAt(self::SECURITY_PAGE);
    }

    /**
     * @inheritDoc
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return $this->formKeys->refusal();
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return $this->formKeys->isValid($request);
    }
}
