<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Goal;
use Illuminate\Http\Request;

class GoalController extends CustomerController
{
    private const MOST = 1_000_000_000;

    /** Open goals by date, those without one last. Finished goals, latest first. */
    public function index(Request $request): array
    {
        $done = Api::choice($request, 'view', ['open', 'done']) === 'done';
        $rows = $this->user($request)->goals()->get()->filter(fn (Goal $g) => (bool) $g->done_at === $done)
            ->sort(fn (Goal $a, Goal $b) => $done
                ? $b->done_at <=> $a->done_at
                : [$a->due_on ?? '9999', $a->created_at] <=> [$b->due_on ?? '9999', $b->created_at])
            ->values();

        return Api::page($rows, $request, $this->toArray(...));
    }

    public function store(Request $request): array
    {
        [$id, $goal] = $this->newRecord($request, Goal::class);
        $goal ??= $this->user($request)->goals()->create(['id' => $id, 'current' => 0] + $this->input($request->all()));

        return $this->toArray($goal);
    }

    public function update(Request $request, string $id): array
    {
        $goal = $this->user($request)->goals()->findOrFail($id);
        $goal->fill($this->input($request->all()));
        if ($goal->target === null) {
            $goal->current = 0;
        }
        $goal->save();

        return $this->toArray($goal);
    }

    public function progress(Request $request, string $id): array
    {
        $goal = $this->user($request)->goals()->findOrFail($id);
        if ($goal->target !== null) {
            $goal->current = $this->number($request->input('current'), 'Progress', 'current', 0);
        }
        $goal->done_at = $request->input('done') === true ? ($goal->done_at ?? now()) : null;
        $goal->save();

        return $this->toArray($goal);
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->goals()->findOrFail($id)->delete();

        return response()->noContent();
    }

    private function number(mixed $value, string $label, string $field, float $min): float
    {
        if (! (is_int($value) || is_float($value)) || $value < $min || $value > self::MOST) {
            throw Api::invalid("{$label} must be from {$min} to ".self::MOST.'.', $field);
        }

        return round($value, 2);
    }

    private function input(array $body): array
    {
        $line = fn (string $field, int $max) => is_string($body[$field] ?? null) ? mb_substr(trim($body[$field]), 0, $max) : '';
        $target = ($body['target'] ?? null) === null ? null : $this->number($body['target'], 'Target', 'target', 0.01);

        return [
            'title' => Api::text($body, 'title', 'Goal', 120), 'target' => $target, 'unit' => $target === null ? '' : $line('unit', 20),
            'due_on' => ($body['dueOn'] ?? null) === null ? null : Api::date($body['dueOn'], 'dueOn'), 'note' => $line('note', 300),
        ];
    }

    public function toArray(Goal $g): array
    {
        return [
            'id' => $g->id, 'title' => $g->title, 'target' => $g->target, 'unit' => $g->unit, 'dueOn' => $g->due_on, 'note' => $g->note,
            'current' => $g->current, 'doneAt' => Api::iso($g->done_at), 'createdAt' => Api::iso($g->created_at),
        ];
    }
}
