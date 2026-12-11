<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    use BelongsToAccount;

    public const TYPES = [
        'apartment_building' => 'Apartment building',
        'apartment' => 'Single apartment',
        'villa' => 'Villa',
        'townhouse' => 'Townhouse',
        'shared_accommodation' => 'Shared accommodation',
        'labour_camp' => 'Labour / staff accommodation',
        'office' => 'Office',
        'shop' => 'Shop / retail',
        'warehouse' => 'Warehouse',
        'mixed_use' => 'Mixed use',
    ];

    public const EMIRATES = ['Dubai', 'Abu Dhabi', 'Sharjah', 'Ajman', 'Umm Al Quwain', 'Ras Al Khaimah', 'Fujairah'];

    protected $guarded = [];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
