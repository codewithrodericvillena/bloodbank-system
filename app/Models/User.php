<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Eligibility;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'contact_number', 'date_of_birth', 'gender', 'blood_type', 'weight_kg', 'address', 'recent_travel', 'travel_details', 'on_medication', 'medication_details', 'recent_tattoo_or_piercing', 'is_pregnant', 'chronic_conditions'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Allowed values of the `blood_type` column. */
    public const BLOOD_TYPES = ['Unknown', 'O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

    /** Allowed values of the `gender` column. */
    public const GENDERS = ['Male', 'Female', 'Prefer not to say'];

    /**
     * Same defaults as the database columns, so a new User object has them
     * before it is reloaded from MySQL.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'donor',
        'status' => 'active',
        'blood_type' => 'Unknown',
    ];

    /**
     * Blood units this donor has given.
     *
     * @return HasMany<BloodUnit, $this>
     */
    public function bloodUnits(): HasMany
    {
        return $this->hasMany(BloodUnit::class, 'donor_id');
    }

    /**
     * Blood drive bookings this donor has made.
     *
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'donor_id');
    }

    /**
     * Completed donations (the donor's history).
     *
     * @return HasMany<Donation, $this>
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'donor_id');
    }

    /**
     * Whether this donor can give blood today, and why not if they can't.
     */
    public function eligibility(): Eligibility
    {
        return Eligibility::check($this);
    }

    /**
     * Whether this account belongs to clinic staff.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Whether this account is allowed to log in.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_donation_date' => 'date',
            'date_of_birth' => 'date',
            'weight_kg' => 'decimal:2',
            'recent_travel' => 'boolean',
            'on_medication' => 'boolean',
            'recent_tattoo_or_piercing' => 'boolean',
            'is_pregnant' => 'boolean',
        ];
    }
}
