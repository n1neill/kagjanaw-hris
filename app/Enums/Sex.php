<?php

namespace App\Enums;

/**
 * Sex as recorded on the CSC Personal Data Sheet.
 */
enum Sex: string
{
    case Male = 'male';
    case Female = 'female';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Male',
            self::Female => 'Female',
        };
    }

    /**
     * Courtesy title used before a name on certificates, e.g. "Mr.".
     */
    public function honorific(): string
    {
        return match ($this) {
            self::Male => 'Mr.',
            self::Female => 'Ms.',
        };
    }

    /**
     * Object pronoun, e.g. "it may serve him best".
     */
    public function objectPronoun(): string
    {
        return match ($this) {
            self::Male => 'him',
            self::Female => 'her',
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
