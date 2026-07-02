<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\WebAuthn;

use Magento\Framework\App\Request\Http;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Triplewood\AdminPasskey\Model\Config;
use Webauthn\PublicKeyCredentialRpEntity;

class RelyingPartyProvider
{
    private const RP_NAME = 'Triplewood Admin';

    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly Http $request,
        private readonly Config $config
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function getRpId(): string
    {
        $host = $this->getHost();
        $rpId = $this->config->getRpId();
        if ($rpId === null) {
            return $host;
        }

        $rpId = strtolower($rpId);
        if (!$this->isRpIdAllowedForHost($rpId, $host)) {
            throw new LocalizedException(__('The configured relying party ID does not match the admin URL host.'));
        }

        return $rpId;
    }

    public function getRpName(): string
    {
        return self::RP_NAME;
    }

    /**
     * @throws LocalizedException
     */
    public function getOrigin(): string
    {
        $parts = $this->getAdminBaseUrlParts();
        $scheme = $parts['scheme'] ?? null;
        if (!is_string($scheme) || $scheme === '') {
            throw new LocalizedException(__('Could not determine admin URL origin.'));
        }

        $origin = sprintf('%s://%s', $scheme, $parts['host']);
        $port = $parts['port'] ?? null;
        if (is_int($port) && !$this->isDefaultPort($scheme, $port)) {
            $origin .= sprintf(':%d', $port);
        }

        return $origin;
    }

    /**
     * @throws LocalizedException
     */
    public function getHost(): string
    {
        return $this->getAdminBaseUrlParts()['host'];
    }

    /**
     * @throws LocalizedException
     */
    public function createRpEntity(): PublicKeyCredentialRpEntity
    {
        return PublicKeyCredentialRpEntity::create($this->getRpName(), $this->getRpId());
    }

    /**
     * @return array{scheme?: string, host: string, port?: int}
     * @throws LocalizedException
     */
    private function getAdminBaseUrlParts(): array
    {
        $requestParts = $this->normalizeUrlParts(parse_url($this->request->getDistroBaseUrl()));
        $configuredParts = $this->getConfiguredBaseUrlParts();

        if ($configuredParts === null && $requestParts === null) {
            throw new LocalizedException(__('Could not determine admin URL host.'));
        }

        if ($configuredParts === null) {
            return $requestParts;
        }

        if ($requestParts !== null && $requestParts['host'] !== $configuredParts['host']) {
            throw new LocalizedException(__('The current admin URL host does not match the configured admin URL host.'));
        }

        return $configuredParts;
    }

    /**
     * @throws LocalizedException
     */
    private function getConfiguredBaseUrlParts(): ?array
    {
        $store = $this->storeManager->getStore(Store::ADMIN_CODE);

        return $this->normalizeUrlParts(parse_url($store->getBaseUrl()));
    }

    private function normalizeUrlParts(array|false $parts): ?array
    {
        if (!is_array($parts) || !isset($parts['host']) || !is_string($parts['host']) || $parts['host'] === '') {
            return null;
        }

        $parts['host'] = strtolower($parts['host']);
        if (isset($parts['scheme']) && is_string($parts['scheme'])) {
            $parts['scheme'] = strtolower($parts['scheme']);
        }

        return $parts;
    }

    private function isDefaultPort(string $scheme, int $port): bool
    {
        return ($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80);
    }

    private function isRpIdAllowedForHost(string $rpId, string $host): bool
    {
        if (!$this->isValidDomainName($rpId)) {
            return false;
        }

        if ($rpId === $host) {
            return true;
        }

        if ($rpId === 'localhost') {
            return false;
        }

        return str_ends_with($host, sprintf('.%s', $rpId));
    }

    private function isValidDomainName(string $domain): bool
    {
        return (bool)preg_match(
            '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/',
            $domain
        );
    }
}
