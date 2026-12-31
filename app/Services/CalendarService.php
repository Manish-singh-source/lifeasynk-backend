<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Medicine;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Read only views over every module in the customer's plan: the calendar and the notifications. */
class CalendarService
{
    private const PAST_DAYS = 7;

    /** Bills and EMIs show up this many days early. */
    private const MONEY_DAYS = 3;

    private const DOSE_STATUS = ['upcoming' => 'planned', 'due' => 'due', 'missed' => 'late', 'taken' => 'done', 'skipped' => 'skipped'];

    public function __construct(
        private PlanService $plans,
        private MedicineService $medicines,
        private BillService $bills,
        private LoanService $loans,
        private MeetingService $meetings,
        private ReminderService $reminders,
        private TaskService $tasks,
    ) {}

    private function doses(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $logs = $this->medicines->logsOf($user);

        return $user->medicines()->get()
            ->flatMap(fn (Medicine $m) => $this->medicines->dosesOf($m, $logs, $from, $to))
            ->map(fn (array $d) => [
                'kind' => 'medicine', 'refId' => $d['medicineId'], 'date' => Api::day($d['dueAt'], $user->timezone), 'at' => $d['dueAt'],
                'title' => $d['name'], 'note' => $d['note'], 'amountPaise' => null, 'status' => self::DOSE_STATUS[$d['status']],
                'originalDate' => null, 'doneOn' => $d['answeredAt'] ? Api::day($d['answeredAt'], $user->timezone) : null, 'doneAt' => $d['answeredAt'],
            ])->all();
    }

    public function range(User $user, string $from, string $to, int $days): array
    {
        $modules = $this->plans->modulesOf($this->plans->of($user)->plan);
        $has = fn (int $no) => in_array($no, $modules, true);
        $start = CarbonImmutable::parse($from, $user->timezone);

        $items = [
            ...($has(2) ? $this->doses($user, $start, $start->addDays($days)) : []),
            ...($has(12) ? $this->bills->onCalendar($user, $from, $to) : []),
            ...($has(13) ? $this->loans->onCalendar($user, $from, $to) : []),
            ...($has(29) ? $this->meetings->onCalendar($user, $start, $days) : []),
            ...($has(21) ? $this->reminders->onCalendar($user, $start, $days) : []),
            ...($has(15) ? $this->tasks->onCalendar($user, $from, $to) : []),
        ];
        // Items for the whole day come before those with a time.
        usort($items, fn (array $a, array $b) => [$a['date'], (string) $a['at'], mb_strtolower($a['title'])] <=> [$b['date'], (string) $b['at'], mb_strtolower($b['title'])]);

        return $items;
    }

    /** The day an item is listed under. A late task counts from its own due date. */
    private function dayOf(array $item): string
    {
        return $item['originalDate'] ?? $item['date'];
    }

    /** What needs an answer, what comes next and what is finished. */
    public function notices(User $user): array
    {
        $modules = $this->plans->modulesOf($this->plans->of($user)->plan);
        $has = fn (int $no) => in_array($no, $modules, true);
        $today = CarbonImmutable::now($user->timezone)->startOfDay();
        $start = $today->subDays(self::PAST_DAYS);
        $days = self::PAST_DAYS + 2; // to the end of tomorrow
        $last = $today->addDay()->format('Y-m-d');
        $lastBill = $today->addDays(self::MONEY_DAYS)->format('Y-m-d');

        // An unpaid bill or open task stays until it is settled, however old it is.
        $timed = [
            ...($has(2) ? $this->doses($user, $start, $start->addDays($days)) : []),
            ...($has(29) ? $this->meetings->onCalendar($user, $start, $days) : []),
            ...($has(21) ? $this->reminders->notices($user, $start, $days) : []),
            ...($has(15) ? array_filter($this->tasks->onCalendar($user, '2000-01-01', '2099-12-31'), fn (array $i) => $i['date'] <= $last || $i['status'] === 'done') : []),
        ];
        $money = array_filter([
            ...($has(12) ? $this->bills->onCalendar($user, '2000-01-01', '2099-12-31', false) : []),
            ...($has(13) ? $this->loans->onCalendar($user, '2000-01-01', '2099-12-31') : []),
        ], fn (array $i) => $i['date'] <= $lastBill || $i['status'] === 'done');
        $items = collect([...$timed, ...$money]);

        $key = fn (array $i) => [$this->dayOf($i), (string) $i['at'], mb_strtolower($i['title'])];
        $since = $start->format('Y-m-d');

        return [
            'upcoming' => $items->whereIn('status', ['planned', 'due'])->sort(fn (array $a, array $b) => $key($a) <=> $key($b))->values(),
            'missed' => $items->where('status', 'late')->sort(fn (array $a, array $b) => $key($b) <=> $key($a))->values(),
            'done' => $items->filter(fn (array $i) => in_array($i['status'], ['done', 'skipped'], true) && $i['doneOn'] !== null && $i['doneOn'] >= $since)
                ->sort(fn (array $a, array $b) => [$b['doneOn'], (string) $b['doneAt'], mb_strtolower($a['title'])] <=> [$a['doneOn'], (string) $a['doneAt'], mb_strtolower($b['title'])])->values(),
        ];
    }

    /** Asked often, for the bell and the alert on top of each page. */
    public function alerts(User $user): array
    {
        $notices = $this->notices($user);
        $due = $notices['upcoming']->where('status', 'due');
        $seenAt = Api::iso($user->notifications_seen_at ?? $user->created_at);
        $cameUp = fn (array $i) => $i['at'] ?? Api::iso(CarbonImmutable::parse($this->dayOf($i), $user->timezone));

        return [
            'now' => [
                ...($this->plans->has($user, 29) ? $this->meetings->toRemind($user) : []),
                ...$due->whereIn('kind', ['medicine', 'reminder'])->values()->all(),
            ],
            // A meeting going on now needs no answer.
            'unseen' => $due->concat($notices['missed'])->filter(fn (array $i) => $i['kind'] !== 'meeting' && $cameUp($i) > $seenAt)->count(),
        ];
    }
}
