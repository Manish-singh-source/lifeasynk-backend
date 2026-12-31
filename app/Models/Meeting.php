<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Meeting extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'attendees' => 'array', 'remind_minutes' => 'integer'];
    }
}
