<?php

namespace App\Models;

use Database\Factories\DonationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['donor_id', 'appointment_id', 'blood_unit_id', 'donation_date', 'volume_ml', 'notes'])]
class Donation extends Model
{
    /** @use HasFactory<DonationFactory> */
    use HasFactory;

    /** A standard whole blood donation. */
    public const STANDARD_VOLUME_ML = 450;

    /**
     * Same default as the database column.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'volume_ml' => self::STANDARD_VOLUME_ML,
    ];

    /**
     * The donor who gave the blood.
     *
     * @return BelongsTo<User, $this>
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    /**
     * The booking this donation came from (none for walk-ins).
     *
     * @return BelongsTo<Appointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * The blood unit this donation produced, once it is in the inventory.
     *
     * @return BelongsTo<BloodUnit, $this>
     */
    public function bloodUnit(): BelongsTo
    {
        return $this->belongsTo(BloodUnit::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'donation_date' => 'date',
            'volume_ml' => 'integer',
        ];
    }
}
