<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Saving;
use App\Services\SavingService;
use Illuminate\Http\Request;

class SavingController extends CustomerController
{
    public function __construct(private SavingService $savings) {}

    /** The biggest first, then goals. */
    public function index(Request $request): array
    {
        $key = fn (Saving $s) => [$s->kind === 'goal' ? 1 : 0, -$s->value_paise, mb_strtolower($s->name)];
        $items = $this->user($request)->savings()->get()->sort(fn (Saving $a, Saving $b) => $key($a) <=> $key($b));

        return [
            'totalPaise' => (int) $items->where('kind', '!=', 'goal')->sum('value_paise'),
            'items' => $items->map($this->savings->toArray(...))->values()->all(),
        ];
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        [$id, $saving] = $this->newRecord($request, Saving::class);
        $saving ??= $user->savings()->create(['id' => $id, 'value_on' => Api::now($user->timezone)->format('Y-m-d')] + $this->savings->input($request->all()));

        return $this->savings->toArray($saving);
    }

    public function update(Request $request, string $id): array
    {
        $saving = $this->user($request)->savings()->findOrFail($id);
        $saving->fill($this->savings->input($request->all()));
        if ($saving->isDirty('value_paise')) {
            $saving->value_on = Api::now($this->user($request)->timezone)->format('Y-m-d');
        }
        $saving->save();

        return $this->savings->toArray($saving);
    }

    /** The same value counts too: it was checked today. */
    public function value(Request $request, string $id): array
    {
        $saving = $this->user($request)->savings()->findOrFail($id);
        $saving->fill([
            'value_paise' => $this->savings->value($request->input('valuePaise')),
            'value_on' => Api::now($this->user($request)->timezone)->format('Y-m-d'),
        ])->save();

        return $this->savings->toArray($saving);
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->savings()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
