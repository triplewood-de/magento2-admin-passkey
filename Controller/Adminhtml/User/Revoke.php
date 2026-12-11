<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Controller\Adminhtml\User;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;

class Revoke extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Triplewood_AdminPasskey::manage_users';

    public function __construct(
        Context $context,
        private readonly CredentialRepositoryInterface $credentialRepository
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        $userId = (int)$this->getRequest()->getParam('user_id');
        $passkeyId = (int)$this->getRequest()->getParam('passkey_id');
        $redirect = $this->resultRedirectFactory->create();

        try {
            $this->credentialRepository->findByUserIdAndPasskeyId($userId, $passkeyId);
            $this->credentialRepository->revoke($passkeyId);
            $this->messageManager->addSuccessMessage(__('The passkey has been revoked.'));
        } catch (\Throwable) {
            $this->messageManager->addErrorMessage(__('The passkey could not be revoked.'));
        }

        return $redirect->setPath('adminhtml/user/edit', ['user_id' => $userId]);
    }

    protected function _isAllowed(): bool
    {
        return $this->_authorization->isAllowed('Triplewood_AdminPasskey::manage_users')
            && $this->_authorization->isAllowed('Magento_User::acl_users');
    }
}
