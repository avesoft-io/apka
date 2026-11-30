<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\ReminderUnit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $client = $this->route('client');

        return $client instanceof Client && ($this->user()?->can('update', $client) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            ...$this->reminderRules('first_reminder'),
            ...$this->reminderRules('second_reminder'),
            ...$this->reminderRules('third_reminder'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (['first' => 'first reminder', 'second' => 'second reminder', 'third' => 'third reminder'] as $name => $label) {
            $messages[$name.'_reminder_amount.required'] = 'Enter how long before the deadline the '.$label.' is.';
            $messages[$name.'_reminder_amount.integer'] = 'Enter the '.$label.' as a whole number.';
            $messages[$name.'_reminder_amount.min'] = 'The '.$label.' must be at least 1.';
            $messages[$name.'_reminder_amount.max'] = 'The '.$label.' must be 365 or fewer.';
            $messages[$name.'_reminder_unit.enum'] = 'Choose days, working days, or weeks for the '.$label.'.';
        }

        return $messages;
    }

    /**
     * @return array<string, list<ValidationRule|string>>
     */
    private function reminderRules(string $name): array
    {
        return [
            $name.'_amount' => ['required', 'integer', 'min:1', 'max:365'],
            $name.'_unit' => ['required', Rule::enum(ReminderUnit::class)],
        ];
    }
}
