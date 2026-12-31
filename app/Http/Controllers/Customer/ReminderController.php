<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Reminder;
use App\Services\ReminderService;
use Illuminate\Http\Request;

class ReminderController extends CustomerController
{
    public function __construct(private ReminderService $reminders) {}

    public function index(Request $request): array
    {
        $view = Api::choice($request, 'view', ['active', 'off', 'finished']);
        $category = Api::choice($request, 'category', ['all', 'personal', 'professional']);
        $search = Api::search($request);
        $zone = $this->user($request)->timezone;
        $open = fn (array $r) => in_array($r['last']['status'] ?? null, ['due', 'missed'], true);
        $rows = $this->user($request)->reminders()->get()
            ->map(fn (Reminder $r) => $this->reminders->toArray($r, $zone))
            ->filter(fn (array $r) => $r['status'] === $view && ($category === 'all' || $r['category'] === $category))
            ->filter(fn (array $r) => Api::matches($search, $r['title'], $r['note']))
            ->sort(fn (array $a, array $b) => $view === 'finished'
                ? $b['last']['doneAt'] <=> $a['last']['doneAt']
                : [(int) $open($b), (string) $a['nextAt'], mb_strtolower($a['title'])] <=> [(int) $open($a), (string) $b['nextAt'], mb_strtolower($b['title'])])
            ->values();

        return Api::page($rows, $request);
    }

    public function today(Request $request): array
    {
        return $this->reminders->today($this->user($request));
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        [$id, $reminder] = $this->newRecord($request, Reminder::class);
        if (! $reminder) {
            $reminder = $user->reminders()->make(['id' => $id, 'on' => true, 'done' => [], 'scheduled_from' => now()->startOfSecond()] + $this->reminders->input($request->all()));
            $this->reminders->needFuture($reminder, $user->timezone);
            $reminder->save();
        }

        return $this->reminders->toArray($reminder, $user->timezone);
    }

    /** A new schedule starts now, so an earlier time today does not count as missed. */
    public function update(Request $request, string $id): array
    {
        $zone = $this->user($request)->timezone;
        $reminder = $this->reminder($request, $id);
        $schedule = fn (Reminder $r) => [$r->starts_on, $r->time, $r->repeat, $r->every];
        $before = $schedule($reminder);
        $reminder->fill($this->reminders->input($request->all()));
        if ($schedule($reminder) !== $before) {
            $this->reminders->needFuture($reminder, $zone);
            $reminder->scheduled_from = now()->startOfSecond();
        }
        $reminder->save();

        return $this->reminders->toArray($reminder, $zone);
    }

    public function switch(Request $request, string $id): array
    {
        $zone = $this->user($request)->timezone;
        $reminder = $this->reminder($request, $id);
        $this->reminders->switch($reminder, $request->input('on'), $zone);

        return $this->reminders->toArray($reminder, $zone);
    }

    public function log(Request $request, string $id): array
    {
        $zone = $this->user($request)->timezone;
        $reminder = $this->reminder($request, $id);
        $this->reminders->log($reminder, $request->input('dueAt'), $request->input('status'), $zone);

        return $this->reminders->toArray($reminder, $zone);
    }

    public function destroy(Request $request, string $id)
    {
        $this->reminder($request, $id)->delete();

        return response()->noContent();
    }

    private function reminder(Request $request, string $id): Reminder
    {
        return $this->user($request)->reminders()->findOrFail($id);
    }
}
