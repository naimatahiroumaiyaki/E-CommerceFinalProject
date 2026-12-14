<?php

final class DeliveryPolicy
{
    private const REGION_FEES = [
        'Greater Accra' => 50.00,
        'Eastern' => 55.00,
        'Central' => 60.00,
        'Ashanti' => 60.00,
        'Western' => 65.00,
        'Western North' => 70.00,
        'Volta' => 65.00,
        'Oti' => 75.00,
        'Bono' => 70.00,
        'Bono East' => 70.00,
        'Ahafo' => 70.00,
        'Northern' => 90.00,
        'Savannah' => 90.00,
        'North East' => 95.00,
        'Upper East' => 100.00,
        'Upper West' => 100.00
    ];

    public static function regionFees(): array
    {
        return self::REGION_FEES;
    }

    public static function feeFor(string $fulfilment, string $region): float
    {
        if ($fulfilment === 'pickup') {
            return 0.00;
        }

        if (
            $fulfilment !== 'delivery' ||
            !array_key_exists($region, self::REGION_FEES)
        ) {
            throw new DomainException(
                'Please select a valid delivery region.'
            );
        }

        return self::REGION_FEES[$region];
    }
}
