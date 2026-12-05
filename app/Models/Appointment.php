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
     * Which status the clinic may move a booking to by hand.
     * completed is only set by logging the donation; completed, cancelled and no_show are final.
     */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'no_show', 'cancelled'],
        'confirmed' => ['no_show', 'cancelled'],
    ];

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
     * The statuses clinic staff may move this booking to right now.
     * A donor cannot be a "no-show" for a drive that has not happened yet.
     *
     * @return list<string>
     */
    public function allowedStatuses(): array
    {
        $next = self::TRANSITIONS[$this->status] ?? [];

        if ($this->drive->drive_date->gt(today())) {
            $next = array_values(array_diff($next, ['no_show']));
        }

        return $next;
    }

    /**
     * Whether staff can record the donation for this booking: it must still
     * hold a slot and its drive day must have come.
     */
    public function canLogDonation(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true)
            && $this->drive->drive_date->lte(today());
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
