<?php

declare(strict_types=1);

namespace Triplewood\AdminPasskey\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ValidityUnit implements OptionSourceInterface
{
    public const DAYS = 'days';
    public const WEEKS = 'weeks';
    public const MONTHS = 'months';
    public const YEARS = 'years';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::DAYS, 'label' => __('Days')],
            ['value' => self::WEEKS, 'label' => __('Weeks')],
            ['value' => self::MONTHS, 'label' => __('Months')],
            ['value' => self::YEARS, 'label' => __('Years')],
        ];
    }

    public static function values(): array
    {
        return [
            self::DAYS,
            self::WEEKS,
            self::MONTHS,
            self::YEARS,
        ];
    }
}
