<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\LearningItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Three things to learn each day. */
class LearningController extends CustomerController
{
    private const DAYS = 7;

    public function index(Request $request): array
    {
        $user = $this->user($request);
        $now = CarbonImmutable::now($user->timezone);
        $today = $now->format('Y-m-d');
        $date = $request->query('date') ? Api::date($request->query('date'), 'date') : $today;
        $since = $now->subDays(self::DAYS)->format('Y-m-d');
        $recent = $user->learningItems()->where('date', '>=', $since)->where('date', '<=', $today)->get();

        return [
            'date' => $date,
            'items' => $user->learningItems()->where('date', $date)->orderBy('slot')->get()->map($this->toArray(...))->all(),
            'note' => $user->learningNotes()->where('date', $date)->value('note') ?? '',
            'unfinished' => $recent->filter(fn (LearningItem $i) => ! $i->done_at && $i->date < $today)
                ->sort(fn (LearningItem $a, LearningItem $b) => [$b->date, $a->slot] <=> [$a->date, $b->slot])
                ->map($this->toArray(...))->values()->all(),
            'days' => collect(range(self::DAYS - 1, 0))->map(function (int $back) use ($now, $recent) {
                $day = $now->subDays($back)->format('Y-m-d');
                $items = $recent->where('date', $day);

                return ['date' => $day, 'planned' => $items->count(), 'done' => $items->whereNotNull('done_at')->count()];
            })->all(),
        ];
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        [$id, $item] = $this->newRecord($request, LearningItem::class);
        $item ??= $user->learningItems()->create(['id' => $id] + $this->input($user, $request->all(), $id));

        return $this->toArray($item);
    }

    public function update(Request $request, string $id): array
    {
        $user = $this->user($request);
        $item = $user->learningItems()->findOrFail($id);
        $input = $this->input($user, $request->all(), $item->id);
        if ($item->done_at && $input['date'] !== $item->date) {
            throw Api::invalid('This is done, so its day cannot change.', 'date');
        }
        $item->fill($input)->save();

        return $this->toArray($item);
    }

    public function done(Request $request, string $id): array
    {
        $user = $this->user($request);
        $item = $user->learningItems()->findOrFail($id);
        $done = $request->input('done') === true;
        if ($done && $item->date > Api::now($user->timezone)->format('Y-m-d')) {
            throw Api::invalid('This is for a later day.', 'done');
        }
        $minutes = $request->input('minutes');
        $item->fill([
            'minutes' => ! $done || $minutes === null ? null : Api::whole($minutes, 'Minutes', 'minutes', 1, 1440),
            'done_at' => $done ? ($item->done_at ?? now()) : null,
        ])->save();

        return $this->toArray($item);
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->learningItems()->findOrFail($id)->delete();

        return response()->noContent();
    }

    /** What was learned that day. An empty note removes it. */
    public function note(Request $request, string $date): array
    {
        $user = $this->user($request);
        $date = Api::date($date, 'date');
        $note = Api::optional($request->all(), 'note', 'The note', 5000);
        if ($note === '') {
            $user->learningNotes()->where('date', $date)->delete();
        } else {
            $user->learningNotes()->updateOrCreate(['date' => $date], ['note' => $note]);
        }

        return ['date' => $date, 'note' => $note];
    }

    /** Three a day. A place that is taken stays with the one that has it. */
    private function input(User $user, array $body, string $id): array
    {
        $title = Api::text($body, 'title', 'What to learn', 120);
        $date = Api::date($body['date'] ?? null, 'date');
        $slot = Api::whole($body['slot'] ?? null, 'Place', 'slot', 1, 3);
        if ($user->learningItems()->where('date', $date)->where('slot', $slot)->whereKeyNot($id)->exists()) {
            throw Api::invalid('This place is taken. Each day has three.', 'slot');
        }
        $link = is_string($body['link'] ?? null) ? trim($body['link']) : '';
        if ($link !== '' && (mb_strlen($link) > 500 || ! preg_match('#^https?://[^\s]+$#i', $link) || ! parse_url($link, PHP_URL_HOST))) {
            throw Api::invalid('Enter a full web address, such as https://dart.dev/learn.', 'link');
        }

        return ['date' => $date, 'slot' => $slot, 'title' => $title, 'link' => $link, 'note' => Api::optional($body, 'note', 'The note', 300)];
    }

    public function toArray(LearningItem $i): array
    {
        return [
            'id' => $i->id, 'date' => $i->date, 'slot' => $i->slot, 'title' => $i->title, 'link' => $i->link, 'note' => $i->note,
            'minutes' => $i->minutes, 'doneAt' => Api::iso($i->done_at), 'createdAt' => Api::iso($i->created_at),
        ];
    }
}
