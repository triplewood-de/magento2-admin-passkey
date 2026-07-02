<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Credential extends AbstractDb
{
    public const MAIN_TABLE = 'triplewood_admin_passkey_credential';
    public const ID_FIELD_NAME = 'passkey_id';

    protected function _construct(): void
    {
        $this->_init(self::MAIN_TABLE, self::ID_FIELD_NAME);
    }
}
