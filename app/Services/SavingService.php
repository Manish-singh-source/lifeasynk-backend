<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Saving;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Every value is entered by the customer. LifeSync adds them up, and never predicts or advises. */
class SavingService
{
    private const KINDS = ['deposit', 'mutual_fund', 'pension', 'gold', 'shares', 'bank', 'other', 'goal'];

    private const REMIND_DAYS = 7;

    public function __construct(private BillService $bills) {}

    public function toArray(Saving $s): array
    {
        return [
            'id' => $s->id, 'name' => $s->name, 'kind' => $s->kind, 'valuePaise' => $s->value_paise, 'targetPaise' => $s->target_paise,
            'maturesOn' => $s->matures_on, 'monthlyPaise' => $s->monthly_paise, 'monthlyDay' => $s->monthly_day, 'note' => $s->note,
            'valueOn' => $s->value_on, 'createdAt' => Api::iso($s->created_at),
        ];
    }

    public function value(mixed $value): int
    {
        return $value === 0 ? 0 : Api::paise($value, 'valuePaise');
    }

    public function input(array $body): array
    {
        $kind = Api::oneOf($body['kind'] ?? null, self::KINDS, 'type', 'kind');
        $goal = $kind === 'goal';
        $monthly = ($body['monthlyPaise'] ?? null) === null ? null : Api::paise($body['monthlyPaise'], 'monthlyPaise');

        return [
            'name' => Api::text($body, 'name', 'Name', 80),
            'kind' => $kind,
            'value_paise' => $this->value($body['valuePaise'] ?? null),
            'target_paise' => $goal ? Api::paise($body['targetPaise'] ?? null, 'targetPaise') : null,
            'matures_on' => ($body['maturesOn'] ?? null) === null || $goal ? null : Api::date($body['maturesOn'], 'maturesOn'),
            'monthly_paise' => $monthly,
            'monthly_day' => $monthly === null ? null : Api::whole($body['monthlyDay'] ?? null, 'Day', 'monthlyDay', 1, 31),
            'note' => mb_substr(trim((string) ($body['note'] ?? '')), 0, 300),
        ];
    }

    private function item(Saving $s, string $today): array
    {
        return [
            'kind' => 'saving', 'refId' => $s->id, 'date' => $s->matures_on, 'at' => null, 'title' => "{$s->name} matures", 'note' => '',
            'amountPaise' => null, 'status' => $s->matures_on === $today ? 'due' : 'planned', 'originalDate' => null, 'doneOn' => null, 'doneAt' => null,
        ];
    }

    public function onCalendar(User $user, string $from, string $to): array
    {
        $today = $this->bills->today($user);

        return $user->savings()->whereBetween('matures_on', [$from, $to])->get()->map(fn (Saving $s) => $this->item($s, $today))->all();
    }

    /** From 7 days before until the end of the day. */
    public function notices(User $user): array
    {
        $today = $this->bills->today($user);

        return $user->savings()->where('matures_on', '>=', $today)->get()
            ->map(fn (Saving $s) => [
                'item' => $this->item($s, $today),
                'from' => $s->matures_on === $today ? $today : CarbonImmutable::parse($s->matures_on)->subDays(self::REMIND_DAYS)->format('Y-m-d'),
            ])
            ->filter(fn (array $n) => $n['from'] <= $today)->values()->all();
    }
}
