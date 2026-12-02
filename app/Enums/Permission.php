<?php

namespace App\Enums;

use Illuminate\Validation\Rule;

enum Permission: string
{
    case Events = 'events';
    case Attendees = 'attendees';
    case Passes = 'passes';
    case CheckIn = 'check_in';

    public function label(): string
    {
        return match ($this) {
            self::Events => 'Events',
            self::Attendees => 'Attendees',
            self::Passes => 'Passes',
            self::CheckIn => 'Check-in',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Events => 'Manage company events.',
            self::Attendees => 'Manage attendee records.',
            self::Passes => 'Issue and view event passes.',
            self::CheckIn => 'Verify passes and record entry.',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function rules(array $allowed): array
    {
        return [
            'permissions' => ['sometimes', 'array', 'list'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in($allowed)],
        ];
    }
}
