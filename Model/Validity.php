<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model;

use Triplewood\AdminPasskey\Api\Data\CredentialInterface;
use Triplewood\AdminPasskey\Model\Config\Source\ValidityBasis;
use Triplewood\AdminPasskey\Model\Config\Source\ValidityUnit;

class Validity
{
    public function __construct(
        private readonly Config $config
    ) {
    }

    public function isActive(CredentialInterface $credential, ?\DateTimeImmutable $now = null): bool
    {
        if ($credential->getRevokedAt() !== null && $credential->getRevokedAt() !== '') {
            return false;
        }

        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $storedExpiresAt = $this->parseDate($credential->getExpiresAt());
        if ($storedExpiresAt !== null && $storedExpiresAt <= $now) {
            return false;
        }

        $computedExpiresAt = $this->getComputedExpiresAt($credential);

        return $computedExpiresAt === null || $computedExpiresAt > $now;
    }

    public function getComputedExpiresAt(CredentialInterface $credential): ?\DateTimeImmutable
    {
        $maxValidityTime = $this->config->getMaxValidityTime();
        if ($maxValidityTime === null || $maxValidityTime <= 0) {
            return null;
        }

        $anchor = $this->getValidityAnchor($credential);
        if ($anchor === null) {
            return null;
        }

        try {
            $expiresAt = $anchor->modify(sprintf('+%d %s', $maxValidityTime, $this->getValidityUnit()));
        } catch (\Throwable) {
            return null;
        }

        return $expiresAt instanceof \DateTimeImmutable ? $expiresAt : null;
    }

    private function getValidityAnchor(CredentialInterface $credential): ?\DateTimeImmutable
    {
        if ($this->getValidityBasis() === ValidityBasis::CREATED_AT) {
            return $this->parseDate($credential->getCreatedAt());
        }

        return $this->parseDate($credential->getLastUsedAt()) ?? $this->parseDate($credential->getCreatedAt());
    }

    private function parseDate(?string $date): ?\DateTimeImmutable
    {
        if ($date === null || $date === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable($date, new \DateTimeZone('UTC'));
        } catch (\Exception) {
            return null;
        }
    }

    private function getValidityBasis(): string
    {
        $basis = $this->config->getValidityBasis();

        return in_array($basis, ValidityBasis::values(), true) ? $basis : ValidityBasis::LAST_USED_AT;
    }

    private function getValidityUnit(): string
    {
        $unit = $this->config->getMaxValidityUnit();

        return in_array($unit, ValidityUnit::values(), true) ? $unit : ValidityUnit::DAYS;
    }
}
