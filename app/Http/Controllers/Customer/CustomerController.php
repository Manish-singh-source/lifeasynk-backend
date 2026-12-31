<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\Request;

/** Every record is looked up through its owner, so one customer can never reach another's. */
abstract class CustomerController extends Controller
{
    protected function user(Request $request): User
    {
        return $request->user();
    }

    /**
     * The browser makes each id, so sending the same record twice adds it once.
     *
     * @param  class-string<Model>  $model
     * @return array{0: string, 1: ?Model} the id, and the record when it already exists
     */
    protected function newRecord(Request $request, string $model): array
    {
        $id = $request->input('id');
        if (! is_string($id) || ! preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i', $id)) {
            throw Api::invalid('This record needs a valid id.', 'id');
        }
        $existing = $model::query()->withoutGlobalScope(SoftDeletingScope::class)->find($id);
        if ($existing && $existing->user_id !== $request->user()->id) {
            throw Api::invalid('This record needs a new id.', 'id');
        }

        return [$id, $existing];
    }
}
