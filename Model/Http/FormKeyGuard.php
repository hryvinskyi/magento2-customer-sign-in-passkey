<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model\Http;

use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyNotices;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\Request\InvalidRequestExceptionFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;

/**
 * Requires the session's form key on every passkey endpoint, and answers a request without it in JSON
 *
 * The platform lets a request that says it comes from a page script through without a form key; these endpoints do
 * not, so a ceremony can only be finished from a page of the visitor's own session. The refusal is JSON a script can
 * read, not the redirect a form post gets.
 */
class FormKeyGuard
{
    /**
     * @param FormKeyValidator $formKeys
     * @param JsonAnswers $answers
     * @param PasskeyNotices $notices
     * @param InvalidRequestExceptionFactory $refusals
     */
    public function __construct(
        private readonly FormKeyValidator $formKeys,
        private readonly JsonAnswers $answers,
        private readonly PasskeyNotices $notices,
        private readonly InvalidRequestExceptionFactory $refusals
    ) {
    }

    /**
     * Whether the request carries the session's form key
     *
     * @param RequestInterface $request
     * @return bool
     */
    public function isValid(RequestInterface $request): bool
    {
        return $this->formKeys->validate($request);
    }

    /**
     * The answer to a request without the session's form key
     *
     * @return InvalidRequestException
     */
    public function refusal(): InvalidRequestException
    {
        return $this->refusals->create([
            'replaceResult' => $this->answers->refused($this->notices->pageExpired()),
            'messages' => [],
        ]);
    }
}
