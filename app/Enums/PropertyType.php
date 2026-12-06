<?php

namespace App\Enums;

enum PropertyType: string
{
    case Hotel = 'hotel';
    case Guesthouse = 'guesthouse';
    case Lodge = 'lodge';
    case BedAndBreakfast = 'bed_and_breakfast';
    case Resort = 'resort';
    case Apartment = 'apartment';

    public function label(): string
    {
        return match ($this) {
            self::Hotel => 'Hotel',
            self::Guesthouse => 'Guesthouse',
            self::Lodge => 'Lodge',
            self::BedAndBreakfast => 'Bed & breakfast',
            self::Resort => 'Resort',
            self::Apartment => 'Apartment',
        };
    }

    public function plural(): string
    {
        return match ($this) {
            self::BedAndBreakfast => 'Bed & breakfasts',
            self::Apartment => 'Apartments',
            default => $this->label().'s',
        };
    }
}
