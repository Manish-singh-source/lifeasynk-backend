<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Medicine;
use App\Models\MedicineLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Dose times follow the customer's own clock. A dose is due for 60 minutes, then missed. */
class MedicineService
{
    public const ANSWER_MINUTES = 60;

    private const REFILL_DAYS = 5;

    private const HISTORY_DAYS = 14;

    private const LOOK_AHEAD_DAYS = 800;

    public const UNITS = ['tablet', 'capsule', 'ml', 'drop', 'puff', 'injection'];

    private function fallsOn(Medicine $m, CarbonImmutable $day): bool
    {
        return match ($m->repeat) {
            'weekly' => in_array($day->dayOfWeek, $m->weekdays, true),
            // The 31st becomes the last day in a shorter month, so no month is skipped.
            'monthly' => $day->day === min($m->month_day, $day->daysInMonth),
            default => true,
        };
    }

    /**
     * Planned doses from $from up to, but not including, $to. Oldest first. $from carries the customer's time zone.
     *
     * @return \Generator<int, CarbonImmutable>
     */
    private function planned(Medicine $m, CarbonImmutable $from, CarbonImmutable $to): \Generator
    {
        for ($day = $from->startOfDay(); $day < $to; $day = $day->addDay()) {
            if (! $this->fallsOn($m, $day)) {
                continue;
            }
            foreach ($m->times as $time) {
                [$hours, $minutes] = explode(':', $time);
                $due = $day->setTime((int) $hours, (int) $minutes);
                if ($due >= $from && $due < $to) {
                    yield $due;
                }
            }
        }
    }

    /** The answers that count, by dose time: the last one for each dose. */
    private function answers(Medicine $m, Collection $logs): array
    {
        $last = [];
        foreach ($logs->where('medicine_id', $m->id) as $log) {
            $last[Api::iso($log->due_at)] = $log;
        }

        return array_filter($last, fn (MedicineLog $log) => $log->status !== 'undone');
    }

    public function logsOf(User $user): Collection
    {
        return $user->medicineLogs()->orderBy('id')->get();
    }

    public function dosesOf(Medicine $m, Collection $logs, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $now = CarbonImmutable::now($from->timezone);
        $answers = $this->answers($m, $logs);
        $start = $from->max($m->scheduled_from->setTimezone($from->timezone));

        $dues = [];
        foreach ($this->planned($m, $start, $to) as $due) {
            $dues[Api::iso($due)] = $due;
        }
        // An answered dose stays in view even when the schedule has changed since.
        foreach (array_keys($answers) as $dueAt) {
            $due = CarbonImmutable::parse($dueAt);
            if ($due >= $from && $due < $to) {
                $dues[$dueAt] = $due;
            }
        }
        ksort($dues);

        $doses = [];
        foreach ($dues as $dueAt => $due) {
            $answer = $answers[$dueAt] ?? null;
            $late = $now->getTimestamp() - $due->getTimestamp();
            $doses[] = [
                'medicineId' => $m->id, 'name' => $m->name, 'amount' => $m->amount, 'unit' => $m->unit, 'note' => $m->note,
                'dueAt' => $dueAt,
                'status' => $answer?->status ?? ($late < 0 ? 'upcoming' : ($late < self::ANSWER_MINUTES * 60 ? 'due' : 'missed')),
                'answeredAt' => Api::iso($answer?->answered_at),
            ];
        }

        return $doses;
    }

    /** Counts the stock down over the coming doses, and any due now that has no answer yet. */
    private function refill(Medicine $m, Collection $logs, string $zone): ?array
    {
        if ($m->stock === null) {
            return null;
        }
        $now = CarbonImmutable::now($zone);
        $answers = $this->answers($m, $logs);
        $left = $m->stock;
        $by = null;
        $from = $now->subMinutes(self::ANSWER_MINUTES)->addSecond()->max($m->scheduled_from->setTimezone($zone));
        foreach ($this->planned($m, $from, $now->addDays(self::LOOK_AHEAD_DAYS)) as $due) {
            if (isset($answers[Api::iso($due)])) {
                continue;
            }
            if ($left < $m->amount) {
                return ['low' => $by === null || $by <= $now->addDays(self::REFILL_DAYS), 'by' => Api::iso($by)];
            }
            $left -= $m->amount;
            $by = $due;
        }

        return ['low' => false, 'by' => null];
    }

    public function toArray(Medicine $m, Collection $logs, string $zone): array
    {
        return [
            'id' => $m->id, 'name' => $m->name, 'amount' => $m->amount, 'unit' => $m->unit, 'note' => $m->note,
            'repeat' => $m->repeat, 'weekdays' => $m->weekdays, 'monthDay' => $m->month_day, 'times' => $m->times,
            'stock' => $m->stock, 'createdAt' => Api::iso($m->created_at), 'refill' => $this->refill($m, $logs, $zone),
        ];
    }

    /** Checks what the browser sent and returns the columns to save. */
    public function input(array $body): array
    {
        $name = $this->text($body, 'name', 'Name', 80);
        $amount = Api::halves($body['amount'] ?? null, 'Amount', 'amount', 0.5, 100);
        if (! in_array($body['unit'] ?? null, self::UNITS, true)) {
            throw Api::invalid('Choose a valid unit.', 'unit');
        }
        $repeat = $body['repeat'] ?? null;
        if (! in_array($repeat, ['daily', 'weekly', 'monthly'], true)) {
            throw Api::invalid('Choose a valid schedule.', 'repeat');
        }
        $days = is_array($body['weekdays'] ?? null) ? $body['weekdays'] : [];
        $weekdays = $repeat === 'weekly' ? array_values(array_filter(range(0, 6), fn (int $d) => in_array($d, $days, true))) : [];
        if ($repeat === 'weekly' && ! $weekdays) {
            throw Api::invalid('Choose at least one day.', 'weekdays');
        }
        $monthDay = $body['monthDay'] ?? null;
        if ($repeat === 'monthly' && (! is_int($monthDay) || $monthDay < 1 || $monthDay > 31)) {
            throw Api::invalid('Day of the month must be a whole number from 1 to 31.', 'monthDay');
        }
        $times = is_array($body['times'] ?? null) ? $body['times'] : [];
        if (! $times || count($times) > 6 || array_filter($times, fn ($t) => ! is_string($t) || ! preg_match(Api::TIME, $t))) {
            throw Api::invalid('Enter 1 to 6 times.', 'times');
        }
        $times = array_values(array_unique($times));
        sort($times);
        $stock = ($body['stock'] ?? null) === null ? null : Api::halves($body['stock'], 'Stock', 'stock', 0, 10_000);

        return [
            'name' => $name, 'amount' => $amount, 'unit' => $body['unit'], 'note' => mb_substr((string) ($body['note'] ?? ''), 0, 120),
            'repeat' => $repeat, 'weekdays' => $weekdays, 'month_day' => $repeat === 'monthly' ? $monthDay : null,
            'times' => $times, 'stock' => $stock,
        ];
    }

    private function text(array $body, string $field, string $label, int $max): string
    {
        $value = is_string($body[$field] ?? null) ? trim($body[$field]) : '';
        if ($value === '' || mb_strlen($value) > $max) {
            throw Api::invalid($value === '' ? "{$label} is required." : "{$label} can have {$max} characters at most.", $field);
        }

        return $value;
    }

    /** A dose due within the last hour still counts. Older ones never show as missed. */
    public function scheduleStart(): CarbonImmutable
    {
        return CarbonImmutable::now()->subMinutes(self::ANSWER_MINUTES)->startOfSecond();
    }

    /** Today's doses, and any from late last night that can still be answered in time. */
    public function today(User $user): array
    {
        $now = CarbonImmutable::now($user->timezone);
        $from = $now->startOfDay()->min($now->subMinutes(self::ANSWER_MINUTES));
        $logs = $this->logsOf($user);

        return $user->medicines()->get()
            ->flatMap(fn (Medicine $m) => $this->dosesOf($m, $logs, $from, $now->startOfDay()->addDay()))
            ->sortBy([['dueAt', 'asc'], ['name', 'asc']])->values()->all();
    }

    /** The last 14 days and today so far, newest first. */
    public function history(User $user, Medicine $medicine): array
    {
        $now = CarbonImmutable::now($user->timezone);

        return array_reverse($this->dosesOf($medicine, $this->logsOf($user), $now->startOfDay()->subDays(self::HISTORY_DAYS), $now));
    }

    /** Marks a dose taken or skipped, or undoes that. Stock follows. */
    public function log(User $user, Medicine $medicine, mixed $dueAt, mixed $status): array
    {
        if (! in_array($status, ['taken', 'skipped', 'undone'], true)) {
            throw Api::invalid('Choose a valid answer.', 'status');
        }
        $now = CarbonImmutable::now($user->timezone);
        $logs = $this->logsOf($user);
        $dose = collect($this->dosesOf($medicine, $logs, $now->startOfDay()->subDays(self::HISTORY_DAYS), $now->startOfDay()->addDay()))
            ->firstWhere('dueAt', $dueAt);
        if (! $dose) {
            throw Api::invalid('This dose is not on the schedule.', 'dueAt');
        }
        $before = $this->answers($medicine, $logs)[$dueAt] ?? null;
        // The same answer twice, such as from two devices, counts once.
        if (($before?->status ?? 'undone') === $status) {
            return $dose;
        }

        if ($medicine->stock !== null && $before) {
            $medicine->stock += $before->used;
        }
        $used = $status === 'taken' && $medicine->stock !== null ? min($medicine->amount, $medicine->stock) : 0;
        if ($medicine->stock !== null) {
            $medicine->stock -= $used;
        }
        $medicine->save();

        $due = CarbonImmutable::parse($dueAt);
        $user->medicineLogs()->create([
            'medicine_id' => $medicine->id, 'due_at' => $due->utc(), 'status' => $status, 'answered_at' => now(), 'used' => $used,
        ]);

        return $this->dosesOf($medicine, $this->logsOf($user), $due->setTimezone($user->timezone), $due->setTimezone($user->timezone)->addSecond())[0];
    }
}
