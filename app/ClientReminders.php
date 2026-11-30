<?php

namespace App;

use App\Models\OfficeAction;

class ClientReminders
{
    /**
     * @return list<array{key: string, label: string, phrase: string, date: string, sent: bool}>
     */
    public function schedule(OfficeAction $officeAction): array
    {
        $officeAction->loadMissing('client');
        $deadline = $officeAction->currentDeadline();
        $sent = $this->sentDates($officeAction);
        $client = $officeAction->client;
        $rules = [
            'first' => ['First reminder', ReminderRule::fromStored($client->first_reminder, ReminderRule::first())],
            'second' => ['Second reminder', ReminderRule::fromStored($client->second_reminder, ReminderRule::second())],
            'third' => ['Third reminder', ReminderRule::fromStored($client->third_reminder, ReminderRule::third())],
        ];
        $schedule = [];

        foreach ($rules as $key => [$label, $rule]) {
            $date = $rule->before($deadline)->toDateString();
            $schedule[] = [
                'key' => $key,
                'label' => $label,
                'phrase' => $rule->phrase(),
                'date' => $date,
                'sent' => in_array($date, $sent, true),
            ];
        }

        return $schedule;
    }

    /**
     * @return array{phrase: string, date: string}|null
     */
    public function due(OfficeAction $officeAction): ?array
    {
        $today = today()->toDateString();
        $due = null;

        foreach ($this->schedule($officeAction) as $reminder) {
            if ($reminder['sent'] || $reminder['date'] > $today) {
                continue;
            }

            if ($due === null || $reminder['date'] < $due['date']) {
                $due = [
                    'phrase' => $reminder['phrase'],
                    'date' => $reminder['date'],
                ];
            }
        }

        return $due;
    }

    public function nextDate(OfficeAction $officeAction): ?string
    {
        $due = $this->due($officeAction);

        if ($due !== null) {
            return $due['date'];
        }

        $next = null;

        foreach ($this->schedule($officeAction) as $reminder) {
            if ($reminder['sent']) {
                continue;
            }

            if ($next === null || $reminder['date'] < $next) {
                $next = $reminder['date'];
            }
        }

        return $next;
    }

    /**
     * @return list<int>
     */
    public function dueIds(): array
    {
        $ids = [];

        foreach (OfficeAction::query()->open()->with('client')->get() as $officeAction) {
            if ($this->due($officeAction) !== null) {
                $ids[] = $officeAction->id;
            }
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function sentDates(OfficeAction $officeAction): array
    {
        $sent = $officeAction->reminders_sent;

        if (! is_array($sent)) {
            return [];
        }

        $dates = [];

        foreach ($sent as $date) {
            if ($date !== '') {
                $dates[] = substr($date, 0, 10);
            }
        }

        return $dates;
    }
}
