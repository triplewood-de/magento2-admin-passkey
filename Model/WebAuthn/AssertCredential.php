<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\WebAuthn;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;
use Triplewood\AdminPasskey\Model\Validity;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\PublicKeyCredentialRequestOptions;

class AssertCredential
{
    public function __construct(
        private readonly Serializer $serializer,
        private readonly RelyingPartyProvider $relyingPartyProvider,
        private readonly CredentialRepositoryInterface $credentialRepository,
        private readonly Validity $validity,
        private readonly DateTime $dateTime
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function execute(
        string $credentialJson,
        PublicKeyCredentialRequestOptions $options,
        ?int $expectedUserId = null
    ): CredentialInterface {
        try {
            $publicKeyCredential = $this->serializer->deserializePublicKeyCredential($credentialJson);
        } catch (\Throwable $exception) {
            throw new LocalizedException(
                __('The passkey authentication response is invalid.'),
                $exception instanceof \Exception ? $exception : null
            );
        }

        $response = $publicKeyCredential->response;
        if (!$response instanceof AuthenticatorAssertionResponse) {
            throw new LocalizedException(__('The passkey authentication response is invalid.'));
        }

        $credential = $this->getCredential(Base64UrlSafe::encodeUnpadded($publicKeyCredential->rawId));
        $this->assertCredentialCanBeUsed($credential, $expectedUserId);

        $publicKey = $credential->getPublicKey();
        if ($publicKey === null || $publicKey === '') {
            throw new LocalizedException(__('The passkey credential is invalid.'));
        }

        try {
            $record = $this->serializer->deserializeCredentialRecord($publicKey);
            $record = $this->createValidator()->check(
                $record,
                $response,
                $options,
                $this->relyingPartyProvider->getHost(),
                $expectedUserId === null ? null : hash('sha256', (string)$expectedUserId, true)
            );
            $serializedRecord = $this->serializer->serialize($record);
        } catch (LocalizedException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new LocalizedException(
                __('Could not verify the passkey authentication response.'),
                $exception instanceof \Exception ? $exception : null
            );
        }

        $credential->setPublicKey($serializedRecord);
        $credential->setSignCount($record->counter);
        $credential->setLastUsedAt($this->dateTime->gmtDate());

        return $this->credentialRepository->save($credential);
    }

    /**
     * @throws LocalizedException
     */
    private function getCredential(string $credentialId): CredentialInterface
    {
        try {
            return $this->credentialRepository->getByCredentialId($credentialId);
        } catch (NoSuchEntityException $exception) {
            throw new LocalizedException(__('The passkey credential is invalid.'), $exception);
        }
    }

    /**
     * @throws LocalizedException
     */
    private function assertCredentialCanBeUsed(CredentialInterface $credential, ?int $expectedUserId): void
    {
        if (!$this->validity->isActive($credential)) {
            throw new LocalizedException(__('The passkey credential is not active.'));
        }

        if ($expectedUserId === null) {
            return;
        }

        if ($expectedUserId <= 0 || (int)$credential->getUserId() !== $expectedUserId) {
            throw new LocalizedException(__('The passkey credential does not belong to the expected user.'));
        }
    }

    /**
     * @throws LocalizedException
     */
    private function createValidator(): AuthenticatorAssertionResponseValidator
    {
        $ceremonyStepManagerFactory = new CeremonyStepManagerFactory();
        $ceremonyStepManagerFactory->setAllowedOrigins([$this->relyingPartyProvider->getOrigin()]);

        return AuthenticatorAssertionResponseValidator::create($ceremonyStepManagerFactory->requestCeremony());
    }
}
