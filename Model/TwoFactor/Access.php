<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\TwoFactor;

use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\ObjectManagerInterface;
use Triplewood\AdminPasskey\Model\Config;

class Access
{
    private const MODULE_NAME = 'Magento_TwoFactorAuth';
    private const SESSION_INTERFACE = 'Magento\TwoFactorAuth\Api\TfaSessionInterface';
    private const TFA_INTERFACE = 'Magento\TwoFactorAuth\Api\TfaInterface';

    public function __construct(
        private readonly ModuleManager $moduleManager,
        private readonly ObjectManagerInterface $objectManager,
        private readonly Config $config
    ) {
    }

    public function grantAfterPasskeyLogin(int $userId): void
    {
        if ($userId <= 0 || !$this->config->isPasskeyLoginAllowedToSatisfyTwoFactorAuth()) {
            return;
        }

        $session = $this->getSession();
        if ($session !== null && method_exists($session, 'grantAccess')) {
            $session->grantAccess();
        }
    }

    public function isGranted(): bool
    {
        $session = $this->getSession();

        return $session !== null && method_exists($session, 'isGranted') && (bool)$session->isGranted();
    }

    public function isAllowedAction(string $fullActionName): bool
    {
        $tfa = $this->getTfa();
        if ($tfa === null || !method_exists($tfa, 'getAllowedUrls')) {
            return false;
        }

        if (method_exists($tfa, 'isEnabled') && !$tfa->isEnabled()) {
            return false;
        }

        return in_array($fullActionName, array_map('strval', $tfa->getAllowedUrls()), true);
    }

    private function getSession(): ?object
    {
        if (!$this->moduleManager->isEnabled(self::MODULE_NAME) || !interface_exists(self::SESSION_INTERFACE)) {
            return null;
        }

        return $this->objectManager->get(self::SESSION_INTERFACE);
    }

    private function getTfa(): ?object
    {
        if (!$this->moduleManager->isEnabled(self::MODULE_NAME) || !interface_exists(self::TFA_INTERFACE)) {
            return null;
        }

        return $this->objectManager->get(self::TFA_INTERFACE);
    }
}
