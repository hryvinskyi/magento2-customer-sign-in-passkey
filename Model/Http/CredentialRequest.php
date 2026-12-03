<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model\Http;

use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyNotices;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRefusedException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * Reads the fields of a passkey endpoint's form post
 *
 * The device's answer arrives as the field `credential`, the browser client's serialised object as a JSON string; a
 * new passkey's name as the field `label`.
 */
class CredentialRequest
{
    /**
     * @param SerializerInterface $json
     * @param PasskeyNotices $notices
     */
    public function __construct(
        private readonly SerializerInterface $json,
        private readonly PasskeyNotices $notices
    ) {
    }

    /**
     * The device's answer, decoded
     *
     * @param RequestInterface $request
     * @return array<mixed>
     * @throws PasskeyRefusedException When the field is missing or holds no JSON object
     */
    public function credential(RequestInterface $request): array
    {
        $field = $request->getParam('credential');
        try {
            $credential = is_string($field) ? $this->json->unserialize($field) : null;
        } catch (\InvalidArgumentException $malformed) {
            throw new PasskeyRefusedException($this->notices->notVerified(), false, $malformed);
        }
        if (!is_array($credential)) {
            throw new PasskeyRefusedException($this->notices->notVerified());
        }

        return $credential;
    }

    /**
     * The name typed for a new passkey; empty when none was sent
     *
     * @param RequestInterface $request
     * @return string
     */
    public function label(RequestInterface $request): string
    {
        $label = $request->getParam('label');

        return is_string($label) ? $label : '';
    }
}
