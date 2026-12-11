<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Plugin;

use Magento\Backend\App\AbstractAction;
use Magento\Framework\App\RequestInterface;

class OpenLoginActions
{
    private const OPEN_FULL_ACTIONS = [
        'adminpasskey_login_options',
        'adminpasskey_login_verify',
    ];

    public function aroundDispatch(AbstractAction $subject, callable $proceed, RequestInterface $request): mixed
    {
        $fullActionName = method_exists($request, 'getFullActionName') ? (string)$request->getFullActionName() : '';
        if (!in_array($fullActionName, self::OPEN_FULL_ACTIONS, true)) {
            return $proceed($request);
        }

        $actionName = $request->getActionName();
        $request->setActionName('refresh');

        try {
            return $proceed($request);
        } finally {
            $request->setActionName($actionName);
        }
    }
}
