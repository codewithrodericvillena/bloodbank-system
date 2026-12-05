<?php

namespace App\Models;

use Database\Factories\BloodUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['donor_id', 'blood_type', 'units_available', 'collection_date', 'expiration_date', 'status', 'notes'])]
class BloodUnit extends Model
{
    /** @use HasFactory<BloodUnitFactory> */
    use HasFactory;

    /** Stored blood types (a unit always has a known type, so no "Unknown"). */
    public const BLOOD_TYPES = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

    public const STATUSES = ['available', 'reserved', 'used', 'expired', 'discarded'];

    /** Red blood cells keep for 42 days. */
    public const SHELF_LIFE_DAYS = 42;

    /**
     * Same default as the database column.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'available',
        'units_available' => 1,
    ];

    /**
     * The donor who gave this blood.
     *
     * @return BelongsTo<User, $this>
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'collection_date' => 'date',
            'expiration_date' => 'date',
            'units_available' => 'integer',
        ];
    }
}
