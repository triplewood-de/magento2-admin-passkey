<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model;

use Magento\Backend\Model\Auth\Session;
use Triplewood\AdminPasskey\Model\WebAuthn\Serializer;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;

class ChallengeManager
{
    private const REGISTRATION_OPTIONS_KEY = 'triplewood_admin_passkey_registration_options';
    private const LOGIN_OPTIONS_KEY = 'triplewood_admin_passkey_login_options';
    private const REMOVAL_OPTIONS_KEY = 'triplewood_admin_passkey_removal_options';

    public function __construct(
        private readonly Session $session,
        private readonly Serializer $serializer
    ) {
    }

    public function setRegistrationOptions(PublicKeyCredentialCreationOptions $options): void
    {
        $this->session->setData(self::REGISTRATION_OPTIONS_KEY, $this->serializer->serialize($options));
    }

    public function getRegistrationOptions(): ?PublicKeyCredentialCreationOptions
    {
        $json = $this->getOptionsJson(self::REGISTRATION_OPTIONS_KEY);

        return $json === null ? null : $this->serializer->deserializeCreationOptions($json);
    }

    public function clearRegistrationOptions(): void
    {
        $this->session->unsetData(self::REGISTRATION_OPTIONS_KEY);
    }

    public function setLoginOptions(PublicKeyCredentialRequestOptions $options): void
    {
        $this->session->setData(self::LOGIN_OPTIONS_KEY, $this->serializer->serialize($options));
    }

    public function getLoginOptions(): ?PublicKeyCredentialRequestOptions
    {
        $json = $this->getOptionsJson(self::LOGIN_OPTIONS_KEY);

        return $json === null ? null : $this->serializer->deserializeRequestOptions($json);
    }

    public function clearLoginOptions(): void
    {
        $this->session->unsetData(self::LOGIN_OPTIONS_KEY);
    }

    public function setRemovalOptions(PublicKeyCredentialRequestOptions $options): void
    {
        $this->session->setData(self::REMOVAL_OPTIONS_KEY, $this->serializer->serialize($options));
    }

    public function getRemovalOptions(): ?PublicKeyCredentialRequestOptions
    {
        $json = $this->getOptionsJson(self::REMOVAL_OPTIONS_KEY);

        return $json === null ? null : $this->serializer->deserializeRequestOptions($json);
    }

    public function clearRemovalOptions(): void
    {
        $this->session->unsetData(self::REMOVAL_OPTIONS_KEY);
    }

    private function getOptionsJson(string $key): ?string
    {
        $json = $this->session->getData($key);

        return is_string($json) && $json !== '' ? $json : null;
    }
}
