<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\WebAuthn\Api\Data\UserEntityInterface;
use Hryvinskyi\WebAuthn\Api\UserEntityFactoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The account a customer's new passkey is created for
 *
 * Its handle is 32 random bytes drawn the first time the customer adds a passkey and kept from then on; the device
 * lists the passkey under the customer's e-mail address and shows their name beside it.
 */
class PasskeyUsers
{
    /**
     * The length of a new user handle, in bytes
     */
    private const HANDLE_BYTES = 32;

    /**
     * @param UserHandleStoreInterface $handles
     * @param CustomerRepositoryInterface $customers
     * @param UserEntityFactoryInterface $users
     */
    public function __construct(
        private readonly UserHandleStoreInterface $handles,
        private readonly CustomerRepositoryInterface $customers,
        private readonly UserEntityFactoryInterface $users
    ) {
    }

    /**
     * The account of a customer, with the handle every passkey of theirs carries
     *
     * @param int $customerId
     * @return UserEntityInterface
     * @throws NoSuchEntityException When there is no such customer
     * @throws LocalizedException
     */
    public function forCustomer(int $customerId): UserEntityInterface
    {
        $customer = $this->customers->getById($customerId);
        $email = (string)$customer->getEmail();
        $name = trim((string)$customer->getFirstname() . ' ' . (string)$customer->getLastname());

        return $this->users->create($this->handleOf($customerId), $email, $name === '' ? $email : $name);
    }

    /**
     * The customer's handle, drawn and kept when they have none
     *
     * @param int $customerId
     * @return string Raw bytes
     */
    private function handleOf(int $customerId): string
    {
        $handle = $this->handles->find($customerId);
        if ($handle !== null) {
            return $handle;
        }
        $this->handles->add($customerId, random_bytes(self::HANDLE_BYTES));

        return $this->handles->find($customerId)
            ?? throw new \LogicException('The user handle just kept for the customer cannot be read back.');
    }
}
