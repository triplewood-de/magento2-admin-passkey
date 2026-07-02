<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\Auth;

use Magento\Framework\App\Request\Http;
use Magento\Framework\Exception\AuthenticationException;
use Magento\User\Model\User;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Model\Config;

class PasswordLoginPolicy
{
    public function __construct(
        private readonly Config $config,
        private readonly CredentialRepositoryInterface $credentialRepository,
        private readonly Http $request
    ) {
    }

    /**
     * @throws AuthenticationException
     */
    public function assertPasswordLoginAllowed(User $user): void
    {
        if (!$this->config->isEnabled()
            || !$this->config->isPasswordLoginDisallowedWithPasskey()
            || (string)$this->request->getFullActionName() !== 'adminhtml_auth_login'
        ) {
            return;
        }

        $userId = (int)$user->getId();
        if ($userId > 0 && $this->credentialRepository->hasActiveForUserId($userId)) {
            throw new AuthenticationException(__('Use passkey login for this admin user.'));
        }
    }
}
