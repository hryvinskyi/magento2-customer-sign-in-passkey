<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\WebAuthn\Api\ChallengeGeneratorInterface;

/**
 * Issues the challenge of a ceremony with its options, and takes it back when the browser answers
 *
 * A ceremony is finished only against the challenge kept for its purpose, and that challenge is used up by the first
 * answer, whatever the answer's outcome.
 */
class CeremonyChallenges
{
    /**
     * @param ChallengeGeneratorInterface $generator
     * @param CeremonyChallengeStoreInterface $store
     * @param PasskeyNotices $notices
     */
    public function __construct(
        private readonly ChallengeGeneratorInterface $generator,
        private readonly CeremonyChallengeStoreInterface $store,
        private readonly PasskeyNotices $notices
    ) {
    }

    /**
     * Draw a challenge for a ceremony and keep it until the browser answers
     *
     * @param CeremonyPurpose $purpose
     * @return string Raw bytes
     */
    public function issue(CeremonyPurpose $purpose): string
    {
        $challenge = $this->generator->generate();
        $this->store->put($purpose, $challenge);

        return $challenge;
    }

    /**
     * Use up the challenge kept for a ceremony
     *
     * @param CeremonyPurpose $purpose
     * @return string Raw bytes
     * @throws PasskeyRefusedException When none is kept, or it expired
     */
    public function take(CeremonyPurpose $purpose): string
    {
        $challenge = $this->store->take($purpose);
        if ($challenge === null) {
            throw new PasskeyRefusedException($this->notices->requestExpired());
        }

        return $challenge;
    }
}
