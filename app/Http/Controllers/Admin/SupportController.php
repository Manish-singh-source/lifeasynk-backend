<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Api;
use App\Models\SupportRequest;
use Illuminate\Http\Request;

class SupportController extends AdminController
{
    public function index(Request $request): array
    {
        $query = SupportRequest::with('user', 'messages')
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('updated_at')->latest('id');

        return Api::page($query, $request, fn (SupportRequest $s) => $this->view($s));
    }

    public function show(string $id): array
    {
        return $this->view(SupportRequest::findOrFail($id));
    }

    public function reply(Request $request, string $id): array
    {
        $support = SupportRequest::findOrFail($id);
        if ($support->status === 'closed') {
            throw Api::conflict('closed', 'Reopen this request before you reply.');
        }
        $body = $this->text($request, 'body', 'A reply', 4000);
        $support->messages()->create(['from' => 'staff', 'author' => $request->user()->name, 'body' => $body, 'created_at' => now()]);
        $support->status = 'answered';
        $support->updated_at = now();
        $support->save();
        $this->audit($request, 'Support reply sent', $support->id);

        return $this->view($support->fresh());
    }

    public function status(Request $request, string $id): array
    {
        $support = SupportRequest::findOrFail($id);
        $support->status = $this->oneOf($request->input('status'), ['open', 'closed'], 'status', 'status');
        $support->updated_at = now();
        $support->save();
        $this->audit($request, $support->status === 'closed' ? 'Support request closed' : 'Support request reopened', $support->id);

        return $this->view($support);
    }

    private function view(SupportRequest $s): array
    {
        return [
            'id' => $s->id, 'userId' => $s->user_id, 'customerName' => $s->user?->name ?? 'Deleted customer',
            'customerEmail' => $s->user?->email ?? '', 'subject' => $s->subject, 'status' => $s->status, 'shared' => $s->shared,
            'messages' => $s->messages->map(fn ($m) => ['from' => $m->from, 'author' => $m->author, 'body' => $m->body, 'at' => Api::iso($m->created_at)])->all(),
            'createdAt' => Api::iso($s->created_at), 'updatedAt' => Api::iso($s->updated_at),
        ];
    }
}
