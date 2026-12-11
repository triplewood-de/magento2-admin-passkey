<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Auth\Session;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Api\Data\CredentialInterface;

class Manage extends Template
{
    public function __construct(
        Context $context,
        private readonly Session $authSession,
        private readonly CredentialRepositoryInterface $credentialRepository,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getPasskeys(): array
    {
        return $this->credentialRepository->getActiveByUserId((int)$this->authSession->getUser()->getId());
    }

    public function getRegisterOptionsUrl(): string
    {
        return $this->getUrl('adminpasskey/manage/registeroptions');
    }

    public function getRegisterUrl(): string
    {
        return $this->getUrl('adminpasskey/manage/register');
    }

    public function getRemoveOptionsUrl(): string
    {
        return $this->getUrl('adminpasskey/manage/removeoptions');
    }

    public function getRemoveUrl(): string
    {
        return $this->getUrl('adminpasskey/manage/remove');
    }

    public function getDisplayLabel(CredentialInterface $credential): string
    {
        return (string)($credential->getLabel() ?: __('Passkey'));
    }
}
