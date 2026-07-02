<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Block\Adminhtml\Login;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\UrlInterface;
use Triplewood\AdminPasskey\Model\Config;

class Button extends Template
{
    public function __construct(
        Context $context,
        private readonly Config $config,
        private readonly UrlInterface $url,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    public function getOptionsUrl(): string
    {
        return $this->url->getUrl('adminpasskey/login/options');
    }

    public function getVerifyUrl(): string
    {
        return $this->url->getUrl('adminpasskey/login/verify');
    }
}
