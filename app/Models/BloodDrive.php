<?php

namespace App\Models;

use Database\Factories\BloodDriveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['title', 'drive_date', 'start_time', 'end_time', 'location', 'slots_available', 'description', 'status', 'created_by'])]
class BloodDrive extends Model
{
    /** @use HasFactory<BloodDriveFactory> */
    use HasFactory;

    public const STATUSES = ['upcoming', 'ongoing', 'completed', 'cancelled'];

    /**
     * Which status a drive may move to, by hand, from its current status.
     * completed and cancelled are final.
     */
    public const TRANSITIONS = [
        'upcoming' => ['ongoing', 'completed', 'cancelled'],
        'ongoing' => ['completed', 'cancelled'],
    ];

    /**
     * Same defaults as the database columns.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'upcoming',
        'slots_available' => 50,
    ];

    /**
     * Drives donors can still look forward to: not started, not cancelled, not in the past.
     *
     * @param  Builder<BloodDrive>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('status', 'upcoming')->whereDate('drive_date', '>=', today());
    }

    /**
     * Add each drive's number of active bookings as `active_appointments_count`
     * (one query for the whole list instead of one per drive).
     *
     * @param  Builder<BloodDrive>  $query
     */
    #[Scope]
    protected function withSlotCount(Builder $query): void
    {
        $query->withCount(['appointments as active_appointments_count' => fn (Builder $bookings) => $bookings->active()]);
    }

    /**
     * Bookings made for this drive.
     *
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'blood_drive_id');
    }

    /**
     * How many donor slots are still free.
     */
    public function slotsLeft(): int
    {
        $taken = $this->active_appointments_count ?? $this->appointments()->active()->count();

        return max(0, $this->slots_available - $taken);
    }

    /**
     * The admin who created this drive.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The statuses an admin may move this drive to.
     *
     * @return list<string>
     */
    public function allowedStatuses(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }

    /**
     * Details can only be edited until the drive is completed or cancelled.
     */
    public function isEditable(): bool
    {
        return $this->allowedStatuses() !== [];
    }

    /**
     * "8:00 AM – 12:00 PM"
     */
    public function timeRange(): string
    {
        return Carbon::parse($this->start_time)->format('g:i A').' – '.Carbon::parse($this->end_time)->format('g:i A');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'drive_date' => 'date',
            'slots_available' => 'integer',
        ];
    }
}
