<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Note extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['pinned' => 'boolean'];
    }
}
