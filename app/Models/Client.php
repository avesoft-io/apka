<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\ReminderRule;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string|null $code
 * @property string $first_reminder
 * @property string $second_reminder
 * @property string $third_reminder
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'name', 'code', 'first_reminder', 'second_reminder', 'third_reminder'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use BelongsToOrganization, HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Client $client): void {
            $client->first_reminder = self::storedReminder($client->first_reminder, ReminderRule::first());
            $client->second_reminder = self::storedReminder($client->second_reminder, ReminderRule::second());
            $client->third_reminder = self::storedReminder($client->third_reminder, ReminderRule::third());
        });
    }

    private static function storedReminder(mixed $value, ReminderRule $fallback): string
    {
        return is_string($value) && $value !== '' ? $value : $fallback->offset();
    }

    /**
     * @return HasMany<ClientInstruction, $this>
     */
    public function instructions(): HasMany
    {
        return $this->hasMany(ClientInstruction::class);
    }

    /**
     * @return HasMany<OfficeAction, $this>
     */
    public function officeActions(): HasMany
    {
        return $this->hasMany(OfficeAction::class);
    }
}
