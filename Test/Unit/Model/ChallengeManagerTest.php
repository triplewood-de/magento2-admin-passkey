<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Test\Unit\Model;

use Magento\Backend\Model\Auth\Session;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\TestCase;
use Triplewood\AdminPasskey\Model\ChallengeManager;
use Triplewood\AdminPasskey\Model\WebAuthn\Serializer;
use Webauthn\PublicKeyCredentialRequestOptions;

class ChallengeManagerTest extends TestCase
{
    public function testFreshLoginOptionsAreReturned(): void
    {
        $storage = [];
        $manager = $this->manager($storage, 1000);
        $manager->setLoginOptions($this->requestOptions());

        $this->assertInstanceOf(PublicKeyCredentialRequestOptions::class, $manager->getLoginOptions());
    }

    public function testExistingGeneratedCodeCanConstructManagerWithTwoArguments(): void
    {
        $storage = [];
        $manager = new ChallengeManager($this->createSession($storage), new Serializer());
        $manager->setLoginOptions($this->requestOptions());

        $this->assertInstanceOf(PublicKeyCredentialRequestOptions::class, $manager->getLoginOptions());
    }

    public function testExpiredLoginOptionsAreClearedAndRejected(): void
    {
        $storage = [];
        $manager = $this->manager($storage, 1000);
        $manager->setLoginOptions($this->requestOptions());

        $expiredManager = $this->manager($storage, 1061);

        $this->assertNull($expiredManager->getLoginOptions());
        $this->assertSame([], $storage);
    }

    private function manager(array &$storage, int $timestamp): ChallengeManager
    {
        $session = $this->createSession($storage);
        $dateTime = $this->createMock(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn($timestamp);

        return new ChallengeManager($session, new Serializer(), $dateTime);
    }

    private function createSession(array &$storage): Session
    {
        return new class($storage) extends Session {
            private array $testStorage;

            public function __construct(array &$storage)
            {
                $this->testStorage =& $storage;
            }

            public function setData($key, $value = null)
            {
                $this->testStorage[$key] = $value;

                return $this;
            }

            public function getData($key = '', $clear = false)
            {
                $value = $key === '' ? $this->testStorage : ($this->testStorage[$key] ?? null);
                if ($clear && $key !== '') {
                    unset($this->testStorage[$key]);
                }

                return $value;
            }

            public function unsetData($key = null)
            {
                if ($key === null) {
                    $this->testStorage = [];

                    return $this;
                }

                unset($this->testStorage[$key]);

                return $this;
            }
        };
    }

    private function requestOptions(): PublicKeyCredentialRequestOptions
    {
        return PublicKeyCredentialRequestOptions::create(
            str_repeat('a', 32),
            'admin.example.com',
            [],
            PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            60000
        );
    }
}
