<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;

class ReminderLog extends Model
{
    use BelongsToAccount;

    protected $guarded = [];
}
