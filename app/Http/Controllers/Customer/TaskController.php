<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Task;
use App\Services\TaskService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class TaskController extends CustomerController
{
    public function __construct(private TaskService $tasks) {}

    /** Open tasks by due date, then the ones finished today. A task with no date counts as today. */
    public function index(Request $request): array
    {
        $now = CarbonImmutable::now($this->user($request)->timezone);
        $today = $now->format('Y-m-d');
        $rows = $this->user($request)->tasks()->with('meeting')
            ->where(fn ($q) => $q->where('done', false)->orWhere('done_at', '>=', $now->startOfDay()->utc()))
            ->get()
            ->sortBy(fn (Task $t) => [(int) $t->done, $t->due_on ?? $today, $t->created_at->getTimestamp()])
            ->values();

        return Api::page($rows, $request, fn (Task $t) => $this->tasks->toArray($t));
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        $title = $this->title($request);
        $dueOn = $this->dueOn($request);
        // A follow-up links to one of the customer's own meetings.
        $meetingId = $request->input('meetingId') ? $user->meetings()->findOrFail((string) $request->input('meetingId'))->id : null;
        [$id, $existing] = $this->newRecord($request, Task::class);
        $task = $existing ?? $user->tasks()->create(['id' => $id, 'title' => $title, 'due_on' => $dueOn, 'done' => false, 'meeting_id' => $meetingId]);

        return $this->tasks->toArray($task);
    }

    public function update(Request $request, string $id): array
    {
        $task = $this->user($request)->tasks()->findOrFail($id);
        if ($request->has('dueOn')) {
            $task->due_on = $this->dueOn($request);
        }
        if ($request->has('title')) {
            $task->title = $this->title($request);
        }
        if (is_bool($request->input('done'))) {
            $task->fill(['done' => $request->input('done'), 'done_at' => $request->input('done') ? now() : null]);
        }
        $task->save();

        return $this->tasks->toArray($task);
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->tasks()->findOrFail($id)->delete();

        return response()->noContent();
    }

    private function title(Request $request): string
    {
        $title = is_string($request->input('title')) ? trim($request->input('title')) : '';
        if ($title === '' || mb_strlen($title) > 120) {
            throw Api::invalid($title === '' ? 'A task is required.' : 'A task can have 120 characters at most.', 'title');
        }

        return $title;
    }

    private function dueOn(Request $request): ?string
    {
        return $request->input('dueOn') === null ? null : Api::date($request->input('dueOn'), 'dueOn');
    }
}
