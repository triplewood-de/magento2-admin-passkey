<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Controller\Adminhtml\Manage;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;
use Triplewood\AdminPasskey\Model\ChallengeManager;
use Triplewood\AdminPasskey\Model\WebAuthn\RegisterCredential;

class Register extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Triplewood_AdminPasskey::manage_own';

    public function __construct(
        Context $context,
        private readonly Session $authSession,
        private readonly ChallengeManager $challengeManager,
        private readonly RegisterCredential $registerCredential,
        private readonly JsonFactory $jsonFactory,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $options = $this->challengeManager->getRegistrationOptions();
        $credentialJson = (string)$this->getRequest()->getParam('credential');
        if ($options === null || $credentialJson === '') {
            $this->challengeManager->clearRegistrationOptions();

            return $result->setData(['success' => false, 'message' => __('Could not save passkey.')]);
        }

        try {
            $credential = $this->registerCredential->execute(
                $this->authSession->getUser(),
                $credentialJson,
                $options,
                (string)$this->getRequest()->getParam('label')
            );
            $this->challengeManager->clearRegistrationOptions();

            return $result->setData(['success' => true, 'passkeyId' => $credential->getPasskeyId()]);
        } catch (LocalizedException $exception) {
            $this->challengeManager->clearRegistrationOptions();
            $this->logger->warning('Admin passkey registration failed.', ['exception' => $exception]);

            return $result->setData([
                'success' => false,
                'message' => $exception instanceof CouldNotSaveException
                    ? __('Could not save passkey.')
                    : $exception->getMessage(),
            ]);
        } catch (\Throwable $exception) {
            $this->challengeManager->clearRegistrationOptions();
            $this->logger->error('Admin passkey registration failed.', ['exception' => $exception]);

            return $result->setData(['success' => false, 'message' => __('Could not save passkey.')]);
        }
    }
}
