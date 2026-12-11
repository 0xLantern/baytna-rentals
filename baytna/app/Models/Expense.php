<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use BelongsToAccount;

    public const CATEGORIES = [
        'maintenance' => 'Maintenance & repairs',
        'service_charge' => 'Service charge',
        'dewa' => 'DEWA',
        'chiller' => 'Chiller / cooling',
        'cleaning' => 'Cleaning',
        'insurance' => 'Insurance',
        'ejari' => 'Ejari & government fees',
        'commission' => 'Agency commission',
        'other' => 'Other',
    ];

    protected $guarded = [];

    protected $casts = ['date' => 'date', 'amount' => 'decimal:2'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
