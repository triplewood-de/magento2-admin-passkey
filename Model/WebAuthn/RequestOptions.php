<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\WebAuthn;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialRequestOptions;

class RequestOptions
{
    private const TIMEOUT = 60000;

    public function __construct(
        private readonly RelyingPartyProvider $relyingPartyProvider,
        private readonly CredentialRepositoryInterface $credentialRepository,
        private readonly Json $json
    ) {
    }

    /**
     * @throws LocalizedException
     * @throws \Random\RandomException
     */
    public function forLogin(): PublicKeyCredentialRequestOptions
    {
        return PublicKeyCredentialRequestOptions::create(
            random_bytes(32),
            $this->relyingPartyProvider->getRpId(),
            [],
            PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            self::TIMEOUT
        );
    }

    /**
     * @throws LocalizedException
     * @throws \Random\RandomException
     */
    public function forUser(int $userId): PublicKeyCredentialRequestOptions
    {
        if ($userId <= 0) {
            throw new LocalizedException(__('A passkey request can only be created for a saved admin user.'));
        }

        $allowedCredentials = $this->createAllowedCredentialDescriptors($userId);
        if ($allowedCredentials === []) {
            throw new LocalizedException(__('The admin user has no active passkeys.'));
        }

        return PublicKeyCredentialRequestOptions::create(
            random_bytes(32),
            $this->relyingPartyProvider->getRpId(),
            $allowedCredentials,
            PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            self::TIMEOUT
        );
    }

    /**
     * @return PublicKeyCredentialDescriptor[]
     */
    private function createAllowedCredentialDescriptors(int $userId): array
    {
        $descriptors = [];
        foreach ($this->credentialRepository->getActiveByUserId($userId) as $credential) {
            $credentialId = $credential->getCredentialId();
            if ($credentialId === null || $credentialId === '') {
                continue;
            }

            $descriptors[] = PublicKeyCredentialDescriptor::create(
                PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                Base64UrlSafe::decodeNoPadding($credentialId),
                $this->getTransports($credential)
            );
        }

        return $descriptors;
    }

    /**
     * @return string[]
     */
    private function getTransports(CredentialInterface $credential): array
    {
        $transportsJson = $credential->getTransports();
        if ($transportsJson === null || $transportsJson === '') {
            return [];
        }

        try {
            $transports = $this->json->unserialize($transportsJson);
        } catch (\InvalidArgumentException) {
            return [];
        }

        if (!is_array($transports)) {
            return [];
        }

        return array_values(array_filter($transports, static fn (mixed $transport): bool => is_string($transport)));
    }
}
