<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Plugin;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Registry;
use Magento\User\Block\User\Edit\Tabs;
use Magento\User\Model\User;
use Triplewood\AdminPasskey\Block\Adminhtml\User\Tab;

class AdminUserTabs
{
    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly Registry $registry
    ) {
    }

    public function beforeToHtml(Tabs $subject): void
    {
        $user = $this->registry->registry('permissions_user');
        if (!$user instanceof User
            || !(int)$user->getId()
            || !$this->authorization->isAllowed('Triplewood_AdminPasskey::manage_users')
        ) {
            return;
        }

        $content = $subject->getLayout()
            ->createBlock(Tab::class)
            ->setTemplate('Triplewood_AdminPasskey::user/tab.phtml')
            ->toHtml();

        $subject->addTabAfter(
            'triplewood_admin_passkeys',
            [
                'label' => __('Passkeys'),
                'title' => __('Passkeys'),
                'content' => $content,
            ],
            'roles_section'
        );
    }
}
