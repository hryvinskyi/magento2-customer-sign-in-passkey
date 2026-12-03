<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\WebAuthn\Api\Data\RelyingPartyInterface;
use Hryvinskyi\WebAuthn\Api\RequestOptionsBuilderInterface;

/**
 * Answers with the parts it was given, so a test reads what the options were built from
 */
class RequestOptionsBuilderFake implements RequestOptionsBuilderInterface
{
    /**
     * @inheritDoc
     */
    public function build(RelyingPartyInterface $rp, string $challenge, array $allowCredentialIds): array
    {
        return ['rpId' => $rp->getId(), 'challenge' => $challenge, 'allowCredentials' => $allowCredentialIds];
    }
}
