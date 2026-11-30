<?php

use App\ReminderRule;
use App\ReminderUnit;
use Illuminate\Support\Facades\Date;

test('counts a reminder back from the deadline', function () {
    $thursday = Date::parse('2026-03-05');

    expect((new ReminderRule(4, ReminderUnit::Weeks))->before($thursday)->toDateString())->toBe('2026-02-05')
        ->and((new ReminderRule(1, ReminderUnit::Weeks))->before($thursday)->toDateString())->toBe('2026-02-26')
        ->and((new ReminderRule(3, ReminderUnit::WorkingDays))->before($thursday)->toDateString())->toBe('2026-03-02')
        ->and((new ReminderRule(1, ReminderUnit::WorkingDays))->before(Date::parse('2026-03-02'))->toDateString())->toBe('2026-02-27');
});
