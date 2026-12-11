<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ValidityBasis implements OptionSourceInterface
{
    public const CREATED_AT = 'created_at';
    public const LAST_USED_AT = 'last_used_at';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::LAST_USED_AT, 'label' => __('Last Used At')],
            ['value' => self::CREATED_AT, 'label' => __('Created At')],
        ];
    }

    public static function values(): array
    {
        return [
            self::CREATED_AT,
            self::LAST_USED_AT,
        ];
    }
}
