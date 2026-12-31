<?php

namespace App\Models;

class MasterListItem extends Record
{
    protected function casts(): array
    {
        return ['hidden' => 'boolean'];
    }
}
