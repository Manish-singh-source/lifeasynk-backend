<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Announcement;
use App\Models\SupportRequest;
use App\Services\PlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Support requests and announcements. Open to every plan. */
class MessageController extends CustomerController
{
    public function index(Request $request): array
    {
        $query = $this->user($request)->supportRequests()->with('messages')->latest('updated_at')->latest('id');

        return Api::page($query, $request, fn (SupportRequest $s) => $this->view($s));
    }

    public function show(Request $request, string $id): array
    {
        return $this->view($this->user($request)->supportRequests()->findOrFail($id));
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        [$id, $existing] = $this->newRecord($request, SupportRequest::class);
        if ($existing) {
            return $this->view($existing);
        }
        $subject = $this->text($request, 'subject', 'A subject', 120);
        $message = $this->text($request, 'message', 'A message', 4000);
        $shared = $request->input('shared') ?? [];
        if (! is_array($shared) || count($shared) > 5 || array_filter($shared, fn ($s) => ! is_string($s) || $s === '' || mb_strlen($s) > 80)) {
            throw Api::invalid('Share 5 details at most.', 'shared');
        }

        return DB::transaction(function () use ($user, $id, $subject, $message, $shared) {
            $support = $user->supportRequests()->create(['id' => $id, 'subject' => $subject, 'status' => 'open', 'shared' => array_values($shared)]);
            $support->messages()->create(['from' => 'customer', 'author' => $user->name, 'body' => $message, 'created_at' => now()]);

            return $this->view($support);
        });
    }

    /** A new message puts the request back in the queue, even when it was closed. */
    public function reply(Request $request, string $id): array
    {
        $support = $this->user($request)->supportRequests()->findOrFail($id);
        $support->messages()->create([
            'from' => 'customer', 'author' => $this->user($request)->name, 'body' => $this->text($request, 'body', 'A message', 4000), 'created_at' => now(),
        ]);
        $support->status = 'open';
        $support->updated_at = now();
        $support->save();

        return $this->view($support);
    }

    /** Sent to everyone or to the customer's plan, since they joined. */
    public function announcements(Request $request, PlanService $plans): array
    {
        $user = $this->user($request);
        $seen = $user->announcements_seen_at;
        $rows = Announcement::query()
            ->where('sent_at', '>=', $user->created_at)
            ->where(fn ($q) => $q->whereNull('plan_id')->orWhere('plan_id', $plans->of($user)->plan_id))
            ->latest('sent_at')->get()
            ->map(fn (Announcement $a) => [
                'id' => $a->id, 'title' => $a->title, 'message' => $a->message, 'sentAt' => Api::iso($a->sent_at),
                'isNew' => ! $seen || $a->sent_at > $seen,
            ]);

        return Api::page($rows, $request) + ['unread' => $rows->where('isNew', true)->count()];
    }

    public function seenAnnouncements(Request $request)
    {
        $this->user($request)->forceFill(['announcements_seen_at' => now()])->save();

        return response()->noContent();
    }

    /** Customers never see the name of a staff member. */
    private function view(SupportRequest $s): array
    {
        return [
            'id' => $s->id, 'subject' => $s->subject, 'status' => $s->status, 'shared' => $s->shared,
            'createdAt' => Api::iso($s->created_at), 'updatedAt' => Api::iso($s->updated_at),
            'messages' => $s->messages()->get()->map(fn ($m) => ['from' => $m->from, 'body' => $m->body, 'at' => Api::iso($m->created_at)])->all(),
        ];
    }

    private function text(Request $request, string $field, string $label, int $max): string
    {
        $value = is_string($request->input($field)) ? trim($request->input($field)) : '';
        if ($value === '' || mb_strlen($value) > $max) {
            throw Api::invalid($value === '' ? "{$label} is required." : "{$label} can have {$max} characters at most.", $field);
        }

        return $value;
    }
}
