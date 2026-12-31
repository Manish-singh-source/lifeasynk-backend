<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\MoneyEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Income, Expense and Budget. Paid bills, EMIs, renewals and premiums are read from their own modules and never
 * copied here, so each payment counts once and an undone payment stops counting.
 */
class MoneyService
{
    private const MONTHS = 6;

    private const INCOME = [
        'salary' => 'Salary', 'business' => 'Business', 'rent_received' => 'Rent received',
        'interest' => 'Interest', 'gift' => 'Gift', 'refund' => 'Refund', 'other' => 'Other income',
    ];

    public function __construct(private PlanService $plans, private LoanService $loans, private SubscriptionService $subscriptions, private MoneyCategoryService $expense) {}

    private function nameOf(string $id): string
    {
        return self::INCOME[$id] ?? $this->expense->all()->firstWhere('id', $id)?->name ?? 'Other';
    }

    public function categories(): array
    {
        return [
            'income' => collect(self::INCOME)->map(fn (string $name, string $id) => ['id' => $id, 'name' => $name])->values()->all(),
            'expense' => $this->expense->all()->where('hidden', false)->map(fn ($i) => ['id' => $i->id, 'name' => $i->name])->values()->all(),
        ];
    }

    private function entry(string $id, string $kind, int $amount, string $date, string $category, string $note, string $source, ?string $refId, mixed $createdAt): array
    {
        return [
            'id' => $id, 'kind' => $kind, 'amountPaise' => $amount, 'date' => $date, 'categoryId' => $category, 'category' => $this->nameOf($category),
            'note' => $note, 'source' => $source, 'refId' => $refId, 'createdAt' => Api::iso($createdAt),
        ];
    }

    public function toArray(MoneyEntry $e): array
    {
        return $this->entry($e->id, $e->kind, $e->amount_paise, $e->date, $e->category_id, $e->note, 'manual', null, $e->created_at);
    }

    /** Entries the customer made, with what the other modules in their plan have paid. */
    public function entries(User $user): Collection
    {
        $modules = $this->plans->modulesOf($this->plans->of($user)->plan);
        $entries = $user->moneyEntries()->get()->map(fn (MoneyEntry $e) => $this->toArray($e))->toBase();
        $bills = $this->expense->bills();

        if (in_array(12, $modules, true)) {
            $entries = $entries->concat($user->bills()->withTrashed()->whereNotNull('paid_on')->get()->map(fn ($b) => $this->entry(
                "bill:{$b->id}", 'expense', $b->paid_paise, $b->paid_on, $b->category_id ?? $bills, $b->name, 'bill', $b->id, $b->created_at,
            )));
        }
        if (in_array(13, $modules, true)) {
            $emi = $this->expense->emi();
            // EMIs paid before the loan was added have no payment date, so they belong to no month.
            $entries = $entries->concat(collect($this->loans->onCalendar($user, '2000-01-01', '2099-12-31'))->filter(fn (array $i) => $i['doneOn'])->map(fn (array $i) => $this->entry(
                "emi:{$i['refId']}:{$i['date']}", 'expense', $i['amountPaise'], $i['doneOn'], $emi, $i['title'], 'emi', $i['refId'], CarbonImmutable::parse($i['doneOn'], 'UTC'),
            )));
        }
        if (in_array(14, $modules, true)) {
            $this->subscriptions->settle($user);
            $entries = $entries->concat($user->renewals()->get()->map(fn ($r) => $this->entry(
                "renewal:{$r->id}", 'expense', $r->amount_paise, $r->date, $r->category_id ?? $bills, $r->name, 'subscription', $r->subscription_id, $r->created_at,
            )));
        }
        if (in_array(32, $modules, true)) {
            $entries = $entries->concat($user->premiumPayments()->get()->map(fn ($p) => $this->entry(
                "premium:{$p->id}", 'expense', $p->amount_paise, $p->paid_on, $p->category_id ?? $bills, $p->name, 'insurance', $p->policy_id, $p->created_at,
            )));
        }

        return $entries->values();
    }

    public function month(User $user, mixed $month): string
    {
        $now = CarbonImmutable::now($user->timezone)->format('Y-m');
        $month = $month ?: $now;
        if (! is_string($month) || ! preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $month) || $month > $now) {
            throw Api::invalid('Choose this month or an earlier one.', 'month');
        }

        return $month;
    }

    public function summary(User $user, string $month): array
    {
        $all = $this->entries($user);
        $inMonth = fn (string $key) => $all->filter(fn (array $e) => str_starts_with($e['date'], $key));
        $total = fn (Collection $entries, string $kind) => (int) $entries->where('kind', $kind)->sum('amountPaise');
        $entries = $inMonth($month);
        $budgets = $user->budgets()->pluck('amount_paise', 'category_id');
        $first = CarbonImmutable::parse("{$month}-01");

        return [
            'month' => $month,
            'incomePaise' => $total($entries, 'income'),
            'spentPaise' => $total($entries, 'expense'),
            'categories' => $entries->where('kind', 'expense')->pluck('categoryId')->concat($budgets->keys())->unique()
                ->map(fn (string $id) => [
                    'id' => $id, 'name' => $this->nameOf($id), 'spentPaise' => $total($entries->where('categoryId', $id), 'expense'),
                    'budgetPaise' => isset($budgets[$id]) ? (int) $budgets[$id] : null,
                ])
                ->sort(fn (array $a, array $b) => [$b['spentPaise'], mb_strtolower($a['name'])] <=> [$a['spentPaise'], mb_strtolower($b['name'])])
                ->values()->all(),
            'months' => collect(range(self::MONTHS - 1, 0))->map(function (int $back) use ($first, $inMonth, $total) {
                $key = $first->subMonths($back)->format('Y-m');

                return ['month' => $key, 'incomePaise' => $total($inMonth($key), 'income'), 'spentPaise' => $total($inMonth($key), 'expense')];
            })->all(),
        ];
    }

    public function input(User $user, array $body, ?MoneyEntry $current): array
    {
        $kind = $body['kind'] ?? null;
        if (! in_array($kind, ['income', 'expense'], true)) {
            throw Api::invalid('Choose a valid type.', 'kind');
        }
        $amount = Api::paise($body['amountPaise'] ?? null);
        $category = $body['categoryId'] ?? null;
        if ($kind === 'income') {
            if (! is_string($category) || ! isset(self::INCOME[$category])) {
                throw Api::invalid('Choose a category.', 'categoryId');
            }
        } else {
            $category = $this->expense->need($category, $current?->category_id);
        }
        $date = Api::date($body['date'] ?? null, 'date');
        if ($date > CarbonImmutable::now($user->timezone)->format('Y-m-d')) {
            throw Api::invalid('The date cannot be in the future.', 'date');
        }

        return [
            'kind' => $kind, 'amount_paise' => $amount, 'category_id' => $category, 'date' => $date,
            'note' => mb_substr(trim((string) ($body['note'] ?? '')), 0, 120),
        ];
    }
}
