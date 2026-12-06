<?php

namespace App\Models;

use Database\Factories\BloodUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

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
     * Which status a unit may move to, by hand, from its current status.
     * used / expired / discarded are final. "expired" is only set by the system.
     */
    public const TRANSITIONS = [
        'available' => ['reserved', 'used', 'discarded'],
        'reserved' => ['available', 'used', 'discarded'],
    ];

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
     * Only units that can still be given to a patient.
     *
     * @param  Builder<BloodUnit>  $query
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        // The date check keeps counts right even before the daily expiry job runs.
        $query->where('status', 'available')->whereDate('expiration_date', '>=', today());
    }

    /**
     * The statuses an admin may move this unit to right now.
     * A unit past its expiration date can only be discarded.
     *
     * @return list<string>
     */
    public function allowedStatuses(): array
    {
        $next = self::TRANSITIONS[$this->status] ?? [];

        if ($this->daysUntilExpiry() < 0) {
            return array_values(array_intersect($next, ['discarded']));
        }

        return $next;
    }

    /**
     * How full the stock of one blood type is, from its total units.
     * Limits default to the original clinic system (5 / 15 / 25) and can be changed in admin settings.
     *
     * @param  array{stock_critical: int, stock_low: int, stock_moderate: int}|null  $limits
     */
    public static function stockLevel(int $units, ?array $limits = null): string
    {
        $limits ??= Setting::stockThresholds();

        return match (true) {
            $units <= $limits['stock_critical'] => 'critical',
            $units <= $limits['stock_low'] => 'low',
            $units <= $limits['stock_moderate'] => 'moderate',
            default => 'sufficient',
        };
    }

    /**
     * Available units and stock level for every blood type, e.g.
     * ['O+' => ['units' => 12, 'level' => 'low'], 'A-' => [...], ...]
     *
     * @return Collection<string, array{units: int, level: string}>
     */
    public static function stockSummary(): Collection
    {
        // From inside the model, start from a query: static::available() would call the
        // protected scope method directly instead of going through Laravel's builder.
        $totals = static::query()->available()
            ->selectRaw('blood_type, SUM(units_available) as units')
            ->groupBy('blood_type')
            ->pluck('units', 'blood_type');

        $limits = Setting::stockThresholds();

        return collect(self::BLOOD_TYPES)->mapWithKeys(fn (string $type) => [
            $type => [
                'units' => (int) ($totals[$type] ?? 0),
                'level' => self::stockLevel((int) ($totals[$type] ?? 0), $limits),
            ],
        ]);
    }

    /**
     * Whole days until this unit expires (negative once it has expired).
     */
    public function daysUntilExpiry(): int
    {
        return (int) today()->diffInDays($this->expiration_date, false);
    }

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
