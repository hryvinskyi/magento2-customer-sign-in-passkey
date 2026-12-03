<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Controller\Passkey;

use Hryvinskyi\CustomerSignInFrontend\Model\OutcomeResponderInterface;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\CredentialRequest;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\FormKeyGuard;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\JsonAnswers;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRefusedException;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyVerification;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Finishes the waiting sign-in with the passkey the customer's device used
 */
class Verify implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @param RequestInterface $request
     * @param CredentialRequest $fields
     * @param PasskeyVerification $verification
     * @param OutcomeResponderInterface $outcomes
     * @param JsonAnswers $answers
     * @param FormKeyGuard $formKeys
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly CredentialRequest $fields,
        private readonly PasskeyVerification $verification,
        private readonly OutcomeResponderInterface $outcomes,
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
            return $this->outcomes->respondJson(
                $this->verification->verify($this->fields->credential($this->request))
            );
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
