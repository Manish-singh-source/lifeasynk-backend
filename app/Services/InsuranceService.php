<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Policy;
use App\Models\PremiumPayment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** A paid premium is saved as a payment, which Money counts as an expense, and the due date moves on. */
class InsuranceService
{
    private const KINDS = ['health', 'life', 'vehicle', 'home', 'travel', 'other'];

    private const STEP = ['once' => 0, 'monthly' => 1, 'quarterly' => 3, 'half_yearly' => 6, 'yearly' => 12];

    /** 30, 7 and 1 days before, and the day after. */
    private const REMIND_DAYS = [30, 7, 1, -1];

    /** A policy that ended stays under Missed this long. */
    private const ENDED_DAYS = 30;

    public function __construct(private BillService $bills, private MoneyCategoryService $categories) {}

    public function toArray(Policy $p): array
    {
        return [
            'id' => $p->id, 'name' => $p->name, 'kind' => $p->kind, 'insurer' => $p->insurer, 'policyNumber' => $p->policy_number,
            'coverPaise' => $p->cover_paise, 'premiumPaise' => $p->premium_paise, 'repeat' => $p->repeat, 'dueOn' => $p->due_on,
            'endsOn' => $p->ends_on, 'helpline' => $p->helpline, 'note' => $p->note, 'categoryId' => $p->category_id,
            // Documents are not part of the API yet.
            'documentId' => null, 'document' => null, 'createdAt' => Api::iso($p->created_at),
        ];
    }

    public function paymentArray(PremiumPayment $p): array
    {
        return ['id' => $p->id, 'policyId' => $p->policy_id, 'name' => $p->name, 'amountPaise' => $p->amount_paise, 'dueOn' => $p->due_on, 'paidOn' => $p->paid_on];
    }

    public function input(array $body, ?string $category = null): array
    {
        $amount = fn (mixed $value, string $field) => $value === null ? null : Api::paise($value, $field);
        $day = fn (mixed $value, string $field) => $value === null ? null : Api::date($value, $field);
        $helpline = is_string($body['helpline'] ?? null) ? trim($body['helpline']) : '';

        $input = [
            'name' => Api::text($body, 'name', 'Name', 80),
            'kind' => Api::oneOf($body['kind'] ?? null, self::KINDS, 'type', 'kind'),
            'insurer' => Api::optional($body, 'insurer', 'The company', 80),
            'policy_number' => Api::optional($body, 'policyNumber', 'The policy number', 40),
            'cover_paise' => $amount($body['coverPaise'] ?? null, 'coverPaise'),
            'premium_paise' => Api::paise($body['premiumPaise'] ?? null, 'premiumPaise'),
            'repeat' => Api::oneOf($body['repeat'] ?? null, array_keys(self::STEP), 'repeat', 'repeat'),
            'due_on' => $day($body['dueOn'] ?? null, 'dueOn'),
            'ends_on' => $day($body['endsOn'] ?? null, 'endsOn'),
            'helpline' => $helpline,
            'note' => Api::optional($body, 'note', 'The note', 1000),
            'category_id' => $this->categories->optional($body['categoryId'] ?? null, $category),
        ];
        if ($helpline !== '' && ! preg_match('/^\+?\d[\d\s-]{1,18}\d$/', $helpline)) {
            throw Api::invalid('Enter a phone number with digits only.', 'helpline');
        }
        if ($input['due_on'] && $input['ends_on'] && $input['due_on'] > $input['ends_on']) {
            throw Api::invalid('The cover ends before this premium.', 'endsOn');
        }
        if (! empty($body['documentId'])) {
            throw Api::invalid('Choose one of your documents.', 'documentId');
        }

        return $input;
    }

    public function dueDay(?string $date): int
    {
        return $date ? (int) substr($date, 8) : 0;
    }

    /** The premium after this one, or null when it was the last. */
    private function following(Policy $p, string $dueOn): ?string
    {
        if ($p->repeat === 'once') {
            return null;
        }
        $month = CarbonImmutable::parse($dueOn)->startOfMonth()->addMonths(self::STEP[$p->repeat]);
        $next = $month->day(min($p->due_day, $month->daysInMonth))->format('Y-m-d');

        return $p->ends_on && $next > $p->ends_on ? null : $next;
    }

    /** By what comes next: the premium, or the end of the cover. */
    public function watchedDay(Policy $p): ?string
    {
        return $p->due_on ?? $p->ends_on;
    }

    public function pay(User $user, Policy $policy, string $id, mixed $amountPaise, mixed $paidOn): array
    {
        return DB::transaction(function () use ($user, $policy, $id, $amountPaise, $paidOn) {
            $policy = $user->policies()->lockForUpdate()->findOrFail($policy->id);
            // The same payment sent twice counts once.
            if (! PremiumPayment::query()->withTrashed()->whereKey($id)->exists()) {
                if (! $policy->due_on) {
                    throw Api::conflict('nothing_due', 'No premium is due on this policy.');
                }
                $amount = Api::paise($amountPaise);
                $on = Api::date($paidOn, 'paidOn');
                if ($on > $this->bills->today($user)) {
                    throw Api::invalid('The date cannot be in the future.', 'paidOn');
                }
                $next = $this->following($policy, $policy->due_on);
                $user->premiumPayments()->create([
                    'id' => $id, 'policy_id' => $policy->id, 'name' => $policy->name, 'amount_paise' => $amount,
                    'category_id' => $policy->category_id, 'due_on' => $policy->due_on, 'paid_on' => $on, 'next_on' => $next,
                ]);
                $policy->due_on = $next;
                $policy->save();
            }

            return $this->toArray($policy);
        });
    }

    /** For one marked by mistake. The premium is due again, unless the policy has moved on since. */
    public function unpay(User $user, PremiumPayment $payment): void
    {
        DB::transaction(function () use ($user, $payment) {
            $payment->delete();
            $policy = $user->policies()->lockForUpdate()->find($payment->policy_id);
            $later = $user->premiumPayments()->where('policy_id', $payment->policy_id)->where('due_on', '>', $payment->due_on)->exists();
            if ($policy && ! $later && $policy->due_on === $payment->next_on) {
                $policy->due_on = $payment->due_on;
                $policy->save();
            }
        });
    }

    private function item(string $refId, string $date, string $title, string $note, ?int $amount, string $status, ?string $doneOn): array
    {
        return [
            'kind' => 'insurance', 'refId' => $refId, 'date' => $date, 'at' => null, 'title' => $title, 'note' => $note,
            'amountPaise' => $amount, 'status' => $status, 'originalDate' => null, 'doneOn' => $doneOn, 'doneAt' => null,
        ];
    }

    /** With an amount it is a premium. Without one, the cover ends. */
    private function coming(Policy $p, string $date, string $today): array
    {
        return $this->item($p->id, $date, $p->name, $p->due_on ? '' : 'the cover ends', $p->due_on ? $p->premium_paise : null,
            $this->bills->calendarStatus(false, $date, $today), null);
    }

    private function paid(PremiumPayment $p): array
    {
        return $this->item($p->policy_id, $p->due_on, $p->name, '', $p->amount_paise, 'done', $p->paid_on);
    }

    public function onCalendar(User $user, string $from, string $to): array
    {
        $today = $this->bills->today($user);
        $items = $user->premiumPayments()->get()->map(fn (PremiumPayment $p) => $this->paid($p))->all();
        foreach ($user->policies()->get() as $p) {
            if (! $p->due_on) {
                if ($p->ends_on) {
                    $items[] = $this->coming($p, $p->ends_on, $today);
                }

                continue;
            }
            for ($date = $p->due_on; $date && $date <= $to; $date = $this->following($p, $date)) {
                // Only the next premium can be overdue.
                if ($date === $p->due_on || $date >= $today) {
                    $items[] = $this->coming($p, $date, $today);
                }
            }
        }

        return array_values(array_filter($items, fn (array $i) => $i['date'] >= $from && $i['date'] <= $to));
    }

    /** A premium stays until it is paid. */
    public function notices(User $user): array
    {
        $today = $this->bills->today($user);
        $oldest = CarbonImmutable::parse($today)->subDays(self::ENDED_DAYS)->format('Y-m-d');
        $notices = [];
        foreach ($user->policies()->get() as $p) {
            $date = $this->watchedDay($p);
            if (! $date || (! $p->due_on && $date < $oldest)) {
                continue;
            }
            $from = collect(self::REMIND_DAYS)->map(fn (int $days) => CarbonImmutable::parse($date)->subDays($days)->format('Y-m-d'))
                ->filter(fn (string $day) => $day <= $today)->last();
            if ($from) {
                $notices[] = ['item' => $this->coming($p, $date, $today), 'from' => $from];
            }
        }

        return [...$notices, ...$user->premiumPayments()->get()->map(fn (PremiumPayment $p) => ['item' => $this->paid($p), 'from' => $p->paid_on])->all()];
    }
}
