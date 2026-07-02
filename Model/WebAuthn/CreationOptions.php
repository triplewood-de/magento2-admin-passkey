<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\WebAuthn;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\User\Model\User;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialUserEntity;

class CreationOptions
{
    private const TIMEOUT = 60000;
    private const COSE_ALGORITHM_ES256 = -7;
    private const COSE_ALGORITHM_RS256 = -257;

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
    public function forUser(User $user): PublicKeyCredentialCreationOptions
    {
        $userId = (int)$user->getId();
        if ($userId <= 0) {
            throw new LocalizedException(__('A passkey can only be registered for a saved admin user.'));
        }

        return PublicKeyCredentialCreationOptions::create(
            $this->relyingPartyProvider->createRpEntity(),
            $this->createUserEntity($user, $userId),
            random_bytes(32),
            $this->createPublicKeyCredentialParameters(),
            AuthenticatorSelectionCriteria::create(
                null,
                AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED
            ),
            PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            $this->createExcludedCredentialDescriptors($userId),
            self::TIMEOUT
        );
    }

    /**
     * @return PublicKeyCredentialParameters[]
     */
    private function createPublicKeyCredentialParameters(): array
    {
        return [
            PublicKeyCredentialParameters::createPk(self::COSE_ALGORITHM_ES256),
            PublicKeyCredentialParameters::createPk(self::COSE_ALGORITHM_RS256),
        ];
    }

    private function createUserEntity(User $user, int $userId): PublicKeyCredentialUserEntity
    {
        $username = (string)$user->getUserName();
        $displayName = trim((string)$user->getName()) ?: $username;

        return PublicKeyCredentialUserEntity::create(
            $username,
            hash('sha256', (string)$userId, true),
            $displayName
        );
    }

    /**
     * @return PublicKeyCredentialDescriptor[]
     */
    private function createExcludedCredentialDescriptors(int $userId): array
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
