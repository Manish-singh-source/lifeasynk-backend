<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Api;
use App\Models\AuditLog;
use App\Models\CustomerPlan;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Refund;
use App\Models\SupportRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Figures worked out from the records behind them, plus system health and the audit log. */
class ReportController extends AdminController
{
    private const PAID = ['active', 'past_due', 'cancelling'];

    public function overview(): array
    {
        $live = User::query()->where('status', '!=', 'deleted');
        $plans = CustomerPlan::query()->whereHas('user', fn ($q) => $q->where('status', '!=', 'deleted'))->get();
        $since = fn (int $days) => now()->subDays($days);
        $months = $this->months(12);
        $income = array_map(fn (array $m) => ['month' => $m[0], 'value' => $this->income($m[1], $m[2])['incomePaise']], $months);

        return [
            'signUps30' => User::withTrashed()->where('created_at', '>=', $since(30))->count(),
            'signUpsPrevious30' => User::withTrashed()->where('created_at', '>=', $since(60))->where('created_at', '<', $since(30))->count(),
            'activeUsers30' => (clone $live)->where('last_active_at', '>=', $since(30))->count(),
            'customers' => (clone $live)->count(),
            'paidUsers' => $plans->whereIn('status', self::PAID)->count(),
            'planMix' => [
                ...Plan::query()->orderBy('monthly_paise')->get()->map(fn (Plan $p) => [
                    'name' => $p->name, 'count' => $plans->where('plan_id', $p->id)->where('status', '!=', 'trialing')->count(),
                ])->all(),
                ['name' => 'On trial', 'count' => $plans->where('status', 'trialing')->count()],
            ],
            'signUpsByMonth' => array_map(fn (array $m) => ['month' => $m[0], 'value' => $this->signUps($m[1], $m[2])], $months),
            'incomeByMonth' => $income,
            'incomeThisMonthPaise' => $income[11]['value'],
            'incomeLastMonthPaise' => $income[10]['value'],
            'failedPayments30' => Payment::query()->where('status', 'failed')->where('created_at', '>=', $since(30))->count(),
            'pastDue' => $plans->where('status', 'past_due')->count(),
            'openSupport' => SupportRequest::query()->where('status', 'open')->count(),
            'deletionRequests' => (clone $live)->whereNotNull('deletion_requested_at')->count(),
            'failedJobs' => DB::table('failed_jobs')->count(),
            // Backups are not set up yet.
            'lastBackup' => null,
        ];
    }

    public function business(Request $request): array
    {
        $given = $request->query('months', '12');
        $count = $this->whole(ctype_digit((string) $given) ? (int) $given : null, 'Months', 'months', 1, 24);
        $rows = array_map(fn (array $m) => [
            'month' => $m[0],
            'signUps' => $this->signUps($m[1], $m[2]),
            'upgrades' => CustomerPlan::query()->where('upgraded_at', '>=', $m[1])->where('upgraded_at', '<', $m[2])->count(),
            'cancellations' => CustomerPlan::query()->where('cancelled_at', '>=', $m[1])->where('cancelled_at', '<', $m[2])->count(),
        ] + $this->income($m[1], $m[2]), $this->months($count));

        // Only customers who joined 60 or more days ago have had the full 60 days.
        $settled = User::withTrashed()->with('customerPlan')->where('created_at', '<=', now()->subDays(60))->get();
        $upgraded = $settled->filter(fn (User $u) => $u->customerPlan?->upgraded_at && $u->customerPlan->upgraded_at <= $u->created_at->addDays(60));

        [$lastStart, $thisStart] = [$this->months(2)[0][1], $this->months(2)[0][2]];
        $paidAtStart = CustomerPlan::query()->where('upgraded_at', '<', $lastStart)
            ->where(fn ($q) => $q->whereNull('cancelled_at')->orWhere('cancelled_at', '>=', $lastStart));
        $paid = (clone $paidAtStart)->count();

        return [
            'rows' => $rows,
            'upgradeRate60' => $settled->count() ? $upgraded->count() / $settled->count() : null,
            'cancelRateLastMonth' => $paid ? (clone $paidAtStart)->where('cancelled_at', '<', $thisStart)->count() / $paid : null,
        ];
    }

    public function health(): array
    {
        return [
            'failedJobs' => DB::table('failed_jobs')->latest('failed_at')->limit(100)->get()->map(fn ($j) => [
                'id' => (string) $j->uuid,
                'name' => class_basename(json_decode($j->payload, true)['displayName'] ?? 'Job'),
                'queue' => $j->queue,
                // Only the first line: a stack trace can hold customer details.
                'error' => mb_substr(strtok($j->exception, "\n"), 0, 200),
                'attempts' => json_decode($j->payload, true)['attempts'] ?? 1,
                'failedAt' => Api::iso($j->failed_at),
            ])->all(),
            'syncErrors' => [],
            'backups' => [],
            'lastRestoreTestAt' => null,
        ];
    }

    public function auditLogs(Request $request): array
    {
        $search = Api::search($request);
        $like = '%'.addcslashes($search, '%_\\').'%';
        $zone = config('lifesync.timezone');
        // The filter dates are calendar days, and "to" includes its whole day.
        $from = $request->query('from') ? CarbonImmutable::parse(Api::date($request->query('from'), 'from'), $zone)->utc() : null;
        $to = $request->query('to') ? CarbonImmutable::parse(Api::date($request->query('to'), 'to'), $zone)->addDay()->utc() : null;
        $query = AuditLog::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('action', 'like', $like)->orWhere('target', 'like', $like)->orWhere('reason', 'like', $like)))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<', $to))
            ->latest()->latest('id');

        return Api::page($query, $request, fn (AuditLog $a) => [
            'id' => $a->id, 'staffName' => $a->staff_name, 'action' => $a->action, 'target' => $a->target,
            'reason' => (string) $a->reason, 'at' => Api::iso($a->created_at),
        ]);
    }

    /** The last $count months, oldest first: name, start and end, on the business's own clock. */
    private function months(int $count): array
    {
        $first = CarbonImmutable::now(config('lifesync.timezone'))->startOfMonth();

        return array_map(function (int $i) use ($first) {
            $month = $first->subMonths($i);

            return [$month->format('Y-m'), $month->utc(), $month->addMonth()->utc()];
        }, range($count - 1, 0));
    }

    private function signUps(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return User::withTrashed()->where('created_at', '>=', $from)->where('created_at', '<', $to)->count();
    }

    private function income(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $received = (int) Payment::query()->where('status', 'paid')->where('created_at', '>=', $from)->where('created_at', '<', $to)->sum('amount_paise');
        $refunded = (int) Refund::query()->where('created_at', '>=', $from)->where('created_at', '<', $to)->sum('amount_paise');

        return ['receivedPaise' => $received, 'refundedPaise' => $refunded, 'incomePaise' => $received - $refunded];
    }
}
