<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\Auth;

use Magento\Backend\Model\Auth\Session;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface as MessageManagerInterface;
use Magento\User\Model\Backend\Config\ObserverConfig;
use Magento\User\Model\ResourceModel\User as UserResource;
use Magento\User\Model\User;
use Magento\User\Model\UserFactory;

class BackendSessionLogin
{
    public function __construct(
        private readonly UserFactory $userFactory,
        private readonly Session $authSession,
        private readonly EventManagerInterface $eventManager,
        private readonly UserResource $userResource,
        private readonly ObserverConfig $observerConfig,
        private readonly UrlInterface $url,
        private readonly MessageManagerInterface $messageManager
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function execute(int $userId): User
    {
        $user = $this->userFactory->create();
        $user->load($userId);

        if (!$user->getId()) {
            throw new LocalizedException(__('The admin user does not exist.'));
        }

        if ((int)$user->getIsActive() !== 1) {
            throw new LocalizedException(
                __(
                    'The account sign-in was incorrect or your account is disabled temporarily. '
                    . 'Please wait and try again later.'
                )
            );
        }

        if (!$user->hasAssigned2Role($user->getId())) {
            throw new LocalizedException(__('More permissions are needed to access this.'));
        }

        $this->validateAccountState($user);
        $this->userResource->recordLogin($user);
        $user->reload();

        $this->authSession->setUser($user);
        $this->authSession->processLogin();
        $this->eventManager->dispatch('backend_auth_user_login_success', ['user' => $user]);

        return $user;
    }

    /**
     * @throws LocalizedException
     */
    private function validateAccountState(User $user): void
    {
        if ($user->getLockExpires() && new \DateTime((string)$user->getLockExpires()) > new \DateTime()) {
            throw new AuthenticationException(
                __(
                    'The account sign-in was incorrect or your account is disabled temporarily. '
                    . 'Please wait and try again later.'
                )
            );
        }

        $userId = (int)$user->getId();
        $this->userResource->unlock($userId);
        $this->checkExpiredPassword($userId);
    }

    private function checkExpiredPassword(int $userId): void
    {
        $latestPassword = $this->userResource->getLatestPassword($userId);
        if (!$latestPassword || !$this->observerConfig->_isLatestPasswordExpired($latestPassword)) {
            return;
        }

        if ($this->observerConfig->isPasswordChangeForced()) {
            $message = __('It\'s time to change your password.');
        } else {
            $message = __('It\'s time to <a href="%1">change your password</a>.', $this->url->getUrl('adminhtml/system_account/'));
        }

        $messages = $this->messageManager->getMessages();
        $messages->deleteMessageByIdentifier(User::MESSAGE_ID_PASSWORD_EXPIRED);

        $this->messageManager->addNoticeMessage($message);
        $message = $messages->getLastAddedMessage();
        if ($message) {
            $message->setIdentifier(User::MESSAGE_ID_PASSWORD_EXPIRED)->setIsSticky(true);
            $this->authSession->setPciAdminUserIsPasswordExpired(true);
        }
    }
}
