<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRequest extends Model
{
    use BelongsToAccount;

    public const CATEGORIES = [
        'ac' => 'Air conditioning', 'plumbing' => 'Plumbing', 'electrical' => 'Electrical',
        'appliance' => 'Appliance', 'pest' => 'Pest control', 'cleaning' => 'Cleaning',
        'structural' => 'Structural', 'other' => 'Other',
    ];

    public const PRIORITIES = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'];

    public const STATUSES = ['open' => 'Open', 'in_progress' => 'In progress', 'done' => 'Done'];

    protected $guarded = [];

    protected $casts = ['cost' => 'decimal:2', 'photos' => 'array'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
