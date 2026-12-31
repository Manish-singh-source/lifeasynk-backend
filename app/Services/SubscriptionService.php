<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Renewal;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Subscriptions the customer has with other companies. They renew by themselves, so once a renewal day
 * is over it is saved as a renewal, which Money counts as an expense, and the date moves on.
 */
class SubscriptionService
{
    private const STEP = ['monthly' => 1, 'yearly' => 12];

    private const REMIND_DAYS = 3;

    public function __construct(private BillService $bills, private MoneyCategoryService $categories) {}

    private function following(Subscription $s, string $date): string
    {
        $month = CarbonImmutable::parse($date)->startOfMonth()->addMonths(self::STEP[$s->repeat]);

        return $month->day(min($s->due_day, $month->daysInMonth))->format('Y-m-d');
    }

    /** A renewal keeps the price of its own day. */
    public function settle(User $user): void
    {
        $today = $this->bills->today($user);
        $due = fn () => $user->subscriptions()->whereNull('cancelled_on')->where('next_on', '<', $today);
        if (! $due()->exists()) {
            return;
        }
        DB::transaction(function () use ($user, $due, $today) {
            foreach ($due()->lockForUpdate()->get() as $s) {
                while ($s->next_on < $today) {
                    Renewal::query()->withTrashed()->firstOrCreate(
                        ['subscription_id' => $s->id, 'date' => $s->next_on],
                        ['user_id' => $user->id, 'name' => $s->name, 'amount_paise' => $s->amount_paise, 'category_id' => $s->category_id],
                    );
                    $s->next_on = $this->following($s, $s->next_on);
                }
                $s->save();
            }
        });
    }

    public function toArray(Subscription $s): array
    {
        return [
            'id' => $s->id, 'name' => $s->name, 'amountPaise' => $s->amount_paise, 'repeat' => $s->repeat, 'nextOn' => $s->next_on,
            'remindDays' => $s->remind_days, 'note' => $s->note, 'categoryId' => $s->category_id, 'cancelledOn' => $s->cancelled_on,
            'createdAt' => Api::iso($s->created_at),
        ];
    }

    public function renewalArray(Renewal $r): array
    {
        return ['id' => $r->id, 'subscriptionId' => $r->subscription_id, 'name' => $r->name, 'amountPaise' => $r->amount_paise, 'date' => $r->date];
    }

    public function nextOn(User $user, mixed $value): string
    {
        $nextOn = Api::date($value, 'nextOn');
        if ($nextOn < $this->bills->today($user)) {
            throw Api::invalid('Choose today or a later date.', 'nextOn');
        }

        return $nextOn;
    }

    public function input(User $user, array $body, ?string $category = null): array
    {
        $name = Api::text($body, 'name', 'Name', 80);
        $amount = Api::paise($body['amountPaise'] ?? null);
        $repeat = Api::oneOf($body['repeat'] ?? null, array_keys(self::STEP), 'repeat', 'repeat');
        $nextOn = $this->nextOn($user, $body['nextOn'] ?? null);
        $remind = array_key_exists('remindDays', $body) ? $body['remindDays'] : self::REMIND_DAYS;

        return [
            'name' => $name, 'amount_paise' => $amount, 'repeat' => $repeat, 'next_on' => $nextOn,
            'remind_days' => $remind === null ? null : Api::whole($remind, 'Reminder days', 'remindDays', 1, 30),
            'note' => mb_substr(trim((string) ($body['note'] ?? '')), 0, 120),
            'category_id' => $this->categories->optional($body['categoryId'] ?? null, $category),
        ];
    }

    private function item(string $refId, string $date, string $title, string $note, int $amount, string $status, ?string $doneOn): array
    {
        return [
            'kind' => 'subscription', 'refId' => $refId, 'date' => $date, 'at' => null, 'title' => $title, 'note' => $note,
            'amountPaise' => $amount, 'status' => $status, 'originalDate' => null, 'doneOn' => $doneOn, 'doneAt' => null,
        ];
    }

    private function coming(Subscription $s, string $date, string $today): array
    {
        return $this->item($s->id, $date, $s->name, $s->note, $s->amount_paise, $this->bills->calendarStatus(false, $date, $today), null);
    }

    private function renewed(Renewal $r): array
    {
        return $this->item($r->subscription_id, $r->date, $r->name, '', $r->amount_paise, 'done', $r->date);
    }

    /** Past renewals, and the coming ones of active subscriptions. */
    public function onCalendar(User $user, string $from, string $to): array
    {
        $this->settle($user);
        $today = $this->bills->today($user);
        $items = $user->renewals()->whereBetween('date', [$from, $to])->get()->map(fn (Renewal $r) => $this->renewed($r))->all();
        foreach ($user->subscriptions()->whereNull('cancelled_on')->get() as $s) {
            for ($date = $s->next_on; $date <= $to; $date = $this->following($s, $date)) {
                if ($date >= $from) {
                    $items[] = $this->coming($s, $date, $today);
                }
            }
        }

        return $items;
    }

    /** `from` is the day the reminder starts. */
    public function notices(User $user): array
    {
        $this->settle($user);
        $today = $this->bills->today($user);
        $soon = $user->subscriptions()->whereNull('cancelled_on')->whereNotNull('remind_days')->get()
            ->map(fn (Subscription $s) => ['item' => $this->coming($s, $s->next_on, $today), 'from' => CarbonImmutable::parse($s->next_on)->subDays($s->remind_days)->format('Y-m-d')])
            ->filter(fn (array $n) => $n['from'] <= $today)->values()->all();

        return [...$soon, ...$user->renewals()->get()->map(fn (Renewal $r) => ['item' => $this->renewed($r), 'from' => $r->date])->all()];
    }
}
