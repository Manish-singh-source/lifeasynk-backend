<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Api;
use App\Models\Announcement;
use App\Models\MasterListItem;
use App\Models\Plan;
use App\Models\User;
use App\Services\PlanService;
use Illuminate\Http\Request;

/** Announcements, master lists and app settings. */
class ContentController extends AdminController
{
    private const KINDS = ['expense_categories', 'document_types', 'exercises'];

    public function announcements(): array
    {
        return Announcement::query()->latest('sent_at')->latest('id')->get()->map(fn (Announcement $a) => $this->announcement($a))->all();
    }

    public function audiences(): array
    {
        return [
            ['planId' => null, 'name' => 'All customers', 'recipients' => $this->recipients(null)],
            ...Plan::query()->orderBy('monthly_paise')->get()->map(fn (Plan $p) => [
                'planId' => $p->id, 'name' => "{$p->name} plan", 'recipients' => $this->recipients($p->id),
            ])->all(),
        ];
    }

    public function announce(Request $request): array
    {
        $title = $this->text($request, 'title', 'Title', 80);
        $message = $this->text($request, 'message', 'Message', 500);
        $planId = $request->input('planId') ? (string) $request->input('planId') : null;
        $audience = $planId === null ? 'All customers' : Plan::findOrFail($planId)->name.' plan';
        $recipients = $this->recipients($planId);
        if ($recipients === 0) {
            throw Api::invalid('No active customer is on this plan.', 'planId');
        }
        $item = Announcement::create([
            'title' => $title, 'message' => $message, 'plan_id' => $planId, 'audience' => $audience,
            'recipients' => $recipients, 'staff_name' => $request->user()->name, 'sent_at' => now(),
        ]);
        $this->audit($request, 'Announcement sent', $title, $audience);

        return $this->announcement($item);
    }

    public function masterLists(): array
    {
        return MasterListItem::query()->orderBy('kind')->oldest()->orderBy('name')->get()->map(fn (MasterListItem $i) => $this->item($i))->all();
    }

    public function addItem(Request $request): array
    {
        $kind = $this->oneOf($request->input('kind'), self::KINDS, 'list', 'kind');
        $item = MasterListItem::create(['kind' => $kind, 'name' => $this->uniqueName($request, $kind), 'hidden' => false]);
        $this->audit($request, 'List item added', $item->name);

        return $this->item($item);
    }

    public function updateItem(Request $request, string $id): array
    {
        $item = MasterListItem::findOrFail($id);
        if ($request->has('name')) {
            $name = $this->uniqueName($request, $item->kind, $item->id);
            if ($name !== $item->name) {
                $this->audit($request, 'List item renamed', "{$item->name} to {$name}");
            }
            $item->name = $name;
        }
        $hidden = $request->input('hidden');
        if (is_bool($hidden) && $hidden !== $item->hidden) {
            $item->hidden = $hidden;
            $this->audit($request, $hidden ? 'List item hidden' : 'List item shown again', $item->name);
        }
        $item->save();

        return $this->item($item);
    }

    public function settings(PlanService $plans): array
    {
        $settings = $plans->settings();

        return ['modules' => $settings->modules, 'minVersion' => $settings->min_version];
    }

    public function module(Request $request, string $no, PlanService $plans): array
    {
        $info = config('modules.'.(int) $no);
        if (! $info) {
            throw Api::missing();
        }
        $enabled = $request->input('enabled');
        if (! is_bool($enabled)) {
            throw Api::invalid('Choose on or off.', 'enabled');
        }
        $reason = $this->reason($request);
        $settings = $plans->settings();
        $settings->update(['modules' => array_map(fn (array $m) => $m['no'] === (int) $no ? ['no' => $m['no'], 'enabled' => $enabled] : $m, $settings->modules)]);
        $this->audit($request, $enabled ? 'Module switched on' : 'Module switched off', $info['name'], $reason);

        return $this->settings($plans);
    }

    public function minVersion(Request $request, PlanService $plans): array
    {
        $version = $this->text($request, 'version', 'Version', 20);
        if (! preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            throw Api::invalid('Use three numbers, such as 1.4.0.', 'version');
        }
        $reason = $this->reason($request);
        $settings = $plans->settings();
        $this->audit($request, 'Minimum app version changed', "{$settings->min_version} to {$version}", $reason);
        $settings->update(['min_version' => $version]);

        return $this->settings($plans);
    }

    private function recipients(?string $planId): int
    {
        return User::query()->where('status', 'active')
            ->when($planId, fn ($q) => $q->whereHas('customerPlan', fn ($p) => $p->where('plan_id', $planId)))->count();
    }

    private function uniqueName(Request $request, string $kind, ?string $ownId = null): string
    {
        $name = $this->text($request, 'name', 'Name', 60);
        $taken = MasterListItem::query()->where('kind', $kind)->when($ownId, fn ($q) => $q->whereKeyNot($ownId))
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists();
        if ($taken) {
            throw Api::invalid('This name is already in the list. It may be hidden.', 'name');
        }

        return $name;
    }

    private function item(MasterListItem $i): array
    {
        return ['id' => $i->id, 'kind' => $i->kind, 'name' => $i->name, 'hidden' => $i->hidden];
    }

    private function announcement(Announcement $a): array
    {
        return [
            'id' => $a->id, 'title' => $a->title, 'message' => $a->message, 'planId' => $a->plan_id, 'audience' => $a->audience,
            'recipients' => $a->recipients, 'staffName' => $a->staff_name, 'sentAt' => Api::iso($a->sent_at),
        ];
    }
}
