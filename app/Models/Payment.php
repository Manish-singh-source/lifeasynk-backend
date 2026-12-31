<?php

namespace App\Models;

class Payment extends Record
{
    protected function casts(): array
    {
        return ['amount_paise' => 'integer', 'tax_paise' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class)->oldest();
    }
}
