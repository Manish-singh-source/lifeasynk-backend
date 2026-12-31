<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Medicine extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['amount' => 'float', 'stock' => 'float', 'weekdays' => 'array', 'times' => 'array', 'month_day' => 'integer', 'scheduled_from' => 'immutable_datetime'];
    }
}
