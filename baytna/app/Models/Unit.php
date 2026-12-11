<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Anything lettable: a whole unit, a room or partition inside it, or a bed inside a room (tree via parent_id). */
class Unit extends Model
{
    use BelongsToAccount;

    public const KINDS = ['unit' => 'Unit', 'room' => 'Room', 'partition' => 'Partition', 'bed' => 'Bed'];

    public const STATUSES = ['available' => 'Available', 'maintenance' => 'Under maintenance', 'unavailable' => 'Unavailable'];

    protected $guarded = [];

    protected $casts = ['annual_rent' => 'decimal:2'];

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function parent(): BelongsTo { return $this->belongsTo(Unit::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(Unit::class, 'parent_id'); }
    public function leases(): HasMany { return $this->hasMany(Lease::class); }

    public function activeLeases(): HasMany
    {
        return $this->leases()->where('status', 'active');
    }

    /** "Marina Tower › 1204 › Bed A" (landlord panel) */
    public function getLabelAttribute(): string
    {
        return $this->path(' › ');
    }

    /** Property, then each enclosing unit, then this one. The tenant portal joins with " · ". */
    public function path(string $separator): string
    {
        $parts = [$this->name ?: $this->code];
        for ($p = $this->parent; $p; $p = $p->parent) {
            array_unshift($parts, $p->name ?: $p->code);
        }
        array_unshift($parts, $this->property?->name);

        return implode($separator, array_filter($parts));
    }
}
