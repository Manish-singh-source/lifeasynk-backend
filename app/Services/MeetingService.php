<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Meeting;
use App\Models\User;
use Carbon\CarbonImmutable;

class MeetingService
{
    private const REMINDERS = [0, 10, 30, 60, 1440];

    private const ON_CALENDAR = ['upcoming' => 'planned', 'now' => 'due', 'past' => 'done'];

    private function status(Meeting $m): string
    {
        return $m->ends_at <= now() ? 'past' : ($m->starts_at <= now() ? 'now' : 'upcoming');
    }

    public function toArray(Meeting $m, int $openFollowUps): array
    {
        return [
            'id' => $m->id, 'title' => $m->title, 'startsAt' => Api::iso($m->starts_at), 'endsAt' => Api::iso($m->ends_at),
            'link' => $m->link, 'agenda' => $m->agenda, 'attendees' => $m->attendees, 'remindMinutes' => $m->remind_minutes,
            'notes' => $m->notes, 'createdAt' => Api::iso($m->created_at), 'status' => $this->status($m), 'openFollowUps' => $openFollowUps,
        ];
    }

    /** Open follow-up tasks of each meeting. */
    public function followUpCounts(User $user): array
    {
        return $user->tasks()->whereNotNull('meeting_id')->where('done', false)
            ->selectRaw('meeting_id, count(*) as total')->groupBy('meeting_id')->pluck('total', 'meeting_id')->map(fn ($n) => (int) $n)->all();
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function times(mixed $startsAt, mixed $endsAt): array
    {
        $start = Api::instant($startsAt, 'startsAt');
        $end = Api::instant($endsAt, 'endsAt');
        if ($end <= $start) {
            throw Api::invalid('The end must be after the start.', 'endsAt');
        }
        if ($end->getTimestamp() - $start->getTimestamp() > 86400) {
            throw Api::invalid('A meeting can last 24 hours at most.', 'endsAt');
        }

        return [$start, $end];
    }

    /** Web addresses only, because the panel turns this into a link. */
    private function link(mixed $value): string
    {
        $link = is_string($value) ? trim($value) : '';
        if ($link !== '' && (! preg_match('#^https?://[^\s/$.?\#][^\s]*$#i', $link) || strlen($link) > 500)) {
            throw Api::invalid('Enter a full web address, such as https://meet.google.com/abc.', 'link');
        }

        return $link;
    }

    public function longText(mixed $value, string $field, string $label, int $max): string
    {
        $value = is_string($value) ? trim($value) : '';
        if (mb_strlen($value) > $max) {
            throw Api::invalid("{$label} can have {$max} characters at most.", $field);
        }

        return $value;
    }

    public function input(array $body): array
    {
        $names = is_array($body['attendees'] ?? null) ? $body['attendees'] : [];
        if (array_filter($names, fn ($n) => $n !== null && ! is_string($n))) {
            throw Api::invalid('Enter names or emails.', 'attendees');
        }
        $names = array_values(array_unique(array_filter(array_map(fn ($n) => trim((string) $n), $names), fn (string $n) => $n !== '')));
        if (count($names) > 30 || array_filter($names, fn (string $n) => mb_strlen($n) > 100)) {
            throw Api::invalid('Enter 30 people at most, with 100 characters each.', 'attendees');
        }
        $remind = $body['remindMinutes'] ?? null;
        if ($remind !== null && ! in_array($remind, self::REMINDERS, true)) {
            throw Api::invalid('Choose a reminder from the list.', 'remindMinutes');
        }
        $title = $this->longText($body['title'] ?? null, 'title', 'Name', 120);
        if ($title === '') {
            throw Api::invalid('Name is required.', 'title');
        }
        [$start, $end] = $this->times($body['startsAt'] ?? null, $body['endsAt'] ?? null);

        return [
            'title' => $title, 'starts_at' => $start, 'ends_at' => $end, 'link' => $this->link($body['link'] ?? null),
            'agenda' => $this->longText($body['agenda'] ?? null, 'agenda', 'The agenda', 2000), 'attendees' => $names, 'remind_minutes' => $remind,
        ];
    }

    private function item(Meeting $m, string $zone): array
    {
        $status = $this->status($m);
        $doneAt = $status === 'past' ? Api::iso($m->ends_at) : null;

        return [
            'kind' => 'meeting', 'refId' => $m->id, 'date' => Api::day($m->starts_at, $zone), 'at' => Api::iso($m->starts_at),
            'title' => $m->title, 'note' => implode(', ', $m->attendees), 'amountPaise' => null, 'status' => self::ON_CALENDAR[$status],
            'originalDate' => null, 'doneOn' => $doneAt ? Api::day($doneAt, $zone) : null, 'doneAt' => $doneAt,
        ];
    }

    public function onCalendar(User $user, CarbonImmutable $from, int $days): array
    {
        return $user->meetings()->where('starts_at', '>=', $from->utc())->where('starts_at', '<', $from->addDays($days)->utc())->get()
            ->map(fn (Meeting $m) => $this->item($m, $user->timezone))->all();
    }

    /** From the reminder time until the start. */
    public function toRemind(User $user): array
    {
        return $user->meetings()->whereNotNull('remind_minutes')
            ->where('starts_at', '>', now()->subMinute())->where('starts_at', '<=', now()->addDay())->get()
            ->filter(fn (Meeting $m) => $m->starts_at->subMinutes(max($m->remind_minutes, 1)) <= now())
            ->map(fn (Meeting $m) => $this->item($m, $user->timezone))->values()->all();
    }
}
