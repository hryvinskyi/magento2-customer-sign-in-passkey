<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\WebAuthn\Api\CeremonyVerifierInterface;
use Hryvinskyi\WebAuthn\Api\Data\AssertionResponseInterface;
use Hryvinskyi\WebAuthn\Api\Data\AssertionResultInterface;
use Hryvinskyi\WebAuthn\Api\Data\RegisteredCredentialInterface;
use Hryvinskyi\WebAuthn\Api\Data\RegistrationResponseInterface;
use Hryvinskyi\WebAuthn\Api\Data\RelyingPartyInterface;
use Hryvinskyi\WebAuthn\Api\Data\StoredCredentialInterface;

/**
 * Accepts every assertion with the result the test sets
 */
class CeremonyVerifierFake implements CeremonyVerifierInterface
{
    /**
     * @param AssertionResultInterface $result
     */
    public function __construct(public AssertionResultInterface $result)
    {
    }

    /**
     * @inheritDoc
     */
    public function verifyRegistration(
        RelyingPartyInterface $rp,
        string $expectedChallenge,
        RegistrationResponseInterface $response
    ): RegisteredCredentialInterface {
        throw new \LogicException('No passkey is registered in this test.');
    }

    /**
     * @inheritDoc
     */
    public function verifyAssertion(
        RelyingPartyInterface $rp,
        string $expectedChallenge,
        AssertionResponseInterface $response,
        StoredCredentialInterface $credential
    ): AssertionResultInterface {
        return $this->result;
    }
}
