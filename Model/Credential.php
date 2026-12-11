<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model;

use Magento\Framework\Model\AbstractModel;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;
use Triplewood\AdminPasskey\Model\ResourceModel\Credential as CredentialResource;

class Credential extends AbstractModel implements CredentialInterface
{
    protected function _construct(): void
    {
        $this->_init(CredentialResource::class);
    }

    public function getPasskeyId(): ?int
    {
        $value = $this->getData(self::PASSKEY_ID);

        return $value === null ? null : (int)$value;
    }

    public function setPasskeyId(?int $passkeyId): CredentialInterface
    {
        $this->setData(self::PASSKEY_ID, $passkeyId);

        return $this;
    }

    public function getUserId(): ?int
    {
        $value = $this->getData(self::USER_ID);

        return $value === null ? null : (int)$value;
    }

    public function setUserId(int $userId): CredentialInterface
    {
        $this->setData(self::USER_ID, $userId);

        return $this;
    }

    public function getCredentialId(): ?string
    {
        $value = $this->getData(self::CREDENTIAL_ID);

        return $value === null ? null : (string)$value;
    }

    public function setCredentialId(string $credentialId): CredentialInterface
    {
        $this->setData(self::CREDENTIAL_ID, $credentialId);

        return $this;
    }

    public function getCredentialHash(): ?string
    {
        $value = $this->getData(self::CREDENTIAL_HASH);

        return $value === null ? null : (string)$value;
    }

    public function setCredentialHash(string $credentialHash): CredentialInterface
    {
        $this->setData(self::CREDENTIAL_HASH, $credentialHash);

        return $this;
    }

    public function getLabel(): ?string
    {
        $value = $this->getData(self::LABEL);

        return $value === null ? null : (string)$value;
    }

    public function setLabel(?string $label): CredentialInterface
    {
        $this->setData(self::LABEL, $label);

        return $this;
    }

    public function getPublicKey(): ?string
    {
        $value = $this->getData(self::PUBLIC_KEY);

        return $value === null ? null : (string)$value;
    }

    public function setPublicKey(string $publicKey): CredentialInterface
    {
        $this->setData(self::PUBLIC_KEY, $publicKey);

        return $this;
    }

    public function getSignCount(): int
    {
        return (int)$this->getData(self::SIGN_COUNT);
    }

    public function setSignCount(int $signCount): CredentialInterface
    {
        $this->setData(self::SIGN_COUNT, $signCount);

        return $this;
    }

    public function getAaguid(): ?string
    {
        $value = $this->getData(self::AAGUID);

        return $value === null ? null : (string)$value;
    }

    public function setAaguid(?string $aaguid): CredentialInterface
    {
        $this->setData(self::AAGUID, $aaguid);

        return $this;
    }

    public function getTransports(): ?string
    {
        $value = $this->getData(self::TRANSPORTS);

        return $value === null ? null : (string)$value;
    }

    public function setTransports(?string $transports): CredentialInterface
    {
        $this->setData(self::TRANSPORTS, $transports);

        return $this;
    }

    public function getCreatedAt(): ?string
    {
        $value = $this->getData(self::CREATED_AT);

        return $value === null ? null : (string)$value;
    }

    public function setCreatedAt(?string $createdAt): CredentialInterface
    {
        $this->setData(self::CREATED_AT, $createdAt);

        return $this;
    }

    public function getLastUsedAt(): ?string
    {
        $value = $this->getData(self::LAST_USED_AT);

        return $value === null ? null : (string)$value;
    }

    public function setLastUsedAt(?string $lastUsedAt): CredentialInterface
    {
        $this->setData(self::LAST_USED_AT, $lastUsedAt);

        return $this;
    }

    public function getExpiresAt(): ?string
    {
        $value = $this->getData(self::EXPIRES_AT);

        return $value === null ? null : (string)$value;
    }

    public function setExpiresAt(?string $expiresAt): CredentialInterface
    {
        $this->setData(self::EXPIRES_AT, $expiresAt);

        return $this;
    }

    public function getRevokedAt(): ?string
    {
        $value = $this->getData(self::REVOKED_AT);

        return $value === null ? null : (string)$value;
    }

    public function setRevokedAt(?string $revokedAt): CredentialInterface
    {
        $this->setData(self::REVOKED_AT, $revokedAt);

        return $this;
    }
}
