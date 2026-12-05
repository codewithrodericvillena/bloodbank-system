<?php

namespace App\Models;

use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['donor_id', 'blood_drive_id', 'status', 'notes'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    public const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled', 'no_show'];

    /** Bookings that still hold a slot. */
    public const ACTIVE_STATUSES = ['pending', 'confirmed'];

    /**
     * Same default as the database column.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Only bookings that still hold a slot.
     *
     * @param  Builder<Appointment>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /**
     * Whether the donor can still cancel or move this booking:
     * it must still hold a slot and its drive must not be in the past.
     */
    public function isChangeable(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true)
            && $this->drive->drive_date->gte(today());
    }

    /**
     * The donor who booked.
     *
     * @return BelongsTo<User, $this>
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    /**
     * The blood drive that was booked.
     *
     * @return BelongsTo<BloodDrive, $this>
     */
    public function drive(): BelongsTo
    {
        return $this->belongsTo(BloodDrive::class, 'blood_drive_id');
    }
}
