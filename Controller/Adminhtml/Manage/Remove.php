<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Controller\Adminhtml\Manage;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Triplewood\AdminPasskey\Api\CredentialRepositoryInterface;
use Triplewood\AdminPasskey\Model\ChallengeManager;
use Triplewood\AdminPasskey\Model\WebAuthn\AssertCredential;

class Remove extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Triplewood_AdminPasskey::manage_own';

    public function __construct(
        Context $context,
        private readonly Session $authSession,
        private readonly CredentialRepositoryInterface $credentialRepository,
        private readonly ChallengeManager $challengeManager,
        private readonly AssertCredential $assertCredential,
        private readonly JsonFactory $jsonFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $passkeyId = (int)$this->getRequest()->getParam('passkey_id');
        $userId = (int)$this->authSession->getUser()->getId();

        try {
            $target = $this->credentialRepository->findByUserIdAndPasskeyId($userId, $passkeyId);
            $this->confirmRemoval($userId, (int)$target->getPasskeyId());
            $this->credentialRepository->revoke($passkeyId);
            $this->challengeManager->clearRemovalOptions();

            return $result->setData(['success' => true]);
        } catch (\Throwable $exception) {
            $this->challengeManager->clearRemovalOptions();

            return $result->setData(['success' => false, 'message' => __('Could not remove passkey.')]);
        }
    }

    /**
     * @throws LocalizedException
     */
    private function confirmRemoval(int $userId, int $targetPasskeyId): void
    {
        $password = (string)$this->getRequest()->getParam('password');
        if ($password !== '') {
            $this->authSession->getUser()->performIdentityCheck($password);

            return;
        }

        $options = $this->challengeManager->getRemovalOptions();
        $credentialJson = (string)$this->getRequest()->getParam('credential');
        if ($options === null || $credentialJson === '') {
            throw new LocalizedException(__('Confirm passkey removal.'));
        }

        $confirmationCredential = $this->assertCredential->execute($credentialJson, $options, $userId);
        if ((int)$confirmationCredential->getPasskeyId() === $targetPasskeyId) {
            throw new LocalizedException(__('Use a different passkey to confirm removal.'));
        }
    }
}
