<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Observer;

use Magento\Backend\Model\Auth\Session;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Model\Config;
use Triplewood\AdminPasskey\Model\TwoFactor\Access;

class ForceSetup implements ObserverInterface
{
    private const ALLOWED_FULL_ACTIONS = [
        'adminhtml_auth_logout',
        'adminpasskey_manage_index',
        'adminpasskey_manage_registeroptions',
        'adminpasskey_manage_register',
        'adminpasskey_manage_removeoptions',
        'adminpasskey_manage_remove',
    ];

    public function __construct(
        private readonly Config $config,
        private readonly Session $authSession,
        private readonly CredentialRepositoryInterface $credentialRepository,
        private readonly AuthorizationInterface $authorization,
        private readonly Access $twoFactorAccess,
        private readonly UrlInterface $url,
        private readonly ActionFlag $actionFlag,
        private readonly ManagerInterface $messageManager
    ) {
    }

    public function execute(Observer $observer): void
    {
        if (!$this->config->isEnabled()
            || !$this->config->isForceSetupEnabled()
            || !$this->authSession->isLoggedIn()
            || $this->twoFactorAccess->isGranted()
        ) {
            return;
        }

        $request = $observer->getEvent()->getRequest();
        $fullActionName = (string)$request->getFullActionName();
        if (in_array($fullActionName, self::ALLOWED_FULL_ACTIONS, true)
            || $this->twoFactorAccess->isAllowedAction($fullActionName)
        ) {
            return;
        }

        $user = $this->authSession->getUser();
        $userId = $user ? (int)$user->getId() : 0;
        if ($userId <= 0
            || $this->credentialRepository->hasActiveForUserId($userId)
            || !$this->authorization->isAllowed('Triplewood_AdminPasskey::manage_own')
        ) {
            return;
        }

        $this->messageManager->addNoticeMessage(__('Set up a passkey to continue.'));
        $this->actionFlag->set('', ActionInterface::FLAG_NO_DISPATCH, true);
        $observer->getEvent()->getControllerAction()->getResponse()
            ->setRedirect($this->url->getUrl('adminpasskey/manage/index'));
    }
}
