<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    /** Stock level limits: a blood type at or below `critical` units is critical, and so on. */
    public const STOCK_DEFAULTS = ['stock_critical' => 5, 'stock_low' => 15, 'stock_moderate' => 25];

    /**
     * The three stock limits, with defaults for anything the admin has not changed.
     *
     * @return array{stock_critical: int, stock_low: int, stock_moderate: int}
     */
    public static function stockThresholds(): array
    {
        $stored = static::query()->whereIn('key', array_keys(self::STOCK_DEFAULTS))->pluck('value', 'key');

        return collect(self::STOCK_DEFAULTS)
            ->map(fn (int $default, string $key) => (int) ($stored[$key] ?? $default))
            ->all();
    }
}
