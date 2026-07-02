<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Controller\Adminhtml\Manage;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Triplewood\AdminPasskey\Model\ChallengeManager;
use Triplewood\AdminPasskey\Model\WebAuthn\RequestOptions;
use Triplewood\AdminPasskey\Model\WebAuthn\Serializer;

class RemoveOptions extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Triplewood_AdminPasskey::manage_own';

    public function __construct(
        Context $context,
        private readonly Session $authSession,
        private readonly RequestOptions $requestOptions,
        private readonly ChallengeManager $challengeManager,
        private readonly Serializer $serializer,
        private readonly JsonFactory $jsonFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();

        try {
            $options = $this->requestOptions->forUser((int)$this->authSession->getUser()->getId());
            $this->challengeManager->setRemovalOptions($options);

            return $result->setData([
                'success' => true,
                'publicKey' => $this->decodeJson($this->serializer->serialize($options)),
            ]);
        } catch (\Throwable) {
            return $result->setData(['success' => false, 'message' => __('Could not start passkey confirmation.')]);
        }
    }

    private function decodeJson(string $json): array
    {
        $data = json_decode($json, true);

        return is_array($data) ? $data : [];
    }
}
