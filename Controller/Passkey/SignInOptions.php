<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Controller\Passkey;

use Hryvinskyi\CustomerSignInPasskey\Model\Http\FormKeyGuard;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\JsonAnswers;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRefusedException;
use Hryvinskyi\CustomerSignInPasskey\Model\SignInOptions as Options;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Answers the sign-in page with the options to sign in with a passkey, no address typed
 */
class SignInOptions implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @param Options $options
     * @param JsonAnswers $answers
     * @param FormKeyGuard $formKeys
     */
    public function __construct(
        private readonly Options $options,
        private readonly JsonAnswers $answers,
        private readonly FormKeyGuard $formKeys
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        try {
            return $this->answers->options($this->options->build());
        } catch (PasskeyRefusedException $refusal) {
            return $this->answers->refusal($refusal);
        }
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
