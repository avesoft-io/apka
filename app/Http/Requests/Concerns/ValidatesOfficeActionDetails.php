<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;
use App\OfficeActionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

/**
 * @mixin FormRequest
 */
trait ValidatesOfficeActionDetails
{
    /**
     * @return array<string, mixed>
     */
    protected function officeActionRules(bool $allowNewClient, bool $allowAssignee): array
    {
        $clientRules = $allowNewClient
            ? ['nullable', 'integer', $this->sameFirm('clients'), 'required_without:new_client_name']
            : ['required', 'integer', $this->sameFirm('clients')];

        $rules = [
            'client_id' => $clientRules,
            'client_reference' => ['nullable', 'string', 'max:100'],
            'application_number' => ['nullable', 'string', 'max:100', 'required_without:hci_reference'],
            'application_name' => ['nullable', 'string', 'max:255'],
            'hci_reference' => ['nullable', 'string', 'max:100', 'required_without:application_number'],
            'applicants' => ['required', 'array', 'min:1'],
            'applicants.*.id' => ['nullable', 'integer', $this->sameFirm('applicants')],
            'applicants.*.name' => ['required', 'string', 'max:255'],
            'paper_number' => ['required', 'string', 'max:50'],
            'type' => ['required', Rule::enum(OfficeActionType::class)],
            'mailing_date' => ['required', 'date'],
            'response_period_months' => ['required', 'integer', 'min:1', 'max:12'],
            'original_deadline' => ['nullable', 'date', 'after_or_equal:mailing_date'],
            'internal_response_date' => ['nullable', 'date'],
            'reminder_date' => ['nullable', 'date'],
        ];

        if ($allowNewClient) {
            $rules['new_client_name'] = ['nullable', 'string', 'max:255', 'required_without:client_id'];
        }

        if ($allowAssignee) {
            $rules['assignee_id'] = ['nullable', 'integer', $this->sameFirm('users')];
        }

        return $rules;
    }

    protected function sameFirm(string $table): Exists
    {
        $user = $this->user();

        return Rule::exists($table, 'id')->where(
            'organization_id',
            $user instanceof User ? $user->organization_id : 0,
        );
    }

    protected function prepareOfficeActionDetails(): void
    {
        $this->merge([
            'application_number' => $this->blankToNull('application_number'),
            'application_name' => $this->blankToNull('application_name'),
            'hci_reference' => $this->blankToNull('hci_reference'),
            'applicants' => $this->applicantSelections(),
            'original_deadline' => $this->blankToNull('original_deadline'),
            'internal_response_date' => $this->blankToNull('internal_response_date'),
            'reminder_date' => $this->blankToNull('reminder_date'),
            'client_id' => $this->filled('client_id') ? $this->integer('client_id') : null,
            'client_reference' => $this->blankToNull('client_reference'),
            'assignee_id' => $this->filled('assignee_id') ? $this->integer('assignee_id') : null,
            'new_client_name' => $this->blankToNull('new_client_name'),
        ]);
    }

    /**
     * @return list<array{id: int|null, name: string}>
     */
    protected function applicantSelections(): array
    {
        $applicants = $this->input('applicants');

        if (! is_array($applicants)) {
            return [];
        }

        $selections = [];

        foreach ($applicants as $applicant) {
            if (! is_array($applicant)) {
                continue;
            }

            $rawName = $applicant['name'] ?? null;
            $name = is_string($rawName) ? trim($rawName) : '';
            $rawId = $applicant['id'] ?? null;
            $id = is_numeric($rawId) ? (int) $rawId : null;

            if ($name === '') {
                continue;
            }

            $selections[] = [
                'id' => $id,
                'name' => $name,
            ];
        }

        return $selections;
    }

    protected function blankToNull(string $key): ?string
    {
        $value = $this->string($key)->trim()->toString();

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, string>
     */
    protected function officeActionMessages(): array
    {
        return [
            'application_number.required_without' => 'Enter an application number or an HCI reference.',
            'hci_reference.required_without' => 'Enter an application number or an HCI reference.',
            'applicants.required' => 'Choose an applicant, or type a new name and add it.',
            'applicants.min' => 'Choose an applicant, or type a new name and add it.',
            'applicants.*.name.required' => 'Enter an applicant name.',
            'applicants.*.name.max' => 'Enter an applicant name of 255 characters or fewer.',
            'applicants.*.id.exists' => 'Choose an applicant from this firm.',
            'client_id.required_without' => 'Choose a client or enter a new client name.',
            'new_client_name.required_without' => 'Choose a client or enter a new client name.',
        ];
    }

    protected function rejectAssigneeUnlessSupervisor(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();

            if ($this->filled('assignee_id') && (! $user instanceof User || ! $user->isSupervisor())) {
                $validator->errors()->add('assignee_id', 'Only a supervisor can assign an office action.');
            }
        });
    }
}
