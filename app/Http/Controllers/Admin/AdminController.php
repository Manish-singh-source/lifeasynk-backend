<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Api;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

abstract class AdminController extends Controller
{
    public function __construct(protected AuditLogService $audit) {}

    protected function audit(Request $request, string $action, string $target = '', string $reason = ''): void
    {
        /** @var Admin $admin */
        $admin = $request->user();
        $this->audit->record($admin, $action, $target, $reason);
    }

    protected function text(Request $request, string $field, string $label, int $max): string
    {
        $value = is_string($request->input($field)) ? trim($request->input($field)) : '';
        if ($value === '') {
            throw Api::invalid("{$label} is required.", $field);
        }
        if (mb_strlen($value) > $max) {
            throw Api::invalid("{$label} can have {$max} characters at most.", $field);
        }

        return $value;
    }

    protected function reason(Request $request): string
    {
        $reason = $this->text($request, 'reason', 'A reason', 300);
        if (mb_strlen($reason) < 5) {
            throw Api::invalid('Write a reason of at least 5 characters.', 'reason');
        }

        return $reason;
    }

    protected function whole(mixed $value, string $label, string $field, int $min, int $max): int
    {
        if (! is_int($value) || $value < $min || $value > $max) {
            throw Api::invalid("{$label} must be a whole number from {$min} to {$max}.", $field);
        }

        return $value;
    }

    protected function oneOf(mixed $value, array $options, string $label, string $field): string
    {
        if (! in_array($value, $options, true)) {
            throw Api::invalid("Choose a valid {$label}.", $field);
        }

        return $value;
    }
}
