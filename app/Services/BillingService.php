<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Helpers\Api;
use App\Models\CustomerPlan;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Plan changes, renewals and cancellations.
 *
 * No payment provider is chosen yet. With the "simulate" driver a payment succeeds at once and no money
 * moves. With any other driver nothing can be bought, so a paid plan is never given away by mistake.
 */
class BillingService
{
    private const GRACE_DAYS = 7;

    public function simulates(): bool
    {
        return config('lifesync.payments') === 'simulate';
    }

    /** GST at 18%, included in the price. An accountant must confirm the real rule. */
    public static function includedTax(int $amountPaise): int
    {
        return (int) round($amountPaise * 18 / 118);
    }

    /** What choosing a plan means: pay and start now, change at the end of the paid period, or keep the current one. */
    public function quote(CustomerPlan $current, mixed $planId, mixed $cycle): array
    {
        if (! in_array($cycle, ['monthly', 'yearly'], true)) {
            throw Api::invalid('Choose a valid billing period.', 'cycle');
        }
        $plan = is_string($planId) ? Plan::find($planId) : null;
        if (! $plan || $plan->id === 'free') {
            throw Api::invalid('Choose a plan from the list.', 'planId');
        }
        $now = CarbonImmutable::now();
        $start = ['planId' => $plan->id, 'planName' => $plan->name, 'cycle' => $cycle];

        // After a failed renewal nothing is paid up, even when the customer has also cancelled.
        $paidUp = $current->status === 'active' || ($current->status === 'cancelling' && ! $current->grace_ends_at);
        if ($paidUp && $current->plan_id === $plan->id && $current->cycle === $cycle) {
            if ($current->status === 'active' && ! $current->next) {
                throw Api::conflict('no_change', 'You already have this plan.');
            }

            return $start + ['when' => 'keep', 'amountPaise' => 0, 'creditPaise' => 0, 'startsAt' => Api::iso($current->renews_at), 'pricePaise' => $current->price_paise];
        }

        $price = $cycle === 'monthly' ? $plan->monthly_paise : $plan->yearly_paise;
        if ($plan->status !== 'active' || $price === null) {
            throw Api::invalid('This plan is not on sale.', 'planId');
        }
        $startNow = ['when' => 'now', 'startsAt' => Api::iso($now), 'pricePaise' => $price];
        if (! $paidUp) {
            return $start + $startNow + ['amountPaise' => $price, 'creditPaise' => 0];
        }

        $ends = $current->renews_at;
        $began = $ends->subMonthsNoOverflow($this->months($current->cycle));
        $unused = min(max(($ends->getTimestamp() - $now->getTimestamp()) / max($ends->getTimestamp() - $began->getTimestamp(), 1), 0), 1);
        $credit = (int) round($current->price_paise * $unused);
        $higher = ($plan->monthly_paise ?? 0) > ($current->plan->monthly_paise ?? 0);
        $longer = $plan->id === $current->plan_id && $cycle === 'yearly';
        // When the unused part is worth more than the new price, changing now would waste the customer's money.
        if (($higher || $longer) && $credit < $price) {
            return $start + $startNow + ['amountPaise' => $price - $credit, 'creditPaise' => $credit];
        }

        return $start + ['when' => 'later', 'amountPaise' => 0, 'creditPaise' => 0, 'startsAt' => Api::iso($ends), 'pricePaise' => $price];
    }

    public function checkout(User $user, CustomerPlan $current, mixed $planId, mixed $cycle): void
    {
        $this->notLeaving($user);
        $chosen = $this->quote($current, $planId, $cycle);
        if ($chosen['when'] !== 'now') {
            throw Api::conflict('no_payment', 'This change needs no payment now.');
        }
        if (! $this->simulates()) {
            throw new ApiException('payments_unavailable', 'Payments are not switched on yet.', 503);
        }

        DB::transaction(function () use ($current, $chosen) {
            $now = CarbonImmutable::now();
            $current->fill([
                'plan_id' => $chosen['planId'], 'status' => 'active', 'cycle' => $chosen['cycle'], 'price_paise' => $chosen['pricePaise'],
                'started_at' => $now, 'renews_at' => $now->addMonthsNoOverflow($this->months($chosen['cycle'])), 'grace_ends_at' => null,
                'cancelled_at' => null, 'upgraded_at' => $current->upgraded_at ?? $now, 'next' => null,
            ])->save();
            $this->recordPayment($current, $chosen['amountPaise'], $now);
        });
    }

    public function change(User $user, CustomerPlan $current, mixed $planId, mixed $cycle): void
    {
        $this->notLeaving($user);
        $chosen = $this->quote($current, $planId, $cycle);
        if ($chosen['when'] === 'now') {
            throw Api::conflict('pay_first', 'This change needs a payment.');
        }
        $next = $chosen['when'] === 'later' ? array_intersect_key($chosen, array_flip(['planId', 'planName', 'cycle', 'pricePaise'])) : null;
        $current->fill(['status' => 'active', 'cancelled_at' => null, 'next' => $next])->save();
    }

    public function cancel(CustomerPlan $current): void
    {
        if (! in_array($current->status, ['active', 'past_due'], true)) {
            throw Api::conflict('not_paid', 'There is no paid plan to cancel.');
        }
        if ($current->status === 'past_due') {
            $current->renews_at = $current->grace_ends_at;
        }
        $current->fill(['status' => 'cancelling', 'cancelled_at' => now(), 'next' => null])->save();
    }

    /** Does what has fallen due: ends trials and cancelled plans, and renews the others. */
    public function settle(CustomerPlan $plan): void
    {
        $due = fn (?CarbonImmutable $at) => $at !== null && $at->lte(now());

        if ($plan->status === 'trialing' && $due($plan->trial_ends_at)) {
            $this->moveToFree($plan, $plan->trial_ends_at);
        } elseif ($plan->status === 'past_due' && $due($plan->grace_ends_at)) {
            $plan->cancelled_at = $plan->grace_ends_at;
            $this->moveToFree($plan, $plan->grace_ends_at);
        } elseif ($plan->status === 'cancelling' && $due($plan->renews_at)) {
            $this->moveToFree($plan, $plan->renews_at);
        } elseif ($plan->status === 'active' && $due($plan->renews_at) && $plan->user?->status === 'active') {
            $this->renew($plan);
        }
    }

    private function renew(CustomerPlan $plan): void
    {
        DB::transaction(function () use ($plan) {
            // Two requests must not both charge the same renewal.
            $plan->setRawAttributes(CustomerPlan::query()->lockForUpdate()->findOrFail($plan->id)->getAttributes(), true);

            while ($plan->status === 'active' && $plan->renews_at?->lte(now())) {
                $at = $plan->renews_at;
                if ($plan->next) {
                    $plan->fill([
                        'plan_id' => $plan->next['planId'], 'cycle' => $plan->next['cycle'], 'price_paise' => $plan->next['pricePaise'],
                        'started_at' => $at, 'next' => null,
                    ]);
                }
                if ($this->simulates()) {
                    $this->recordPayment($plan, $plan->price_paise, $at);
                    $plan->renews_at = $at->addMonthsNoOverflow($this->months($plan->cycle));
                } else {
                    $plan->fill(['status' => 'past_due', 'grace_ends_at' => $at->addDays(self::GRACE_DAYS)]);
                }
                $plan->save();
            }
        });
        $plan->unsetRelation('plan');
    }

    private function moveToFree(CustomerPlan $plan, CarbonImmutable $at): void
    {
        $plan->fill([
            'plan_id' => 'free', 'status' => 'free', 'cycle' => null, 'price_paise' => 0, 'started_at' => $at,
            'renews_at' => null, 'grace_ends_at' => null, 'next' => null,
        ])->save();
        $plan->unsetRelation('plan');
    }

    /** Stands in for the payment provider. */
    private function recordPayment(CustomerPlan $plan, int $amountPaise, CarbonImmutable $at): void
    {
        $number = Payment::query()->whereNotNull('invoice_number')->lockForUpdate()->count() + 1;
        $payment = new Payment([
            'user_id' => $plan->user_id, 'plan_id' => $plan->plan_id, 'amount_paise' => $amountPaise,
            'tax_paise' => self::includedTax($amountPaise), 'status' => 'paid', 'provider_ref' => 'demo_pay_'.bin2hex(random_bytes(6)),
            'invoice_number' => sprintf('LS-%s-%05d', $at->year, $number),
        ]);
        $payment->created_at = $at;
        $payment->save();
    }

    private function months(?string $cycle): int
    {
        return $cycle === 'yearly' ? 12 : 1;
    }

    /** Nobody should be charged again after asking to leave. */
    private function notLeaving(User $user): void
    {
        if ($user->deletion_requested_at) {
            throw Api::conflict('deletion_requested', 'You asked us to delete this account. Choose Keep my account in Settings first.');
        }
    }
}
