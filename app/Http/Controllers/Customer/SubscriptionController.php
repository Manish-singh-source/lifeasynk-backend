<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends CustomerController
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function index(Request $request): array
    {
        $view = Api::choice($request, 'view', ['active', 'cancelled']);
        $search = Api::search($request);
        $this->subscriptions->settle($this->user($request));

        $rows = $this->user($request)->subscriptions()->get()
            ->filter(fn (Subscription $s) => ($view === 'cancelled') === (bool) $s->cancelled_on && Api::matches($search, $s->name, $s->note))
            ->sort(fn (Subscription $a, Subscription $b) => ($view === 'cancelled' ? $b->cancelled_on <=> $a->cancelled_on : $a->next_on <=> $b->next_on)
                ?: mb_strtolower($a->name) <=> mb_strtolower($b->name))
            ->values();

        return Api::page($rows, $request, $this->subscriptions->toArray(...));
    }

    /** Active ones only. */
    public function summary(Request $request): array
    {
        $this->subscriptions->settle($this->user($request));
        $active = $this->user($request)->subscriptions()->whereNull('cancelled_on')->get();
        $total = fn (string $repeat) => ['count' => $active->where('repeat', $repeat)->count(), 'amountPaise' => (int) $active->where('repeat', $repeat)->sum('amount_paise')];
        [$monthly, $yearly] = [$total('monthly'), $total('yearly')];

        return ['monthly' => $monthly, 'yearly' => $yearly, 'yearTotalPaise' => $monthly['amountPaise'] * 12 + $yearly['amountPaise']];
    }

    public function renewals(Request $request): array
    {
        $search = Api::search($request);
        $this->subscriptions->settle($this->user($request));
        $rows = $this->user($request)->renewals()->get()
            ->filter(fn ($r) => Api::matches($search, $r->name))
            ->sort(fn ($a, $b) => $b->date <=> $a->date ?: mb_strtolower($a->name) <=> mb_strtolower($b->name))
            ->values();

        return Api::page($rows, $request, $this->subscriptions->renewalArray(...));
    }

    /** For a renewal that was not charged. */
    public function destroyRenewal(Request $request, string $id)
    {
        $this->user($request)->renewals()->findOrFail($id)->delete();

        return response()->noContent();
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        [$id, $subscription] = $this->newRecord($request, Subscription::class);
        if (! $subscription) {
            $input = $this->subscriptions->input($user, $request->all());
            $subscription = $user->subscriptions()->create(['id' => $id, 'due_day' => (int) substr($input['next_on'], 8)] + $input);
        }

        return $this->subscriptions->toArray($subscription);
    }

    /** A new price counts from the next renewal. */
    public function update(Request $request, string $id): array
    {
        $subscription = $this->find($request, $id);
        if ($subscription->cancelled_on) {
            throw Api::conflict('cancelled', 'This subscription is cancelled. Start it again first.');
        }
        $input = $this->subscriptions->input($this->user($request), $request->all(), $subscription->category_id);
        if ($input['next_on'] !== $subscription->next_on) {
            $input['due_day'] = (int) substr($input['next_on'], 8);
        }
        $subscription->fill($input)->save();

        return $this->subscriptions->toArray($subscription);
    }

    /** Only a record. The customer cancels with the company. */
    public function cancel(Request $request, string $id): array
    {
        $subscription = $this->find($request, $id);
        $subscription->cancelled_on ??= Api::now($this->user($request)->timezone)->format('Y-m-d');
        $subscription->save();

        return $this->subscriptions->toArray($subscription);
    }

    public function resume(Request $request, string $id): array
    {
        $subscription = $this->find($request, $id);
        if ($subscription->cancelled_on) {
            $nextOn = $this->subscriptions->nextOn($this->user($request), $request->input('nextOn'));
            if ($nextOn !== $subscription->next_on) {
                $subscription->due_day = (int) substr($nextOn, 8);
            }
            $subscription->fill(['next_on' => $nextOn, 'cancelled_on' => null])->save();
        }

        return $this->subscriptions->toArray($subscription);
    }

    public function destroy(Request $request, string $id)
    {
        $this->find($request, $id)->delete();

        return response()->noContent();
    }

    /** Renewals that have passed are saved first, so a change never loses one. */
    private function find(Request $request, string $id): Subscription
    {
        $this->subscriptions->settle($this->user($request));

        return $this->user($request)->subscriptions()->findOrFail($id);
    }
}
