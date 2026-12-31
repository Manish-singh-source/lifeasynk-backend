<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Reminder extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['every' => 'integer', 'important' => 'boolean', 'on' => 'boolean', 'done' => 'array', 'scheduled_from' => 'immutable_datetime'];
    }
}
