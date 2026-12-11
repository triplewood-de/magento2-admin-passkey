<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\ResourceModel\Credential;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Triplewood\AdminPasskey\Model\Credential;
use Triplewood\AdminPasskey\Model\ResourceModel\Credential as CredentialResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(Credential::class, CredentialResource::class);
    }
}
