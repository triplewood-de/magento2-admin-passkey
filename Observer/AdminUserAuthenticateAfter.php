<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Triplewood\AdminPasskey\Model\Auth\PasswordLoginPolicy;

class AdminUserAuthenticateAfter implements ObserverInterface
{
    public function __construct(
        private readonly PasswordLoginPolicy $passwordLoginPolicy
    ) {
    }

    public function execute(Observer $observer): void
    {
        if (!$observer->getEvent()->getResult()) {
            return;
        }

        $user = $observer->getEvent()->getUser();
        if ($user instanceof \Magento\User\Model\User) {
            $this->passwordLoginPolicy->assertPasswordLoginAllowed($user);
        }
    }
}
