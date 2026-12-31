<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class LearningItem extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['slot' => 'integer', 'minutes' => 'integer'];
    }
}
