<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Reminder;
use App\Models\User;
use Carbon\CarbonImmutable;

/** A reminder keeps the same clock time on the customer's own clock. It is due for 60 minutes, then missed. */
class ReminderService
{
    private const MISSED_AFTER = 3600;

    public const REPEATS = ['once', 'daily', 'weekly', 'monthly', 'yearly'];

    private const ON_CALENDAR = ['upcoming' => 'planned', 'due' => 'due', 'missed' => 'late', 'done' => 'done'];

    private function first(Reminder $r, string $zone): CarbonImmutable
    {
        return CarbonImmutable::parse("{$r->starts_on} {$r->time}", $zone);
    }

    /**
     * Its times from $from to $to. They count from the first date, so 31 Jan is followed by 28 Feb and 31 Mar.
     *
     * @return array<int, string>
     */
    private function times(Reminder $r, CarbonImmutable $from, CarbonImmutable $to, string $zone): array
    {
        $first = $this->first($r, $zone);
        if ($r->repeat === 'once') {
            return $first >= $from && $first <= $to ? [Api::iso($first)] : [];
        }
        $byDay = in_array($r->repeat, ['daily', 'weekly'], true);
        $step = $r->every * match ($r->repeat) {
            'weekly' => 7, 'yearly' => 12, default => 1
        };
        // Starts a little early, because months differ in length.
        $passed = (int) floor(($from->getTimestamp() - $first->getTimestamp()) / 86400 / ($byDay ? $step : $step * 31)) - 1;
        $times = [];
        for ($n = max($passed, 0); ; $n++) {
            $at = $byDay ? $first->addDays($n * $step) : $first->addMonthsNoOverflow($n * $step);
            if ($at > $to) {
                return $times;
            }
            if ($at >= $from) {
                $times[] = Api::iso($at);
            }
        }
    }

    private function doneAt(Reminder $r, string $dueAt): ?string
    {
        foreach ($r->done as $done) {
            if ($done['dueAt'] === $dueAt) {
                return $done['at'];
            }
        }

        return null;
    }

    private function moment(Reminder $r, string $dueAt): array
    {
        $done = $this->doneAt($r, $dueAt);
        $late = time() - CarbonImmutable::parse($dueAt)->getTimestamp();

        return [
            'dueAt' => $dueAt, 'doneAt' => $done,
            'status' => $done ? 'done' : ($late < 0 ? 'upcoming' : ($late < self::MISSED_AFTER ? 'due' : 'missed')),
        ];
    }

    private function onceAt(Reminder $r, string $zone): string
    {
        return Api::iso($this->first($r, $zone));
    }

    private function finished(Reminder $r, string $zone): bool
    {
        return $r->repeat === 'once' && $this->doneAt($r, $this->onceAt($r, $zone)) !== null;
    }

    /** The next one not done yet. Stops at the first, so a long repeat costs nothing. */
    private function nextOf(Reminder $r, string $zone): ?string
    {
        $now = CarbonImmutable::now($zone);
        $nowIso = Api::iso($now);
        // The first time can be far ahead.
        $start = $now->max($this->first($r, $zone));
        $far = $start->addYears(31);
        for ($from = $start, $days = 40; ; $from = $from->addDays($days), $days *= 4) {
            $to = $from->addDays($days);
            foreach ($this->times($r, $from, $to, $zone) as $at) {
                if ($at > $nowIso && $this->doneAt($r, $at) === null) {
                    return $at;
                }
            }
            if ($to > $far) {
                return null;
            }
        }
    }

    public function toArray(Reminder $r, string $zone): array
    {
        $finished = $this->finished($r, $zone);
        $past = ! $finished && $r->on ? $this->times($r, $r->scheduled_from->setTimezone($zone), CarbonImmutable::now($zone), $zone) : [];
        $last = $finished ? $this->onceAt($r, $zone) : ($past ? $past[array_key_last($past)] : null);

        return [
            'id' => $r->id, 'title' => $r->title, 'note' => $r->note, 'category' => $r->category, 'startsOn' => $r->starts_on,
            'time' => $r->time, 'repeat' => $r->repeat, 'every' => $r->every, 'important' => $r->important, 'on' => $r->on,
            'createdAt' => Api::iso($r->created_at),
            'status' => $finished ? 'finished' : ($r->on ? 'active' : 'off'),
            'nextAt' => $r->on && ! $finished ? $this->nextOf($r, $zone) : null,
            'last' => $last ? $this->moment($r, $last) : null,
        ];
    }

    public function input(array $body): array
    {
        $title = is_string($body['title'] ?? null) ? trim($body['title']) : '';
        if ($title === '' || mb_strlen($title) > 120) {
            throw Api::invalid($title === '' ? 'A reminder is required.' : 'A reminder can have 120 characters at most.', 'title');
        }
        $repeat = $body['repeat'] ?? null;
        if (! in_array($repeat, self::REPEATS, true)) {
            throw Api::invalid('Choose a valid repeat.', 'repeat');
        }
        if (! is_string($body['time'] ?? null) || ! preg_match(Api::TIME, $body['time'])) {
            throw Api::invalid('Choose a time.', 'time');
        }
        $note = (string) ($body['note'] ?? '');
        if (mb_strlen($note) > 300) {
            throw Api::invalid('The note can have 300 characters at most.', 'note');
        }
        if (! in_array($body['category'] ?? null, ['personal', 'professional'], true)) {
            throw Api::invalid('Choose a valid group.', 'category');
        }
        $every = $body['every'] ?? null;
        if ($repeat !== 'once' && (! is_int($every) || $every < 1 || $every > 30)) {
            throw Api::invalid('The gap must be a whole number from 1 to 30.', 'every');
        }

        return [
            'title' => $title, 'note' => $note, 'category' => $body['category'], 'starts_on' => Api::date($body['startsOn'] ?? null, 'startsOn'),
            'time' => $body['time'], 'repeat' => $repeat, 'every' => $repeat === 'once' ? 1 : $every,
            'important' => ($body['important'] ?? false) === true,
        ];
    }

    public function needFuture(Reminder $r, string $zone): void
    {
        if ($r->repeat === 'once' && $this->first($r, $zone)->isPast()) {
            throw Api::invalid('This time has passed. Choose a later one.', 'time');
        }
    }

    public function switch(Reminder $r, mixed $on, string $zone): void
    {
        if (! is_bool($on)) {
            throw Api::invalid('Choose on or off.', 'on');
        }
        if ($this->finished($r, $zone)) {
            throw Api::conflict('finished', 'This reminder is done.');
        }
        if ($on && ! $r->on) {
            if ($r->repeat === 'once' && $this->first($r, $zone)->isPast()) {
                throw Api::conflict('past', 'The time of this reminder has passed. Edit it and choose a later one first.');
            }
            $r->scheduled_from = now()->startOfSecond();
        }
        $r->on = $on;
        $r->save();
    }

    /** Marks one time as done, or takes that back. A one-time reminder can be done early, a repeating one from the same day. */
    public function log(Reminder $r, mixed $dueAt, mixed $status, string $zone): void
    {
        if (! in_array($status, ['done', 'undone'], true)) {
            throw Api::invalid('Choose a valid answer.', 'status');
        }
        $dueAt = is_string($dueAt) ? $dueAt : '';
        $known = $this->doneAt($r, $dueAt) !== null;
        $limit = $r->repeat === 'once' ? $this->first($r, $zone) : CarbonImmutable::now($zone)->endOfDay();
        if (! $known && ! in_array($dueAt, $this->times($r, $r->scheduled_from->setTimezone($zone), $limit, $zone), true)) {
            throw Api::invalid('This reminder has no such time.', 'dueAt');
        }
        if ($status === 'undone') {
            $r->done = array_values(array_filter($r->done, fn (array $d) => $d['dueAt'] !== $dueAt));
        } elseif (! $known) {
            $r->done = [...$r->done, ['dueAt' => $dueAt, 'at' => Api::iso(now())]];
        }
        $r->save();
    }

    /** Today's, and one-time reminders from earlier days that still wait for an answer. */
    public function today(User $user): array
    {
        $zone = $user->timezone;
        $now = CarbonImmutable::now($zone);
        [$start, $end] = [$now->startOfDay(), $now->endOfDay()];
        [$startIso, $endIso] = [Api::iso($start), Api::iso($end)];
        $rows = [];
        foreach ($user->reminders()->get() as $r) {
            $scheduled = $r->scheduled_from->setTimezone($zone);
            $from = $r->repeat === 'once' ? $scheduled : $start->max($scheduled);
            $times = $r->on ? $this->times($r, $from, $end, $zone) : [];
            // What was done today stays, even after the reminder is changed or switched off.
            foreach ($r->done as $d) {
                if ($d['dueAt'] >= $startIso && $d['dueAt'] <= $endIso) {
                    $times[] = $d['dueAt'];
                }
            }
            foreach (array_unique($times) as $at) {
                $moment = $this->moment($r, $at);
                if ($moment['status'] === 'done' && $at < $startIso) {
                    continue;
                }
                $rows[] = ['reminderId' => $r->id, 'title' => $r->title, 'note' => $r->note, 'category' => $r->category, 'important' => $r->important] + $moment;
            }
        }

        return collect($rows)->sortBy([['dueAt', 'asc'], ['title', 'asc']])->values()->all();
    }

    private function item(Reminder $r, string $at, string $zone): array
    {
        $moment = $this->moment($r, $at);

        return [
            'kind' => 'reminder', 'refId' => $r->id, 'date' => Api::day($at, $zone), 'at' => $at, 'title' => $r->title, 'note' => $r->note,
            'amountPaise' => null, 'status' => self::ON_CALENDAR[$moment['status']], 'originalDate' => null,
            'doneOn' => $moment['doneAt'] ? Api::day($moment['doneAt'], $zone) : null, 'doneAt' => $moment['doneAt'],
        ];
    }

    /** Its times on these days, and what was done for them even after a change. */
    private function between(Reminder $r, CarbonImmutable $start, int $days): array
    {
        $zone = $start->timezone->getName();
        $end = $start->addDays($days)->subSecond();
        $times = $r->on ? $this->times($r, $start->max($r->scheduled_from->setTimezone($zone)), $end, $zone) : [];
        foreach ($r->done as $d) {
            if ($d['dueAt'] >= Api::iso($start) && $d['dueAt'] <= Api::iso($end)) {
                $times[] = $d['dueAt'];
            }
        }

        return $times;
    }

    public function onCalendar(User $user, CarbonImmutable $start, int $days): array
    {
        return $user->reminders()->get()
            ->flatMap(fn (Reminder $r) => array_map(fn (string $at) => $this->item($r, $at, $user->timezone), array_unique($this->between($r, $start, $days))))
            ->values()->all();
    }

    /** Also has older one-time reminders not done yet, and those done since $start ahead of their time. */
    public function notices(User $user, CarbonImmutable $start, int $days): array
    {
        $zone = $user->timezone;
        $startIso = Api::iso($start);

        return $user->reminders()->get()->flatMap(function (Reminder $r) use ($start, $days, $zone, $startIso) {
            $times = $this->between($r, $start, $days);
            if ($r->on && $r->repeat === 'once' && $this->onceAt($r, $zone) < $startIso) {
                $times[] = $this->onceAt($r, $zone);
            }
            foreach ($r->done as $d) {
                if ($d['at'] >= $startIso) {
                    $times[] = $d['dueAt'];
                }
            }

            return array_map(fn (string $at) => $this->item($r, $at, $zone), array_unique($times));
        })->values()->all();
    }
}
