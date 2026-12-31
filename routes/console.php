<?php

use App\Models\CustomerPlan;
use App\Models\EmailLink;
use App\Models\User;
use App\Services\AccountDataService;
use App\Services\BillingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('lifesync:settle', function (BillingService $billing) {
    CustomerPlan::with('user', 'plan')->whereNotIn('status', ['free'])->lazyById()->each(fn (CustomerPlan $plan) => $billing->settle($plan));
})->purpose('End trials, renew plans and close cancelled ones that have fallen due');

Artisan::command('lifesync:erase', function (AccountDataService $data) {
    User::query()->where('status', 'deleted')->where('erase_on', '<=', now())->get()->each(fn (User $user) => $data->erase($user));
    EmailLink::query()->where('expires_at', '<', now())->delete();
})->purpose('Erase the data of closed accounts 30 days after they were closed');

Schedule::command('lifesync:settle')->hourly()->withoutOverlapping();
Schedule::command('lifesync:erase')->daily()->withoutOverlapping();
