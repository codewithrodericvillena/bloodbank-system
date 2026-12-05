<?php

namespace App\Models;

use Database\Factories\BloodRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['requested_blood_type', 'units_needed', 'urgency', 'patient_note', 'status', 'requested_by'])]
class BloodRequest extends Model
{
    /** @use HasFactory<BloodRequestFactory> */
    use HasFactory;

    public const URGENCIES = ['low', 'moderate', 'critical'];

    public const STATUSES = ['open', 'fulfilled', 'cancelled'];

    /** fulfilled and cancelled are final. */
    public const TRANSITIONS = [
        'open' => ['fulfilled', 'cancelled'],
    ];

    /**
     * Same defaults as the database columns.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'open',
        'urgency' => 'moderate',
        'units_needed' => 1,
    ];

    /**
     * Requests that still need blood.
     *
     * @param  Builder<BloodRequest>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', 'open');
    }

    /**
     * The staff member who recorded the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * The statuses staff may move this request to.
     *
     * @return list<string>
     */
    public function allowedStatuses(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'units_needed' => 'integer',
        ];
    }
}
