<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Bill;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Each bill is one payment to make. Marking it paid creates the next one. No money moves. */
class BillService
{
    private const SOON_DAYS = 7;

    private const MONTH_DAYS = 30;

    private const STEP = ['once' => 0, 'monthly' => 1, 'quarterly' => 3, 'yearly' => 12];

    public function __construct(private MoneyCategoryService $categories) {}

    public function today(User $user): string
    {
        return CarbonImmutable::now($user->timezone)->format('Y-m-d');
    }

    /** Overdue starts the day after the due date. Loans use this too. */
    public function dueStatus(string $dueOn, string $today): string
    {
        if ($dueOn < $today) {
            return 'overdue';
        }

        return $dueOn <= CarbonImmutable::parse($today)->addDays(self::SOON_DAYS)->format('Y-m-d') ? 'due_soon' : 'upcoming';
    }

    /** Goes back to the first day chosen after a shorter month: 31 Jan, 28 Feb, 31 Mar. */
    private function nextDue(string $dueOn, string $repeat, int $dueDay): string
    {
        $month = CarbonImmutable::parse($dueOn)->startOfMonth()->addMonths(self::STEP[$repeat]);

        return $month->day(min($dueDay, $month->daysInMonth))->format('Y-m-d');
    }

    public function toArray(Bill $b, string $today): array
    {
        return [
            'id' => $b->id, 'name' => $b->name, 'amountPaise' => $b->amount_paise, 'dueOn' => $b->due_on, 'repeat' => $b->repeat,
            'autoPay' => $b->auto_pay, 'note' => $b->note, 'categoryId' => $b->category_id, 'status' => $b->paid_on ? 'paid' : $this->dueStatus($b->due_on, $today),
            'paidOn' => $b->paid_on, 'paidPaise' => $b->paid_paise, 'createdAt' => Api::iso($b->created_at),
        ];
    }

    public function input(array $body, ?string $category = null): array
    {
        $name = is_string($body['name'] ?? null) ? trim($body['name']) : '';
        if ($name === '' || mb_strlen($name) > 80) {
            throw Api::invalid($name === '' ? 'Name is required.' : 'Name can have 80 characters at most.', 'name');
        }
        $amount = Api::paise($body['amountPaise'] ?? null);
        $dueOn = Api::date($body['dueOn'] ?? null, 'dueOn');
        if (! isset(self::STEP[$body['repeat'] ?? ''])) {
            throw Api::invalid('Choose a valid repeat.', 'repeat');
        }

        return [
            'name' => $name, 'amount_paise' => $amount, 'due_on' => $dueOn, 'repeat' => $body['repeat'],
            'auto_pay' => ($body['autoPay'] ?? false) === true, 'note' => mb_substr((string) ($body['note'] ?? ''), 0, 120),
            'category_id' => $this->categories->optional($body['categoryId'] ?? null, $category),
        ];
    }

    public function summary(User $user): array
    {
        $today = $this->today($user);
        $all = $user->bills()->get();
        $unpaid = $all->whereNull('paid_on');
        $total = fn ($bills) => ['count' => $bills->count(), 'amountPaise' => (int) $bills->sum(fn (Bill $b) => $b->paid_paise ?? $b->amount_paise)];
        $near = $unpaid->filter(fn (Bill $b) => $b->due_on <= CarbonImmutable::parse($today)->addDays(self::MONTH_DAYS)->format('Y-m-d'));

        return [
            'unpaidCount' => $unpaid->count(),
            'toPay' => $total($near) + ['by' => $near->max('due_on')],
            'overdue' => $total($unpaid->filter(fn (Bill $b) => $b->due_on < $today)),
            'paidThisMonth' => $total($all->filter(fn (Bill $b) => $b->paid_on && str_starts_with($b->paid_on, substr($today, 0, 7)))),
        ];
    }

    /** Records a payment the customer made elsewhere. */
    public function pay(User $user, Bill $bill, mixed $amountPaise, mixed $paidOn): array
    {
        return DB::transaction(function () use ($user, $bill, $amountPaise, $paidOn) {
            $bill = $user->bills()->lockForUpdate()->findOrFail($bill->id);
            $today = $this->today($user);
            // The same payment sent twice, such as from two devices, counts once.
            if (! $bill->paid_on) {
                $paid = Api::paise($amountPaise);
                $on = Api::date($paidOn, 'paidOn');
                if ($on > $today) {
                    throw Api::invalid('The payment date cannot be in the future.', 'paidOn');
                }
                $bill->fill(['paid_on' => $on, 'paid_paise' => $paid]);
                if ($bill->repeat !== 'once') {
                    $next = $bill->replicate(['paid_on', 'paid_paise', 'next_id']);
                    $next->due_on = $this->nextDue($bill->due_on, $bill->repeat, $bill->due_day);
                    $next->save();
                    $bill->next_id = $next->id;
                }
                $bill->save();
            }
            $next = $bill->next_id ? $user->bills()->find($bill->next_id) : null;

            return ['bill' => $this->toArray($bill, $today), 'next' => $next ? $this->toArray($next, $today) : null];
        });
    }

    /** Takes back a payment marked by mistake, with the next bill it created. */
    public function unpay(User $user, Bill $bill): array
    {
        return DB::transaction(function () use ($user, $bill) {
            if ($bill->paid_on) {
                $next = $bill->next_id ? $user->bills()->find($bill->next_id) : null;
                if ($next?->paid_on) {
                    throw Api::conflict('next_paid', 'The next bill is already paid. Undo that payment first.');
                }
                $next?->delete();
                $bill->fill(['paid_on' => null, 'paid_paise' => null, 'next_id' => null])->save();
            }

            return $this->toArray($bill, $this->today($user));
        });
    }

    /** Due and paid are shared by bills and EMIs. */
    public function calendarStatus(bool $paid, string $dueOn, string $today): string
    {
        return $paid ? 'done' : ($dueOn < $today ? 'late' : ($dueOn === $today ? 'due' : 'planned'));
    }

    /** Can also show the coming repeats, which become bills only when the one before is paid. */
    public function onCalendar(User $user, string $from, string $to, bool $repeats = true): array
    {
        $today = $this->today($user);

        return $user->bills()->get()->flatMap(function (Bill $b) use ($from, $to, $repeats, $today) {
            $items = [];
            for ($due = $b->due_on; $due <= $to; $due = $this->nextDue($due, $b->repeat, $b->due_day)) {
                if ($due >= $from) {
                    $items[] = [
                        'kind' => 'bill', 'refId' => $b->id, 'date' => $due, 'at' => null, 'title' => $b->name, 'note' => $b->note,
                        'amountPaise' => $b->paid_paise ?? $b->amount_paise, 'status' => $this->calendarStatus((bool) $b->paid_on, $due, $today),
                        'originalDate' => null, 'doneOn' => $b->paid_on, 'doneAt' => null,
                    ];
                }
                if (! $repeats || $b->paid_on || $b->repeat === 'once') {
                    break;
                }
            }

            // Only the bill itself can be overdue. A repeat whose date has passed is not a bill yet.
            return array_filter($items, fn (array $i) => $i['date'] === $b->due_on || $i['date'] >= $today);
        })->values()->all();
    }
}
