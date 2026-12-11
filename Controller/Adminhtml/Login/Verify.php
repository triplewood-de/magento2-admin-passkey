<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Controller\Adminhtml\Login;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Triplewood\AdminPasskey\Model\Auth\BackendSessionLogin;
use Triplewood\AdminPasskey\Model\ChallengeManager;
use Triplewood\AdminPasskey\Model\Config;
use Triplewood\AdminPasskey\Model\TwoFactor\Access as TwoFactorAccess;
use Triplewood\AdminPasskey\Model\WebAuthn\AssertCredential;

class Verify extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Backend::admin';

    public function __construct(
        Context $context,
        private readonly Config $config,
        private readonly ChallengeManager $challengeManager,
        private readonly AssertCredential $assertCredential,
        private readonly BackendSessionLogin $backendSessionLogin,
        private readonly TwoFactorAccess $twoFactorAccess,
        private readonly UrlInterface $url,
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

        $options = $this->challengeManager->getLoginOptions();
        $credentialJson = (string)$this->getRequest()->getParam('credential');
        if ($options === null || $credentialJson === '') {
            return $result->setData(['success' => false, 'message' => __('Could not verify passkey login.')]);
        }

        try {
            $credential = $this->assertCredential->execute($credentialJson, $options);
            $user = $this->backendSessionLogin->execute((int)$credential->getUserId());
            $this->twoFactorAccess->grantAfterPasskeyLogin((int)$user->getId());
            $this->challengeManager->clearLoginOptions();

            return $result->setData([
                'success' => true,
                'redirectUrl' => $this->url->getUrl($this->url->getStartupPageUrl()),
            ]);
        } catch (\Throwable) {
            $this->challengeManager->clearLoginOptions();

            return $result->setData(['success' => false, 'message' => __('Could not verify passkey login.')]);
        }
    }

    protected function _isAllowed(): bool
    {
        return true;
    }
}
