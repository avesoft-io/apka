<?php

namespace App;

use App\Models\Applicant;
use App\Models\OfficeAction;

class ApplicantRegistry
{
    /**
     * @param  list<array{id: int|null, name: string}>  $applicants
     */
    public function sync(OfficeAction $officeAction, array $applicants): void
    {
        $ids = [];
        $position = 0;
        $seen = [];

        foreach ($applicants as $entry) {
            $applicant = $entry['id'] === null
                ? null
                : Applicant::query()
                    ->where('organization_id', $officeAction->organization_id)
                    ->find($entry['id']);

            if (! $applicant instanceof Applicant) {
                $applicant = Applicant::query()->firstOrCreate([
                    'organization_id' => $officeAction->organization_id,
                    'name' => $entry['name'],
                ]);
            }

            if (isset($seen[$applicant->id])) {
                continue;
            }

            $seen[$applicant->id] = true;
            $ids[$applicant->id] = ['position' => $position];
            $position++;
        }

        $officeAction->applicants()->sync($ids);
        $officeAction->unsetRelation('applicants');
    }
}
