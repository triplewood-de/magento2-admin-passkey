<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Api\Data;

interface CredentialInterface
{
    public const PASSKEY_ID = 'passkey_id';
    public const USER_ID = 'user_id';
    public const CREDENTIAL_ID = 'credential_id';
    public const CREDENTIAL_HASH = 'credential_hash';
    public const LABEL = 'label';
    public const PUBLIC_KEY = 'public_key';
    public const SIGN_COUNT = 'sign_count';
    public const AAGUID = 'aaguid';
    public const TRANSPORTS = 'transports';
    public const CREATED_AT = 'created_at';
    public const LAST_USED_AT = 'last_used_at';
    public const EXPIRES_AT = 'expires_at';
    public const REVOKED_AT = 'revoked_at';

    public function getPasskeyId(): ?int;

    public function setPasskeyId(?int $passkeyId): CredentialInterface;

    public function getUserId(): ?int;

    public function setUserId(int $userId): CredentialInterface;

    public function getCredentialId(): ?string;

    public function setCredentialId(string $credentialId): CredentialInterface;

    public function getCredentialHash(): ?string;

    public function setCredentialHash(string $credentialHash): CredentialInterface;

    public function getLabel(): ?string;

    public function setLabel(?string $label): CredentialInterface;

    public function getPublicKey(): ?string;

    public function setPublicKey(string $publicKey): CredentialInterface;

    public function getSignCount(): int;

    public function setSignCount(int $signCount): CredentialInterface;

    public function getAaguid(): ?string;

    public function setAaguid(?string $aaguid): CredentialInterface;

    public function getTransports(): ?string;

    public function setTransports(?string $transports): CredentialInterface;

    public function getCreatedAt(): ?string;

    public function setCreatedAt(?string $createdAt): CredentialInterface;

    public function getLastUsedAt(): ?string;

    public function setLastUsedAt(?string $lastUsedAt): CredentialInterface;

    public function getExpiresAt(): ?string;

    public function setExpiresAt(?string $expiresAt): CredentialInterface;

    public function getRevokedAt(): ?string;

    public function setRevokedAt(?string $revokedAt): CredentialInterface;
}
