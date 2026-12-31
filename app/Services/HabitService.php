<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\Habit;
use Carbon\CarbonImmutable;

/** A habit remembers which weekdays it was for from each day on, so changing them keeps its history. */
class HabitService
{
    /** @return int[] 0 is Sunday */
    private function weekdaysOn(Habit $h, string $date): array
    {
        return collect($h->schedule)->filter(fn (array $s) => $s['from'] <= $date)->last()['weekdays'] ?? [];
    }

    private function isPlanned(Habit $h, string $date): bool
    {
        return in_array(CarbonImmutable::parse($date)->dayOfWeek, $this->weekdaysOn($h, $date), true);
    }

    /** A day of the habit that was missed ends a streak. Today can still be done. A day done outside its days counts too. */
    private function streaks(Habit $h, string $today): array
    {
        [$streak, $longest] = [0, 0];
        $first = min([...$h->done_on, $h->schedule[0]['from']]);
        for ($day = CarbonImmutable::parse($first); $day->format('Y-m-d') <= $today; $day = $day->addDay()) {
            $date = $day->format('Y-m-d');
            if (in_array($date, $h->done_on, true)) {
                $longest = max($longest, ++$streak);
            } elseif ($date !== $today && $this->isPlanned($h, $date)) {
                $streak = 0;
            }
        }

        return ['streak' => $streak, 'longest' => $longest];
    }

    /** @param CarbonImmutable $now on the customer's clock */
    public function toArray(Habit $h, CarbonImmutable $now): array
    {
        $monday = $now->subDays($now->dayOfWeekIso - 1);

        return [
            'id' => $h->id, 'name' => $h->name, 'weekdays' => collect($h->schedule)->last()['weekdays'],
            ...$this->streaks($h, $now->format('Y-m-d')),
            'week' => array_map(function (int $i) use ($h, $monday) {
                $date = $monday->addDays($i)->format('Y-m-d');

                return ['date' => $date, 'planned' => $this->isPlanned($h, $date), 'done' => in_array($date, $h->done_on, true)];
            }, range(0, 6)),
            'createdAt' => Api::iso($h->created_at),
        ];
    }

    /** @return array{name: string, weekdays: int[]} */
    public function input(array $body): array
    {
        $name = Api::text($body, 'name', 'Habit', 80);
        $days = is_array($body['weekdays'] ?? null) ? $body['weekdays'] : [];
        $weekdays = array_values(array_filter(range(0, 6), fn (int $d) => in_array($d, $days, true)));
        if (! $weekdays) {
            throw Api::invalid('Choose at least one day.', 'weekdays');
        }

        return ['name' => $name, 'weekdays' => $weekdays];
    }
}
