<?php

namespace App\Http\Requests;

use App\Models\Applicant;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $applicant = $this->route('applicant');

        return $applicant instanceof Applicant
            && ($this->user()?->can('update', $applicant) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $applicant = $this->route('applicant');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('applicants', 'name')
                    ->where('organization_id', $user instanceof User ? $user->organization_id : 0)
                    ->ignore($applicant instanceof Applicant ? $applicant->id : null),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'An applicant with this name already exists.',
        ];
    }
}
