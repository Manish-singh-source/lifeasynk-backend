<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Habit;
use App\Services\HabitService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class HabitController extends CustomerController
{
    /** How far back a habit can be ticked. */
    private const TICK_DAYS = 30;

    public function __construct(private HabitService $habits) {}

    private function now(Request $request): CarbonImmutable
    {
        return CarbonImmutable::now($this->user($request)->timezone);
    }

    public function index(Request $request): array
    {
        $now = $this->now($request);

        return $this->user($request)->habits()->oldest()->get()->map(fn (Habit $h) => $this->habits->toArray($h, $now))->all();
    }

    public function store(Request $request): array
    {
        $now = $this->now($request);
        [$id, $habit] = $this->newRecord($request, Habit::class);
        if (! $habit) {
            ['name' => $name, 'weekdays' => $weekdays] = $this->habits->input($request->all());
            $habit = $this->user($request)->habits()->create([
                'id' => $id, 'name' => $name, 'schedule' => [['from' => $now->format('Y-m-d'), 'weekdays' => $weekdays]], 'done_on' => [],
            ]);
        }

        return $this->habits->toArray($habit, $now);
    }

    public function update(Request $request, string $id): array
    {
        $now = $this->now($request);
        $habit = $this->user($request)->habits()->findOrFail($id);
        ['name' => $name, 'weekdays' => $weekdays] = $this->habits->input($request->all());
        $today = $now->format('Y-m-d');
        $habit->name = $name;
        if ($weekdays !== collect($habit->schedule)->last()['weekdays']) {
            $habit->schedule = [...array_values(array_filter($habit->schedule, fn (array $s) => $s['from'] !== $today)), ['from' => $today, 'weekdays' => $weekdays]];
        }
        $habit->save();

        return $this->habits->toArray($habit, $now);
    }

    public function log(Request $request, string $id): array
    {
        $now = $this->now($request);
        $habit = $this->user($request)->habits()->findOrFail($id);
        $date = Api::date($request->input('date'), 'date');
        if ($date > $now->format('Y-m-d') || $date < $now->subDays(self::TICK_DAYS)->format('Y-m-d')) {
            throw Api::invalid('Choose today or one of the last '.self::TICK_DAYS.' days.', 'date');
        }
        $habit->done_on = [...array_values(array_diff($habit->done_on, [$date])), ...($request->input('done') === true ? [$date] : [])];
        $habit->save();

        return $this->habits->toArray($habit, $now);
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->habits()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
