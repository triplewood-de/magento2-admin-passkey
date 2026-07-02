<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Block\Adminhtml\User;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;
use Magento\User\Model\User;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;

class Tab extends Template
{
    public function __construct(
        Context $context,
        private readonly Registry $registry,
        private readonly CredentialRepositoryInterface $credentialRepository,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getAdminUser(): ?User
    {
        $user = $this->registry->registry('permissions_user');

        return $user instanceof User ? $user : null;
    }

    public function getPasskeys(): array
    {
        $user = $this->getAdminUser();
        if ($user === null || !(int)$user->getId()) {
            return [];
        }

        return $this->credentialRepository->getActiveByUserId((int)$user->getId());
    }

    public function getRevokeUrl(CredentialInterface $credential): string
    {
        $user = $this->getAdminUser();

        return $this->getUrl('adminpasskey/user/revoke', [
            'user_id' => $user ? (int)$user->getId() : 0,
            'passkey_id' => (int)$credential->getPasskeyId(),
        ]);
    }

    public function getDisplayLabel(CredentialInterface $credential): string
    {
        return (string)($credential->getLabel() ?: __('Passkey'));
    }
}
