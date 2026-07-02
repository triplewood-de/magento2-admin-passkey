<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Api;

use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;

interface CredentialRepositoryInterface
{
    /**
     * @throws NoSuchEntityException
     */
    public function getById(int $passkeyId): CredentialInterface;

    /**
     * @throws NoSuchEntityException
     */
    public function getByCredentialId(string $credentialId): CredentialInterface;

    /**
     * @return CredentialInterface[]
     */
    public function getActiveByUserId(int $userId): array;

    public function hasActiveForUserId(int $userId): bool;

    /**
     * @throws CouldNotSaveException
     */
    public function save(CredentialInterface $credential): CredentialInterface;

    /**
     * @throws CouldNotSaveException
     * @throws NoSuchEntityException
     */
    public function revoke(int $passkeyId): void;

    /**
     * @throws NoSuchEntityException
     */
    public function findByUserIdAndPasskeyId(int $userId, int $passkeyId): CredentialInterface;
}
