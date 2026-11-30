<?php

namespace App;

enum ReminderUnit: string
{
    case Days = 'days';
    case WorkingDays = 'working_days';
    case Weeks = 'weeks';

    public function label(int $amount): string
    {
        $one = $amount === 1;

        return match ($this) {
            self::Days => $one ? 'day' : 'days',
            self::WorkingDays => $one ? 'working day' : 'working days',
            self::Weeks => $one ? 'week' : 'weeks',
        };
    }
}
