<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\ViewModel\Adminhtml;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Triplewood\AdminPasskey\Model\Config;

class UserMenu implements ArgumentInterface
{
    public function __construct(
        private readonly Config $config
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }
}
