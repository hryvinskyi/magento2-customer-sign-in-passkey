<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Controller\Passkey;

use Hryvinskyi\CustomerSignInFrontend\Model\StepUpResponderInterface;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\FormKeyGuard;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\JsonAnswers;
use Hryvinskyi\CustomerSignInPasskey\Model\Http\SignedInCustomer;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRefusedException;
use Hryvinskyi\CustomerSignInPasskey\Model\RegistrationOptions;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Answers the account page with the options to create a passkey, for a customer who signed in recently
 *
 * A customer whose sign-in is not recent is signed out, and the answer sends them to sign in again.
 */
class RegisterOptions implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @param StepUpResponderInterface $stepUp
     * @param SignedInCustomer $customer
     * @param RegistrationOptions $options
     * @param JsonAnswers $answers
     * @param FormKeyGuard $formKeys
     */
    public function __construct(
        private readonly StepUpResponderInterface $stepUp,
        private readonly SignedInCustomer $customer,
        private readonly RegistrationOptions $options,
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
            return $this->answers->options($this->options->build($customerId));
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
