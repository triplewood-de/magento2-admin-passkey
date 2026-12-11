<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model;

use Magento\Backend\Model\Auth\Session;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Triplewood\AdminPasskey\Model\WebAuthn\Serializer;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;

class ChallengeManager
{
    private const CHALLENGE_TTL_SECONDS = 60;
    private const REGISTRATION_OPTIONS_KEY = 'triplewood_admin_passkey_registration_options';
    private const LOGIN_OPTIONS_KEY = 'triplewood_admin_passkey_login_options';
    private const REMOVAL_OPTIONS_KEY = 'triplewood_admin_passkey_removal_options';

    public function __construct(
        private readonly Session $session,
        private readonly Serializer $serializer,
        private readonly ?DateTime $dateTime = null
    ) {
    }

    public function setRegistrationOptions(PublicKeyCredentialCreationOptions $options): void
    {
        $this->setOptions(self::REGISTRATION_OPTIONS_KEY, $this->serializer->serialize($options));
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
        $this->setOptions(self::LOGIN_OPTIONS_KEY, $this->serializer->serialize($options));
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
        $this->setOptions(self::REMOVAL_OPTIONS_KEY, $this->serializer->serialize($options));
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
        if (!is_string($json) || $json === '') {
            return null;
        }

        try {
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->session->unsetData($key);

            return null;
        }

        if (!is_array($payload)
            || !isset($payload['created_at'], $payload['options'])
            || !is_numeric($payload['created_at'])
            || !is_string($payload['options'])
            || $payload['options'] === ''
        ) {
            $this->session->unsetData($key);

            return null;
        }

        if ($this->getCurrentTimestamp() - (int)$payload['created_at'] > self::CHALLENGE_TTL_SECONDS) {
            $this->session->unsetData($key);

            return null;
        }

        return $payload['options'];
    }

    private function setOptions(string $key, string $optionsJson): void
    {
        $payload = json_encode([
            'created_at' => $this->getCurrentTimestamp(),
            'options' => $optionsJson,
        ]);
        if (!is_string($payload)) {
            return;
        }

        $this->session->setData($key, $payload);
    }

    private function getCurrentTimestamp(): int
    {
        return $this->dateTime === null ? time() : (int)$this->dateTime->gmtTimestamp();
    }
}
