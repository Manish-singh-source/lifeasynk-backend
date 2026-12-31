<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\Request;

/** Private: never in notifications or the calendar, and no admin API reads it. */
class NoteController extends CustomerController
{
    private const KINDS = ['journal', 'note', 'idea'];

    private const PREVIEW = 160;

    public function index(Request $request): array
    {
        $kind = Api::oneOf($request->query('kind', 'note'), self::KINDS, 'type', 'kind');
        $search = Api::search($request);
        $query = $this->user($request)->notes()->where('kind', $kind);
        $rows = $query->get()->filter(fn (Note $n) => Api::matches($search, $n->title, $n->body))
            ->sort(fn (Note $a, Note $b) => $kind === 'journal' ? $b->date <=> $a->date : [$b->pinned, $b->updated_at] <=> [$a->pinned, $a->updated_at])
            ->values();

        return Api::page($rows, $request, function (Note $n) {
            $start = preg_replace('/\s+/u', ' ', $n->body);
            $row = $this->toArray($n);
            unset($row['body']);

            return $row + ['preview' => mb_strlen($start) > self::PREVIEW ? rtrim(mb_substr($start, 0, self::PREVIEW)).'…' : $start];
        });
    }

    public function show(Request $request, string $id): array
    {
        return $this->toArray($this->user($request)->notes()->findOrFail($id));
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        [$id, $note] = $this->newRecord($request, Note::class);
        if (! $note) {
            $kind = Api::oneOf($request->input('kind'), self::KINDS, 'type', 'kind');
            $note = $user->notes()->create(['id' => $id, 'kind' => $kind] + $this->input($user, $request->all(), $kind, $id));
        }

        return $this->toArray($note);
    }

    public function update(Request $request, string $id): array
    {
        $user = $this->user($request);
        $note = $user->notes()->findOrFail($id);
        $note->fill($this->input($user, $request->all(), $note->kind, $note->id))->save();

        return $this->toArray($note);
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->notes()->findOrFail($id)->delete();

        return response()->noContent();
    }

    /** One journal entry for each day. */
    private function input(User $user, array $body, string $kind, string $id): array
    {
        $title = Api::optional($body, 'title', 'The title', 120);
        $text = Api::optional($body, 'body', 'The text', 20_000);
        if ($title === '' && $text === '') {
            throw Api::invalid('Write something first.', 'body');
        }
        if ($kind !== 'journal') {
            return ['title' => $title, 'body' => $text, 'date' => null, 'pinned' => ($body['pinned'] ?? false) === true];
        }
        $date = Api::date($body['date'] ?? null, 'date');
        if ($date > Api::now($user->timezone)->format('Y-m-d')) {
            throw Api::invalid('Choose a date that is not in the future.', 'date');
        }
        if ($user->notes()->where('kind', 'journal')->where('date', $date)->whereKeyNot($id)->exists()) {
            throw Api::invalid('You already have an entry for this day. Open that one.', 'date');
        }

        return ['title' => $title, 'body' => $text, 'date' => $date, 'pinned' => false];
    }

    public function toArray(Note $n): array
    {
        return [
            'id' => $n->id, 'kind' => $n->kind, 'title' => $n->title, 'body' => $n->body, 'date' => $n->date, 'pinned' => $n->pinned,
            'createdAt' => Api::iso($n->created_at), 'updatedAt' => Api::iso($n->updated_at),
        ];
    }
}
