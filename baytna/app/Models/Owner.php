<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Owner extends Model
{
    use BelongsToAccount;

    protected $guarded = [];

    protected $casts = ['commission_percent' => 'decimal:2'];

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }
}
