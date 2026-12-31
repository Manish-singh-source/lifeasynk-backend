<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\ImportantDate;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Birthdays, anniversaries and other days that come back every year. */
class ImportantDateService
{
    private const REMIND_DAYS = [1, 3, 7, 15, 30];

    /** Used when the year is not known, so that 29 February can be chosen. */
    private const LEAP_YEAR = 2000;

    public function __construct(private BillService $bills) {}

    /** Its day in one year. 29 February falls on the 28th when the year has no 29th. */
    private function dayInYear(int $day, int $month, int $year): string
    {
        $first = CarbonImmutable::create($year, $month, 1);

        return $first->day(min($day, $first->daysInMonth))->format('Y-m-d');
    }

    private function nextDay(ImportantDate $d, string $today): string
    {
        $year = (int) substr($today, 0, 4);
        $thisYear = $this->dayInYear($d->day, $d->month, $year);

        return $thisYear >= $today ? $thisYear : $this->dayInYear($d->day, $d->month, $year + 1);
    }

    /** "Maa turns 60", "Papa and Maa: anniversary, 35 years". */
    private function title(ImportantDate $d, string $on): string
    {
        $years = $d->year === null ? 0 : (int) substr($on, 0, 4) - $d->year;
        if ($d->kind === 'birthday') {
            return $years > 0 ? "{$d->name} turns {$years}" : "{$d->name}'s birthday";
        }
        $name = $d->kind === 'anniversary' ? "{$d->name}: anniversary" : $d->name;

        return $years > 0 ? "{$name}, {$years} ".($years === 1 ? 'year' : 'years') : $name;
    }

    public function toArray(ImportantDate $d, string $today): array
    {
        return [
            'id' => $d->id, 'name' => $d->name, 'kind' => $d->kind, 'day' => $d->day, 'month' => $d->month, 'year' => $d->year,
            'remindDays' => $d->remind_days, 'remindOnDay' => $d->remind_on_day, 'note' => $d->note,
            'nextOn' => $this->nextDay($d, $today), 'createdAt' => Api::iso($d->created_at),
        ];
    }

    public function input(User $user, array $body): array
    {
        $today = $this->bills->today($user);
        $name = Api::text($body, 'name', 'Name', 80);
        $month = Api::whole($body['month'] ?? null, 'Month', 'month', 1, 12);
        $year = ($body['year'] ?? null) === null ? null : Api::whole($body['year'], 'Year', 'year', 1900, (int) substr($today, 0, 4));
        $day = Api::whole($body['day'] ?? null, 'Day', 'day', 1, 31);
        if ($day > CarbonImmutable::create($year ?? self::LEAP_YEAR, $month, 1)->daysInMonth) {
            throw Api::invalid('This month does not have that day.', 'day');
        }
        if ($year !== null && $this->dayInYear($day, $month, $year) > $today) {
            throw Api::invalid('Choose a year that is not in the future.', 'year');
        }
        $remind = $body['remindDays'] ?? null;
        if ($remind !== null && ! in_array($remind, self::REMIND_DAYS, true)) {
            throw Api::invalid('Choose a reminder from the list.', 'remindDays');
        }

        return [
            'name' => $name, 'kind' => Api::oneOf($body['kind'] ?? null, ['birthday', 'anniversary', 'other'], 'type', 'kind'),
            'day' => $day, 'month' => $month, 'year' => $year, 'remind_days' => $remind,
            'remind_on_day' => ($body['remindOnDay'] ?? false) === true, 'note' => mb_substr(trim((string) ($body['note'] ?? '')), 0, 300),
        ];
    }

    private function item(ImportantDate $d, string $on, string $today): array
    {
        return [
            'kind' => 'date', 'refId' => $d->id, 'date' => $on, 'at' => null, 'title' => $this->title($d, $on), 'note' => '',
            'amountPaise' => null, 'status' => $on === $today ? 'due' : 'planned', 'originalDate' => null, 'doneOn' => null, 'doneAt' => null,
        ];
    }

    /** Every year, from the first one when the year is known. */
    public function onCalendar(User $user, string $from, string $to): array
    {
        $today = $this->bills->today($user);
        $years = array_unique([(int) substr($from, 0, 4), (int) substr($to, 0, 4)]);
        $items = [];
        foreach ($user->importantDates()->get() as $d) {
            foreach ($years as $year) {
                $on = $this->dayInYear($d->day, $d->month, $year);
                if (($d->year === null || $year >= $d->year) && $on >= $from && $on <= $to) {
                    $items[] = $this->item($d, $on, $today);
                }
            }
        }

        return $items;
    }

    /** From the first reminder until the end of the day. `from` is the day of the latest reminder. */
    public function notices(User $user): array
    {
        $today = $this->bills->today($user);
        $notices = [];
        foreach ($user->importantDates()->get() as $d) {
            $on = $this->nextDay($d, $today);
            $days = [
                ...($d->remind_days === null ? [] : [CarbonImmutable::parse($on)->subDays($d->remind_days)->format('Y-m-d')]),
                ...($d->remind_on_day ? [$on] : []),
            ];
            $from = collect($days)->filter(fn (string $day) => $day <= $today)->last();
            if ($from) {
                $notices[] = ['item' => $this->item($d, $on, $today), 'from' => $from];
            }
        }

        return $notices;
    }
}
