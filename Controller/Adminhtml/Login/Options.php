<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Controller\Adminhtml\Login;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Triplewood\AdminPasskey\Model\ChallengeManager;
use Triplewood\AdminPasskey\Model\Config;
use Triplewood\AdminPasskey\Model\WebAuthn\RequestOptions;
use Triplewood\AdminPasskey\Model\WebAuthn\Serializer;

class Options extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Backend::admin';

    public function __construct(
        Context $context,
        private readonly Config $config,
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
        if (!$this->config->isEnabled()) {
            return $result->setData(['success' => false, 'message' => __('Passkey login is disabled.')]);
        }

        try {
            $options = $this->requestOptions->forLogin();
            $this->challengeManager->setLoginOptions($options);

            return $result->setData([
                'success' => true,
                'publicKey' => $this->decodeJson($this->serializer->serialize($options)),
            ]);
        } catch (\Throwable) {
            return $result->setData(['success' => false, 'message' => __('Could not start passkey login.')]);
        }
    }

    protected function _isAllowed(): bool
    {
        return true;
    }

    private function decodeJson(string $json): array
    {
        $data = json_decode($json, true);

        return is_array($data) ? $data : [];
    }
}
