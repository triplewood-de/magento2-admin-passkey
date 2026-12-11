<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Test\Unit\Model\WebAuthn;

use Magento\Framework\App\Request\Http;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Triplewood\AdminPasskey\Model\Config;
use Triplewood\AdminPasskey\Model\WebAuthn\RelyingPartyProvider;

class RelyingPartyProviderTest extends TestCase
{
    public function testOriginPrefersConfiguredHttpsBaseUrlForSameHostWhenRequestIsHttp(): void
    {
        $provider = new RelyingPartyProvider(
            $this->storeManager('https://admin.example.com/'),
            $this->request('http://admin.example.com/'),
            $this->config()
        );

        $this->assertSame('https://admin.example.com', $provider->getOrigin());
    }

    public function testOriginUsesConfiguredUrlForMatchingRequestHost(): void
    {
        $provider = new RelyingPartyProvider(
            $this->storeManager('https://admin.example.com:8443/'),
            $this->request('https://admin.example.com/'),
            $this->config()
        );

        $this->assertSame('https://admin.example.com:8443', $provider->getOrigin());
    }

    public function testOriginRejectsUnexpectedRequestHost(): void
    {
        $provider = new RelyingPartyProvider(
            $this->storeManager('https://admin.example.com/'),
            $this->request('https://unexpected.example.com/'),
            $this->config()
        );

        $this->expectException(LocalizedException::class);

        $provider->getOrigin();
    }

    public function testConfiguredParentRpIdIsAcceptedForAdminHost(): void
    {
        $provider = new RelyingPartyProvider(
            $this->storeManager('https://admin.example.com/'),
            $this->request('https://admin.example.com/'),
            $this->config('example.com')
        );

        $this->assertSame('example.com', $provider->getRpId());
    }

    public function testConfiguredRpIdMustMatchAdminHost(): void
    {
        $provider = new RelyingPartyProvider(
            $this->storeManager('https://admin.example.com/'),
            $this->request('https://admin.example.com/'),
            $this->config('attacker.test')
        );

        $this->expectException(LocalizedException::class);

        $provider->getRpId();
    }

    private function request(string $baseUrl): Http
    {
        $request = $this->createMock(Http::class);
        $request->method('getDistroBaseUrl')->willReturn($baseUrl);

        return $request;
    }

    private function storeManager(string $baseUrl): StoreManagerInterface
    {
        $store = $this->createMock(Store::class);
        $store->method('getBaseUrl')->willReturn($baseUrl);

        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->with(Store::ADMIN_CODE)->willReturn($store);

        return $storeManager;
    }

    private function config(?string $rpId = null): Config
    {
        $config = $this->createMock(Config::class);
        $config->method('getRpId')->willReturn($rpId);

        return $config;
    }
}
