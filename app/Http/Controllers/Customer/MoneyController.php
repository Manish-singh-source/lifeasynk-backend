<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\MoneyEntry;
use App\Services\MoneyCategoryService;
use App\Services\MoneyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MoneyController extends CustomerController
{
    public function __construct(private MoneyService $money) {}

    public function index(Request $request): array
    {
        $user = $this->user($request);
        $kind = Api::choice($request, 'kind', ['all', 'income', 'expense']);
        $month = $this->money->month($user, $request->query('month'));
        $category = $request->query('category');
        $search = Api::search($request);

        $rows = $this->money->entries($user)
            ->filter(fn (array $e) => str_starts_with($e['date'], $month) && ($kind === 'all' || $e['kind'] === $kind) && (! $category || $e['categoryId'] === $category))
            ->filter(fn (array $e) => Api::matches($search, $e['note'], $e['category']))
            ->sort(fn (array $a, array $b) => [$b['date'], $b['createdAt'], $a['id']] <=> [$a['date'], $a['createdAt'], $b['id']])
            ->values();

        return Api::page($rows, $request);
    }

    public function summary(Request $request): array
    {
        $user = $this->user($request);

        return $this->money->summary($user, $this->money->month($user, $request->query('month')));
    }

    public function categories(): array
    {
        return $this->money->categories();
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        [$id, $entry] = $this->newRecord($request, MoneyEntry::class);
        $entry ??= $user->moneyEntries()->create(['id' => $id] + $this->money->input($user, $request->all(), null));

        return $this->money->toArray($entry);
    }

    public function update(Request $request, string $id): array
    {
        $user = $this->user($request);
        $entry = $user->moneyEntries()->findOrFail($id);
        $entry->fill($this->money->input($user, $request->all(), $entry))->save();

        return $this->money->toArray($entry);
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->moneyEntries()->findOrFail($id)->delete();

        return response()->noContent();
    }

    /** The full list each time. A category left out has no budget. */
    public function budgets(Request $request, MoneyCategoryService $categories)
    {
        $user = $this->user($request);
        $list = $request->input('budgets');
        if (! is_array($list) || count($list) > 200) {
            throw Api::invalid('Send a list of budgets.', 'budgets');
        }
        $before = $user->budgets()->pluck('category_id')->all();
        $budgets = [];
        foreach ($list as $budget) {
            $sent = $budget['categoryId'] ?? null;
            $category = $categories->need($sent, in_array($sent, $before, true) ? $sent : null);
            $budgets[$category] = Api::paise($budget['amountPaise'] ?? null, $category);
        }
        DB::transaction(function () use ($user, $budgets) {
            $user->budgets()->delete();
            foreach ($budgets as $category => $amount) {
                $user->budgets()->create(['category_id' => $category, 'amount_paise' => $amount]);
            }
        });

        return response()->noContent();
    }
}
