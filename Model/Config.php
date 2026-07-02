<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model;

use DateInterval;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Triplewood\AdminPasskey\Model\Config\Source\ValidityBasis;
use Triplewood\AdminPasskey\Model\Config\Source\ValidityUnit;

class Config
{
    public const XML_PATH_ENABLED = 'triplewood/admin_passkey/enabled';
    public const XML_PATH_FORCE_SETUP = 'triplewood/admin_passkey/force_setup';
    public const XML_PATH_LOGIN_SATISFIES_2FA = 'triplewood/admin_passkey/login_satisfies_2fa';
    public const XML_PATH_DISALLOW_PASSWORD_LOGIN_WITH_PASSKEY = 'triplewood/admin_passkey/disallow_password_login_with_passkey';
    public const XML_PATH_MAX_VALIDITY_TIME = 'triplewood/admin_passkey/max_validity_time';
    public const XML_PATH_MAX_VALIDITY_UNIT = 'triplewood/admin_passkey/max_validity_unit';
    public const XML_PATH_VALIDITY_BASIS = 'triplewood/admin_passkey/validity_basis';
    public const XML_PATH_RP_ID = 'triplewood/admin_passkey/rp_id';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    public function isForceSetupEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_FORCE_SETUP);
    }

    public function doesLoginSatisfy2fa(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_LOGIN_SATISFIES_2FA);
    }

    public function isPasskeyLoginAllowedToSatisfyTwoFactorAuth(): bool
    {
        return $this->doesLoginSatisfy2fa();
    }

    public function isPasswordLoginDisallowedWithPasskey(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_DISALLOW_PASSWORD_LOGIN_WITH_PASSKEY);
    }

    public function getMaxValidityTime(): ?int
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_MAX_VALIDITY_TIME);

        if ($value === null || $value === '') {
            return null;
        }

        return (int)$value;
    }

    public function getMaxValidityUnit(): string
    {
        $unit = (string)($this->scopeConfig->getValue(self::XML_PATH_MAX_VALIDITY_UNIT) ?: ValidityUnit::DAYS);

        return in_array($unit, ValidityUnit::values(), true) ? $unit : ValidityUnit::DAYS;
    }

    public function getMaxValidityInterval(): ?DateInterval
    {
        $time = $this->getMaxValidityTime();
        if ($time === null || $time <= 0) {
            return null;
        }

        return new DateInterval(match ($this->getMaxValidityUnit()) {
            ValidityUnit::WEEKS => sprintf('P%dW', $time),
            ValidityUnit::MONTHS => sprintf('P%dM', $time),
            ValidityUnit::YEARS => sprintf('P%dY', $time),
            default => sprintf('P%dD', $time),
        });
    }

    public function getValidityBasis(): string
    {
        $basis = (string)($this->scopeConfig->getValue(self::XML_PATH_VALIDITY_BASIS) ?: ValidityBasis::LAST_USED_AT);

        return in_array($basis, ValidityBasis::values(), true) ? $basis : ValidityBasis::LAST_USED_AT;
    }

    public function getRpId(): ?string
    {
        $rpId = trim((string)$this->scopeConfig->getValue(self::XML_PATH_RP_ID));

        return $rpId !== '' ? $rpId : null;
    }
}
