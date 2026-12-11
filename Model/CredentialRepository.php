<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model;

use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;
use Triplewood\AdminPasskey\Model\ResourceModel\Credential as CredentialResource;
use Triplewood\AdminPasskey\Model\ResourceModel\Credential\CollectionFactory;

class CredentialRepository implements CredentialRepositoryInterface
{
    public function __construct(
        private readonly CredentialResource $resource,
        private readonly CredentialFactory $credentialFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly DateTime $dateTime,
        private readonly Validity $validity
    ) {
    }

    /**
     * @throws NoSuchEntityException
     */
    public function getById(int $passkeyId): CredentialInterface
    {
        $credential = $this->credentialFactory->create();
        $this->resource->load($credential, $passkeyId);

        if (!$credential->getId()) {
            throw new NoSuchEntityException(__('Admin passkey credential with ID "%1" does not exist.', $passkeyId));
        }

        return $credential;
    }

    /**
     * @throws NoSuchEntityException
     */
    public function getByCredentialId(string $credentialId): CredentialInterface
    {
        $credential = $this->credentialFactory->create();
        $this->resource->load($credential, $this->hashCredentialId($credentialId), CredentialInterface::CREDENTIAL_HASH);

        if (!$credential->getId()) {
            throw new NoSuchEntityException(
                __('Admin passkey credential with credential ID "%1" does not exist.', $credentialId)
            );
        }

        return $credential;
    }

    public function getActiveByUserId(int $userId): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter(CredentialInterface::USER_ID, $userId);
        $collection->addFieldToFilter(CredentialInterface::REVOKED_AT, ['null' => true]);
        $collection->addFieldToFilter(
            CredentialInterface::EXPIRES_AT,
            [
                ['null' => true],
                ['gt' => $this->dateTime->gmtDate()],
            ]
        );

        $credentials = [];
        foreach ($collection as $credential) {
            if ($credential instanceof CredentialInterface && $this->validity->isActive($credential)) {
                $credentials[] = $credential;
            }
        }

        return $credentials;
    }

    public function hasActiveForUserId(int $userId): bool
    {
        return $this->getActiveByUserId($userId) !== [];
    }

    /**
     * @throws CouldNotSaveException
     */
    public function save(CredentialInterface $credential): CredentialInterface
    {
        $credential = $this->toModel($credential);
        $this->applyCredentialHash($credential);

        try {
            $this->resource->save($credential);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(
                __('Could not save admin passkey credential: %1', $exception->getMessage()),
                $exception
            );
        }

        return $credential;
    }

    /**
     * @throws CouldNotSaveException
     * @throws NoSuchEntityException
     */
    public function revoke(int $passkeyId): void
    {
        $credential = $this->getById($passkeyId);
        $credential->setRevokedAt($this->dateTime->gmtDate());

        $this->save($credential);
    }

    /**
     * @throws NoSuchEntityException
     */
    public function findByUserIdAndPasskeyId(int $userId, int $passkeyId): CredentialInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter(CredentialInterface::PASSKEY_ID, $passkeyId);
        $collection->addFieldToFilter(CredentialInterface::USER_ID, $userId);
        $collection->setPageSize(1);

        $credential = $collection->getFirstItem();
        if (!$credential->getId()) {
            throw new NoSuchEntityException(
                __('Admin passkey credential with ID "%1" for user "%2" does not exist.', $passkeyId, $userId)
            );
        }

        return $credential;
    }

    private function toModel(CredentialInterface $credential): Credential
    {
        if ($credential instanceof Credential) {
            return $credential;
        }

        $model = $this->credentialFactory->create();
        $model->setPasskeyId($credential->getPasskeyId());

        if ($credential->getUserId() !== null) {
            $model->setUserId($credential->getUserId());
        }

        if ($credential->getCredentialId() !== null) {
            $model->setCredentialId($credential->getCredentialId());
        }

        if ($credential->getCredentialHash() !== null) {
            $model->setCredentialHash($credential->getCredentialHash());
        }

        if ($credential->getPublicKey() !== null) {
            $model->setPublicKey($credential->getPublicKey());
        }

        $model->setLabel($credential->getLabel());
        $model->setSignCount($credential->getSignCount());
        $model->setAaguid($credential->getAaguid());
        $model->setTransports($credential->getTransports());
        $model->setCreatedAt($credential->getCreatedAt());
        $model->setLastUsedAt($credential->getLastUsedAt());
        $model->setExpiresAt($credential->getExpiresAt());
        $model->setRevokedAt($credential->getRevokedAt());

        return $model;
    }

    private function applyCredentialHash(CredentialInterface $credential): void
    {
        $credentialId = $credential->getCredentialId();
        if ($credentialId === null || $credentialId === '') {
            return;
        }

        $credential->setCredentialHash($this->hashCredentialId($credentialId));
    }

    private function hashCredentialId(string $credentialId): string
    {
        return hash('sha256', $credentialId);
    }
}
