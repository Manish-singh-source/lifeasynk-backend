<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Loan;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * The schedule is worked out from the terms each time. Only the terms, the payments and the
 * customer's corrections are kept, so the balance can never disagree with the schedule.
 */
class LoanService
{
    private const MAX_EMIS = 600;

    public function __construct(private BillService $bills) {}

    private function badEmi(): \Exception
    {
        return Api::invalid('This EMI is too low to repay the loan in time. Check the amount, the rate and the number of EMIs.', 'emiPaise');
    }

    /** Due date of EMI number $no, counted from the first so that day 31 comes back after a shorter month. */
    private function emiDate(string $firstDueOn, int $no): string
    {
        return CarbonImmutable::parse($firstDueOn)->addMonthsNoOverflow($no - 1)->format('Y-m-d');
    }

    private function rowsFor(Loan $l, int $firstEmi): array
    {
        $rows = [];
        $balance = $l->amount_paise;
        $rate = $l->rate_percent;
        $emi = $firstEmi;
        $corrected = false;
        for ($no = 1; ; $no++) {
            foreach ($l->corrections as $c) {
                if ($c['afterNo'] !== $no - 1) {
                    continue;
                }
                [$balance, $rate, $emi, $corrected] = [$c['balancePaise'], $c['ratePercent'], $c['emiPaise'], true];
            }
            if ($balance <= 0) {
                return $rows;
            }
            if ($no > self::MAX_EMIS) {
                throw $this->badEmi();
            }
            $interest = (int) round($balance * $rate / 1200);
            if ($emi <= $interest) {
                throw $this->badEmi();
            }
            $owed = $balance + $interest;
            // The last EMI clears what rounding has left over.
            $last = $owed <= $emi * 1.01 || (! $corrected && $no === $l->months);
            if ($last && $owed > $emi * 2) {
                throw $this->badEmi();
            }
            $amount = $last ? $owed : $emi;
            $balance = $owed - $amount;
            $rows[] = [
                'no' => $no, 'dueOn' => $this->emiDate($l->first_due_on, $no), 'amountPaise' => $amount,
                'principalPaise' => $amount - $interest, 'interestPaise' => $interest, 'balancePaise' => $balance,
            ];
        }
    }

    /**
     * Uses the customer's own EMI, or the calculated one in whole rupees.
     *
     * @return array{0: int, 1: array<int, array<string, mixed>>}
     */
    public function schedule(Loan $l): array
    {
        if ($l->emi_paise !== null) {
            return [$l->emi_paise, $this->rowsFor($l, $l->emi_paise)];
        }
        $rate = $l->rate_percent / 1200;
        $exact = $rate == 0 ? $l->amount_paise / $l->months : $l->amount_paise * $rate / (1 - (1 + $rate) ** -$l->months);
        $emi = (int) round($exact / 100) * 100;
        try {
            return [$emi, $this->rowsFor($l, $emi)];
        } catch (\Exception) {
            // Over many years at a high rate, rounding down leaves too much for the last EMI.
            $higher = (int) ceil($exact / 100) * 100;

            return [$higher, $this->rowsFor($l, $higher)];
        }
    }

    public function toArray(Loan $l, string $today, ?array $made = null): array
    {
        [$emi, $rows] = $made ?? $this->schedule($l);
        $paid = count($l->payments);
        $next = $rows[$paid] ?? null;
        $correction = $l->corrections ? $l->corrections[array_key_last($l->corrections)] : null;
        $balance = ($correction['afterNo'] ?? null) === $paid ? $correction['balancePaise'] : ($paid ? $rows[$paid - 1]['balancePaise'] : $l->amount_paise);

        return [
            'id' => $l->id, 'name' => $l->name, 'amountPaise' => $l->amount_paise, 'ratePercent' => $l->rate_percent,
            'months' => $l->months, 'firstDueOn' => $l->first_due_on, 'emiPaise' => $l->emi_paise, 'autoPay' => $l->auto_pay,
            'note' => $l->note, 'createdAt' => Api::iso($l->created_at),
            'current' => ['emiPaise' => $correction['emiPaise'] ?? $emi, 'ratePercent' => $correction['ratePercent'] ?? $l->rate_percent],
            'corrected' => (bool) $l->corrections,
            'status' => $next ? $this->bills->dueStatus($next['dueOn'], $today) : 'closed',
            'emisTotal' => count($rows), 'emisPaid' => $paid,
            'overdueCount' => count(array_filter(array_slice($rows, $paid), fn (array $r) => $r['dueOn'] < $today)),
            'balancePaise' => $balance,
            'lastDueOn' => $rows ? $rows[array_key_last($rows)]['dueOn'] : null,
            'next' => $next ? ['no' => $next['no'], 'dueOn' => $next['dueOn'], 'amountPaise' => $next['amountPaise']] : null,
        ];
    }

    public function scheduleView(Loan $l, string $today): array
    {
        $made = $this->schedule($l);

        return [
            'loan' => $this->toArray($l, $today, $made),
            'interestPaise' => array_sum(array_column($made[1], 'interestPaise')),
            'emis' => array_map(fn (array $r) => $r + [
                'paid' => $r['no'] <= count($l->payments), 'paidOn' => $l->payments[$r['no'] - 1]['paidOn'] ?? null,
            ], $made[1]),
        ];
    }

    private function rate(mixed $value): float
    {
        if (! (is_int($value) || is_float($value)) || $value < 0 || $value > 60 || abs($value * 100 - round($value * 100)) > 1e-6) {
            throw Api::invalid('Enter a yearly rate from 0 to 60, with 2 decimals at most.', 'ratePercent');
        }

        return (float) $value;
    }

    private function whole(mixed $value, string $label, string $field, int $min, int $max): int
    {
        if (! is_int($value) || $value < $min || $value > $max) {
            throw Api::invalid("{$label} must be a whole number from {$min} to {$max}.", $field);
        }

        return $value;
    }

    public function input(array $body): array
    {
        $name = is_string($body['name'] ?? null) ? trim($body['name']) : '';
        if ($name === '' || mb_strlen($name) > 80) {
            throw Api::invalid($name === '' ? 'Name is required.' : 'Name can have 80 characters at most.', 'name');
        }

        return [
            'name' => $name,
            'amount_paise' => Api::paise($body['amountPaise'] ?? null, 'amountPaise', 1000),
            'rate_percent' => $this->rate($body['ratePercent'] ?? null),
            'months' => $this->whole($body['months'] ?? null, 'Number of EMIs', 'months', 1, 480),
            'first_due_on' => Api::date($body['firstDueOn'] ?? null, 'firstDueOn'),
            'emi_paise' => ($body['emiPaise'] ?? null) === null ? null : Api::paise($body['emiPaise'], 'emiPaise'),
            'auto_pay' => ($body['autoPay'] ?? false) === true,
            'note' => mb_substr((string) ($body['note'] ?? ''), 0, 120),
        ];
    }

    public function openCount(User $user): int
    {
        $today = $this->bills->today($user);

        return $user->loans()->get()->filter(fn (Loan $l) => $this->toArray($l, $today)['next'])->count();
    }

    public function create(Loan $loan, mixed $emisPaid): Loan
    {
        $loan->payments = [];
        $loan->corrections = [];
        $total = count($this->schedule($loan)[1]);
        // The customer gives only the number, so these have no payment date.
        $loan->payments = array_fill(0, $this->whole($emisPaid ?? 0, 'EMIs already paid', 'emisPaid', 0, $total), ['paidOn' => null]);
        $loan->save();

        return $loan;
    }

    public function update(Loan $loan, array $input): void
    {
        $terms = fn (Loan $l) => [$l->amount_paise, $l->rate_percent, $l->months, $l->first_due_on, $l->emi_paise];
        $before = $terms($loan);
        $loan->fill($input);
        // New terms make a new schedule, so corrections to the old one no longer fit.
        if ($terms($loan) !== $before) {
            $loan->corrections = [];
        }
        $paid = count($loan->payments);
        if (count($this->schedule($loan)[1]) < $paid) {
            throw Api::invalid("{$paid} EMIs are already marked as paid. Enter more EMIs than that, or undo some.", 'months');
        }
        $loan->save();
    }

    /** Records an EMI paid through the bank. EMIs are paid in order. */
    public function pay(Loan $loan, mixed $no, mixed $paidOn, string $today): array
    {
        $no = $this->whole($no, 'EMI number', 'no', 1, self::MAX_EMIS);
        $payments = $loan->payments;
        // The same EMI sent twice, such as from two devices, counts once.
        if ($no > count($payments)) {
            if ($no > count($this->schedule($loan)[1])) {
                throw Api::invalid('This loan has no such EMI.', 'no');
            }
            if ($no > count($payments) + 1) {
                throw Api::conflict('order', 'Mark the earlier EMIs as paid first.');
            }
            $on = Api::date($paidOn, 'paidOn');
            if ($on > $today) {
                throw Api::invalid('The payment date cannot be in the future.', 'paidOn');
            }
            $payments[] = ['paidOn' => $on];
            $loan->payments = $payments;
            $loan->save();
        }

        return $this->scheduleView($loan, $today);
    }

    /** Takes back the last EMI marked as paid, with any correction made after it. */
    public function unpay(Loan $loan, mixed $no, string $today): array
    {
        $no = $this->whole($no, 'EMI number', 'no', 1, self::MAX_EMIS);
        $payments = $loan->payments;
        if ($no <= count($payments)) {
            if ($no < count($payments)) {
                throw Api::conflict('order', 'Undo the latest EMI first.');
            }
            array_pop($payments);
            $loan->payments = $payments;
            $loan->corrections = array_values(array_filter($loan->corrections, fn (array $c) => $c['afterNo'] < $no));
            $loan->save();
        }

        return $this->scheduleView($loan, $today);
    }

    /** Takes the bank's own figures from here on. */
    public function correct(Loan $loan, array $body, string $today): array
    {
        $after = count($loan->payments);
        if (! $this->toArray($loan, $today)['next']) {
            throw Api::conflict('closed', 'This loan is already closed.');
        }
        $balance = ($body['balancePaise'] ?? null) === 0 ? 0 : Api::paise($body['balancePaise'] ?? null, 'balancePaise');
        $correction = [
            'afterNo' => $after, 'balancePaise' => $balance, 'ratePercent' => $this->rate($body['ratePercent'] ?? null),
            'emiPaise' => Api::paise($body['emiPaise'] ?? null, 'emiPaise'),
        ];
        $loan->corrections = [...array_values(array_filter($loan->corrections, fn (array $c) => $c['afterNo'] < $after)), $correction];
        $this->schedule($loan);
        $loan->save();

        return $this->scheduleView($loan, $today);
    }

    public function onCalendar(User $user, string $from, string $to): array
    {
        $today = $this->bills->today($user);

        return $user->loans()->get()->flatMap(fn (Loan $l) => collect($this->schedule($l)[1])
            ->filter(fn (array $r) => $r['dueOn'] >= $from && $r['dueOn'] <= $to)
            ->map(fn (array $r) => [
                'kind' => 'emi', 'refId' => $l->id, 'date' => $r['dueOn'], 'at' => null, 'title' => $l->name, 'note' => '',
                'amountPaise' => $r['amountPaise'], 'status' => $this->bills->calendarStatus($r['no'] <= count($l->payments), $r['dueOn'], $today),
                'originalDate' => null, 'doneOn' => $l->payments[$r['no'] - 1]['paidOn'] ?? null, 'doneAt' => null,
            ]))->values()->all();
    }
}
