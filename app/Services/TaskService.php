<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;

class TaskService
{
    public function toArray(Task $t): array
    {
        return [
            'id' => $t->id, 'title' => $t->title, 'dueOn' => $t->due_on, 'done' => $t->done,
            'createdAt' => Api::iso($t->created_at), 'doneAt' => Api::iso($t->done_at),
            'meeting' => $t->meeting ? ['id' => $t->meeting->id, 'title' => $t->meeting->title] : null,
        ];
    }

    /** An unfinished task moves to today and keeps its original date. A task with no date is not on the calendar. */
    public function onCalendar(User $user, string $from, string $to): array
    {
        $today = CarbonImmutable::now($user->timezone)->format('Y-m-d');
        $items = [];
        foreach ($user->tasks()->whereNotNull('due_on')->get() as $t) {
            $late = ! $t->done && $t->due_on < $today;
            $date = $late ? $today : $t->due_on;
            if ($date < $from || $date > $to) {
                continue;
            }
            $items[] = [
                'kind' => 'task', 'refId' => $t->id, 'date' => $date, 'at' => null, 'title' => $t->title, 'note' => '', 'amountPaise' => null,
                'status' => $t->done ? 'done' : ($late ? 'late' : ($date === $today ? 'due' : 'planned')),
                'originalDate' => $late ? $t->due_on : null,
                'doneOn' => $t->done_at ? Api::day($t->done_at, $user->timezone) : null, 'doneAt' => Api::iso($t->done_at),
            ];
        }

        return $items;
    }
}
