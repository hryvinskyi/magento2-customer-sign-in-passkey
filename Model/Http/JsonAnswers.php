<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model\Http;

use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRefusedException;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Phrase;
use Magento\Framework\UrlInterface;

/**
 * The JSON the passkey endpoints answer the storefront's scripts with
 *
 * Every answer has `ok`. Options come as `{ok: true, options}`; a step that ends on another page as
 * `{ok: true, redirectUrl}`; a refusal as `{ok: false, message}`, with `redirectUrl` of the sign-in page when the
 * visitor must sign in again. A script shows the message and follows the address.
 */
class JsonAnswers
{
    /**
     * The route of the sign-in page
     */
    private const SIGN_IN_PAGE = 'customer/account/login';

    /**
     * @param JsonFactory $jsons
     * @param UrlInterface $urls
     */
    public function __construct(
        private readonly JsonFactory $jsons,
        private readonly UrlInterface $urls
    ) {
    }

    /**
     * Options for the browser's ceremony
     *
     * @param array<string,mixed> $options
     * @return Json
     */
    public function options(array $options): Json
    {
        return $this->json(['ok' => true, 'options' => $options]);
    }

    /**
     * A step that went through and goes on at a page of the storefront
     *
     * @param string $route
     * @return Json
     */
    public function continueAt(string $route): Json
    {
        return $this->json(['ok' => true, 'redirectUrl' => $this->urls->getUrl($route)]);
    }

    /**
     * A refusal, told in its sentence; one that ended the sign-in sends the visitor to sign in again
     *
     * @param PasskeyRefusedException $refusal
     * @return Json
     */
    public function refusal(PasskeyRefusedException $refusal): Json
    {
        return $refusal->hasEndedSignIn()
            ? $this->json([
                'ok' => false,
                'message' => (string)$refusal->getSentence(),
                'redirectUrl' => $this->urls->getUrl(self::SIGN_IN_PAGE),
            ])
            : $this->refused($refusal->getSentence());
    }

    /**
     * A refusal told in a sentence, after which the visitor stays on the page
     *
     * @param Phrase $sentence
     * @return Json
     */
    public function refused(Phrase $sentence): Json
    {
        return $this->json(['ok' => false, 'message' => (string)$sentence]);
    }

    /**
     * A change refused until the customer signs in again; the sign-in page tells them why
     *
     * @return Json
     */
    public function signInAgain(): Json
    {
        return $this->json(['ok' => false, 'redirectUrl' => $this->urls->getUrl(self::SIGN_IN_PAGE)]);
    }

    /**
     * A JSON answer carrying the data
     *
     * @param array<string,mixed> $data
     * @return Json
     */
    private function json(array $data): Json
    {
        $json = $this->jsons->create();
        $json->setData($data);

        return $json;
    }
}
