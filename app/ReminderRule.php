<?php

namespace App;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

final class ReminderRule
{
    public function __construct(
        public int $amount,
        public ReminderUnit $unit,
    ) {}

    public static function first(): self
    {
        return new self(4, ReminderUnit::Weeks);
    }

    public static function second(): self
    {
        return new self(1, ReminderUnit::Weeks);
    }

    public static function third(): self
    {
        return new self(3, ReminderUnit::WorkingDays);
    }

    public function offset(): string
    {
        return $this->amount.' '.$this->unit->label($this->amount);
    }

    public function phrase(): string
    {
        return $this->offset().' before the deadline';
    }

    public function before(CarbonInterface $deadline): CarbonInterface
    {
        $date = Date::parse($deadline)->startOfDay();

        if ($this->unit === ReminderUnit::Weeks) {
            return $date->subWeeks($this->amount);
        }

        if ($this->unit === ReminderUnit::Days) {
            return $date->subDays($this->amount);
        }

        $remaining = $this->amount;

        while ($remaining > 0) {
            $date = $date->subDay();

            if ($date->isWeekend()) {
                continue;
            }

            $remaining--;
        }

        return $date;
    }

    public static function fromStored(?string $value, self $fallback): self
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        return self::parse($value) ?? $fallback;
    }

    public static function parse(string $value): ?self
    {
        if (preg_match('/^(\d+) (week|weeks|working day|working days|day|days)$/', $value, $matches) !== 1) {
            return null;
        }

        $unit = match ($matches[2]) {
            'week', 'weeks' => ReminderUnit::Weeks,
            'working day', 'working days' => ReminderUnit::WorkingDays,
            default => ReminderUnit::Days,
        };

        return new self((int) $matches[1], $unit);
    }

    /**
     * @return array{amount: int, unit: string}
     */
    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'unit' => $this->unit->value,
        ];
    }
}
