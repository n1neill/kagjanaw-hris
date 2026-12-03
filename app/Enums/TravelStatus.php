<?php

namespace App\Enums;

/**
 * Where an official travel stands today. Only Cancelled is set by HR; the
 * others follow from the departure and return dates.
 */
enum TravelStatus: string
{
    case Scheduled = 'scheduled';
    case OnTravel = 'on-travel';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::OnTravel => 'On travel',
            self::Returned => 'Returned',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * The badge colour shown for this status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'blue',
            self::OnTravel => 'yellow',
            self::Returned => 'green',
            self::Cancelled => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
