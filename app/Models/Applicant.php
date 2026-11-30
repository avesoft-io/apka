<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\ApplicantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'name'])]
class Applicant extends Model
{
    /** @use HasFactory<ApplicantFactory> */
    use BelongsToOrganization, HasFactory;

    /**
     * @return BelongsToMany<OfficeAction, $this>
     */
    public function officeActions(): BelongsToMany
    {
        return $this->belongsToMany(OfficeAction::class)
            ->withPivot('position');
    }
}
