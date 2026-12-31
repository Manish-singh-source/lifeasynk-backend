<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Meeting;
use App\Models\Task;
use App\Services\MeetingService;
use App\Services\TaskService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class MeetingController extends CustomerController
{
    public function __construct(private MeetingService $meetings) {}

    public function index(Request $request): array
    {
        $view = Api::choice($request, 'view', ['upcoming', 'today', 'past']);
        $search = Api::search($request);
        $user = $this->user($request);
        $today = CarbonImmutable::now($user->timezone)->format('Y-m-d');
        $followUps = $this->meetings->followUpCounts($user);
        $rows = $user->meetings()->get()
            ->map(fn (Meeting $m) => $this->meetings->toArray($m, $followUps[$m->id] ?? 0))
            ->filter(fn (array $m) => $view === 'today'
                ? Api::day($m['startsAt'], $user->timezone) === $today || $m['status'] === 'now'
                : ($m['status'] === 'past') === ($view === 'past'))
            ->filter(fn (array $m) => Api::matches($search, $m['title'], ...$m['attendees']))
            ->sortBy('startsAt', SORT_STRING, $view === 'past')->values();

        return Api::page($rows, $request);
    }

    /** Asked while the form is filled in. It only warns: saving is still allowed. */
    public function overlaps(Request $request): array
    {
        [$start, $end] = $this->meetings->times($request->query('startsAt'), $request->query('endsAt'));

        return $this->user($request)->meetings()
            ->whereKeyNot((string) $request->query('except'))
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->orderBy('starts_at')->get()
            ->map(fn (Meeting $m) => ['id' => $m->id, 'title' => $m->title, 'startsAt' => Api::iso($m->starts_at), 'endsAt' => Api::iso($m->ends_at)])
            ->all();
    }

    public function show(Request $request, string $id, TaskService $tasks): array
    {
        $meeting = $this->meeting($request, $id);
        $followUps = $this->user($request)->tasks()->with('meeting')->where('meeting_id', $meeting->id)->oldest()->get();

        return $this->view($request, $meeting) + ['followUps' => $followUps->map(fn (Task $t) => $tasks->toArray($t))->all()];
    }

    public function store(Request $request): array
    {
        [$id, $meeting] = $this->newRecord($request, Meeting::class);
        $meeting ??= $this->user($request)->meetings()->create(['id' => $id, 'notes' => ''] + $this->meetings->input($request->all()));

        return $this->view($request, $meeting);
    }

    public function update(Request $request, string $id): array
    {
        $meeting = $this->meeting($request, $id);
        $meeting->fill($this->meetings->input($request->all()))->save();

        return $this->view($request, $meeting);
    }

    public function notes(Request $request, string $id): array
    {
        $meeting = $this->meeting($request, $id);
        $meeting->notes = $this->meetings->longText($request->input('notes'), 'notes', 'Notes', 10_000);
        $meeting->save();

        return $this->view($request, $meeting);
    }

    /** Its follow-up tasks stay in To-do. */
    public function destroy(Request $request, string $id)
    {
        $this->meeting($request, $id)->delete();

        return response()->noContent();
    }

    private function meeting(Request $request, string $id): Meeting
    {
        return $this->user($request)->meetings()->findOrFail($id);
    }

    private function view(Request $request, Meeting $meeting): array
    {
        return $this->meetings->toArray($meeting, $this->meetings->followUpCounts($this->user($request))[$meeting->id] ?? 0);
    }
}
