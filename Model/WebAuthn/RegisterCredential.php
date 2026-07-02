<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\WebAuthn;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\User\Model\User;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;
use Triplewood\AdminPasskey\Model\CredentialFactory;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\PublicKeyCredentialCreationOptions;

class RegisterCredential
{
    public function __construct(
        private readonly Serializer $serializer,
        private readonly RelyingPartyProvider $relyingPartyProvider,
        private readonly CredentialFactory $credentialFactory,
        private readonly CredentialRepositoryInterface $credentialRepository,
        private readonly Json $json
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function execute(
        User $user,
        string $credentialJson,
        PublicKeyCredentialCreationOptions $options,
        ?string $label = null
    ): CredentialInterface {
        $userId = (int)$user->getId();
        if ($userId <= 0) {
            throw new LocalizedException(__('A passkey can only be saved for a saved admin user.'));
        }

        try {
            $publicKeyCredential = $this->serializer->deserializePublicKeyCredential($credentialJson);
        } catch (\Throwable $exception) {
            throw new LocalizedException(
                __('The passkey registration response is invalid.'),
                $exception instanceof \Exception ? $exception : null
            );
        }

        $response = $publicKeyCredential->response;
        if (!$response instanceof AuthenticatorAttestationResponse) {
            throw new LocalizedException(__('The passkey registration response is invalid.'));
        }

        try {
            $record = $this->createValidator()->check($response, $options, $this->relyingPartyProvider->getHost());
            $serializedRecord = $this->serializer->serialize($record);
            $transports = $this->json->serialize($record->transports);
        } catch (LocalizedException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new LocalizedException(
                __('Could not verify the passkey registration response.'),
                $exception instanceof \Exception ? $exception : null
            );
        }

        $credential = $this->credentialFactory->create();
        $credential->setUserId($userId);
        $credential->setCredentialId(Base64UrlSafe::encodeUnpadded($record->publicKeyCredentialId));
        $credential->setLabel($this->resolveLabel($label));
        $credential->setPublicKey($serializedRecord);
        $credential->setSignCount($record->counter);
        $credential->setAaguid((string)$record->aaguid);
        $credential->setTransports($transports);
        $credential->setExpiresAt(null);

        return $this->credentialRepository->save($credential);
    }

    /**
     * @throws LocalizedException
     */
    private function createValidator(): AuthenticatorAttestationResponseValidator
    {
        $ceremonyStepManagerFactory = new CeremonyStepManagerFactory();
        $ceremonyStepManagerFactory->setAllowedOrigins([$this->relyingPartyProvider->getOrigin()]);

        return AuthenticatorAttestationResponseValidator::create($ceremonyStepManagerFactory->creationCeremony());
    }

    private function resolveLabel(?string $label): string
    {
        $label = trim((string)$label);

        return $label !== '' ? $label : 'Passkey';
    }
}
