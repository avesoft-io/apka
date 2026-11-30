<?php

namespace App\Policies;

use App\Models\Applicant;
use App\Models\User;

class ApplicantPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Applicant $applicant): bool
    {
        return $applicant->organization_id === $user->organization_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Applicant $applicant): bool
    {
        return $applicant->organization_id === $user->organization_id;
    }
}
