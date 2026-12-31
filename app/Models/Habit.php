<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Habit extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['schedule' => 'array', 'done_on' => 'array'];
    }
}
