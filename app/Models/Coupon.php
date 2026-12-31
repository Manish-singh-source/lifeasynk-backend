<?php

namespace App\Models;

class Coupon extends Record
{
    protected function casts(): array
    {
        return ['ends_at' => 'immutable_datetime', 'value' => 'integer', 'use_limit' => 'integer', 'used' => 'integer'];
    }
}
