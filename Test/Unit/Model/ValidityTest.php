<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Test\Unit\Model;

use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;
use Triplewood\AdminPasskey\Model\Config;
use Triplewood\AdminPasskey\Model\Config\Source\ValidityBasis;
use Triplewood\AdminPasskey\Model\Config\Source\ValidityUnit;
use Triplewood\AdminPasskey\Model\Validity;

class ValidityTest extends TestCase
{
    public function testRevokedCredentialIsInactive(): void
    {
        $validity = new Validity($this->createConfig(maxValidityTime: null));

        $this->assertFalse($validity->isActive(
            $this->credential([CredentialInterface::REVOKED_AT => '2024-01-01 00:00:00']),
            new \DateTimeImmutable('2024-01-02 00:00:00', new \DateTimeZone('UTC'))
        ));
    }

    public function testCredentialWithPastExpiresAtIsInactive(): void
    {
        $validity = new Validity($this->createConfig(maxValidityTime: null));

        $this->assertFalse($validity->isActive(
            $this->credential([CredentialInterface::EXPIRES_AT => '2024-01-01 00:00:00']),
            new \DateTimeImmutable('2024-01-02 00:00:00', new \DateTimeZone('UTC'))
        ));
    }

    public function testNullMaxValidityTimeDoesNotComputeExpiry(): void
    {
        $validity = new Validity($this->createConfig(maxValidityTime: null));

        $this->assertNull($validity->getComputedExpiresAt(
            $this->credential([CredentialInterface::CREATED_AT => '2024-01-01 00:00:00'])
        ));
    }

    public function testZeroMaxValidityTimeDoesNotComputeExpiry(): void
    {
        $validity = new Validity($this->createConfig(maxValidityTime: 0));

        $this->assertNull($validity->getComputedExpiresAt(
            $this->credential([CredentialInterface::CREATED_AT => '2024-01-01 00:00:00'])
        ));
    }

    public function testCreatedAtBasisUsesCreatedAtForComputedExpiry(): void
    {
        $validity = new Validity($this->createConfig(
            maxValidityTime: 10,
            basis: ValidityBasis::CREATED_AT
        ));

        $expiresAt = $validity->getComputedExpiresAt($this->credential([
            CredentialInterface::CREATED_AT => '2024-01-01 00:00:00',
            CredentialInterface::LAST_USED_AT => '2024-02-01 00:00:00',
        ]));

        $this->assertSame('2024-01-11 00:00:00', $expiresAt?->format('Y-m-d H:i:s'));
    }

    public function testLastUsedAtBasisUsesLastUsedAtForComputedExpiry(): void
    {
        $validity = new Validity($this->createConfig(
            maxValidityTime: 10,
            basis: ValidityBasis::LAST_USED_AT
        ));

        $expiresAt = $validity->getComputedExpiresAt($this->credential([
            CredentialInterface::CREATED_AT => '2024-01-01 00:00:00',
            CredentialInterface::LAST_USED_AT => '2024-02-01 00:00:00',
        ]));

        $this->assertSame('2024-02-11 00:00:00', $expiresAt?->format('Y-m-d H:i:s'));
    }

    public function testLastUsedAtBasisFallsBackToCreatedAt(): void
    {
        $validity = new Validity($this->createConfig(
            maxValidityTime: 10,
            basis: ValidityBasis::LAST_USED_AT
        ));

        $expiresAt = $validity->getComputedExpiresAt($this->credential([
            CredentialInterface::CREATED_AT => '2024-01-01 00:00:00',
        ]));

        $this->assertSame('2024-01-11 00:00:00', $expiresAt?->format('Y-m-d H:i:s'));
    }

    public function testLastUsedAtIsDefaultValidityBasis(): void
    {
        $validity = new Validity($this->createConfig(
            maxValidityTime: 10,
            basis: ''
        ));

        $expiresAt = $validity->getComputedExpiresAt($this->credential([
            CredentialInterface::CREATED_AT => '2024-01-01 00:00:00',
            CredentialInterface::LAST_USED_AT => '2024-02-01 00:00:00',
        ]));

        $this->assertSame('2024-02-11 00:00:00', $expiresAt?->format('Y-m-d H:i:s'));
    }

    public function testComputedExpiryInPastMakesCredentialInactive(): void
    {
        $validity = new Validity($this->createConfig(
            maxValidityTime: 10,
            basis: ValidityBasis::CREATED_AT
        ));

        $this->assertFalse($validity->isActive(
            $this->credential([CredentialInterface::CREATED_AT => '2024-01-01 00:00:00']),
            new \DateTimeImmutable('2024-01-12 00:00:00', new \DateTimeZone('UTC'))
        ));
    }

    private function createConfig(
        ?int $maxValidityTime,
        string $unit = ValidityUnit::DAYS,
        string $basis = ValidityBasis::LAST_USED_AT
    ): Config {
        $config = $this->getMockBuilder(Config::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getMaxValidityTime', 'getMaxValidityUnit', 'getValidityBasis'])
            ->getMock();

        $config->method('getMaxValidityTime')->willReturn($maxValidityTime);
        $config->method('getMaxValidityUnit')->willReturn($unit);
        $config->method('getValidityBasis')->willReturn($basis);

        return $config;
    }

    private function credential(array $data): CredentialInterface
    {
        return new class($data) extends DataObject implements CredentialInterface {
            public function getPasskeyId(): ?int
            {
                $value = $this->getData(self::PASSKEY_ID);

                return $value === null ? null : (int)$value;
            }

            public function setPasskeyId(?int $passkeyId): CredentialInterface
            {
                return $this->setData(self::PASSKEY_ID, $passkeyId);
            }

            public function getUserId(): ?int
            {
                $value = $this->getData(self::USER_ID);

                return $value === null ? null : (int)$value;
            }

            public function setUserId(int $userId): CredentialInterface
            {
                return $this->setData(self::USER_ID, $userId);
            }

            public function getCredentialId(): ?string
            {
                $value = $this->getData(self::CREDENTIAL_ID);

                return $value === null ? null : (string)$value;
            }

            public function setCredentialId(string $credentialId): CredentialInterface
            {
                return $this->setData(self::CREDENTIAL_ID, $credentialId);
            }

            public function getCredentialHash(): ?string
            {
                $value = $this->getData(self::CREDENTIAL_HASH);

                return $value === null ? null : (string)$value;
            }

            public function setCredentialHash(string $credentialHash): CredentialInterface
            {
                return $this->setData(self::CREDENTIAL_HASH, $credentialHash);
            }

            public function getLabel(): ?string
            {
                $value = $this->getData(self::LABEL);

                return $value === null ? null : (string)$value;
            }

            public function setLabel(?string $label): CredentialInterface
            {
                return $this->setData(self::LABEL, $label);
            }

            public function getPublicKey(): ?string
            {
                $value = $this->getData(self::PUBLIC_KEY);

                return $value === null ? null : (string)$value;
            }

            public function setPublicKey(string $publicKey): CredentialInterface
            {
                return $this->setData(self::PUBLIC_KEY, $publicKey);
            }

            public function getSignCount(): int
            {
                return (int)$this->getData(self::SIGN_COUNT);
            }

            public function setSignCount(int $signCount): CredentialInterface
            {
                return $this->setData(self::SIGN_COUNT, $signCount);
            }

            public function getAaguid(): ?string
            {
                $value = $this->getData(self::AAGUID);

                return $value === null ? null : (string)$value;
            }

            public function setAaguid(?string $aaguid): CredentialInterface
            {
                return $this->setData(self::AAGUID, $aaguid);
            }

            public function getTransports(): ?string
            {
                $value = $this->getData(self::TRANSPORTS);

                return $value === null ? null : (string)$value;
            }

            public function setTransports(?string $transports): CredentialInterface
            {
                return $this->setData(self::TRANSPORTS, $transports);
            }

            public function getCreatedAt(): ?string
            {
                $value = $this->getData(self::CREATED_AT);

                return $value === null ? null : (string)$value;
            }

            public function setCreatedAt(?string $createdAt): CredentialInterface
            {
                return $this->setData(self::CREATED_AT, $createdAt);
            }

            public function getLastUsedAt(): ?string
            {
                $value = $this->getData(self::LAST_USED_AT);

                return $value === null ? null : (string)$value;
            }

            public function setLastUsedAt(?string $lastUsedAt): CredentialInterface
            {
                return $this->setData(self::LAST_USED_AT, $lastUsedAt);
            }

            public function getExpiresAt(): ?string
            {
                $value = $this->getData(self::EXPIRES_AT);

                return $value === null ? null : (string)$value;
            }

            public function setExpiresAt(?string $expiresAt): CredentialInterface
            {
                return $this->setData(self::EXPIRES_AT, $expiresAt);
            }

            public function getRevokedAt(): ?string
            {
                $value = $this->getData(self::REVOKED_AT);

                return $value === null ? null : (string)$value;
            }

            public function setRevokedAt(?string $revokedAt): CredentialInterface
            {
                return $this->setData(self::REVOKED_AT, $revokedAt);
            }
        };
    }
}
