<?php

namespace App\Models;

class CustomerPlan extends Record
{
    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime', 'renews_at' => 'immutable_datetime', 'trial_ends_at' => 'immutable_datetime', 'grace_ends_at' => 'immutable_datetime', 'upgraded_at' => 'immutable_datetime', 'cancelled_at' => 'immutable_datetime', 'next' => 'array', 'price_paise' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}
