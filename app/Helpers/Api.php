<?php

namespace App\Helpers;

use App\Exceptions\ApiException;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Shapes and checks shared by the whole API. */
class Api
{
    /** The same text a browser's toISOString() makes, such as "2026-12-30T09:30:00.000Z". */
    public static function iso(DateTimeInterface|string|null $value): ?string
    {
        return $value === null ? null : CarbonImmutable::parse($value)->utc()->format('Y-m-d\TH:i:s.v\Z');
    }

    /**
     * One page of a list. A page past the end gives the last one.
     *
     * @return array{data: array<int, mixed>, page: int, perPage: int, total: int}
     */
    public static function page(Builder|Relation|Collection|array $rows, Request $request, ?callable $shape = null): array
    {
        $isQuery = $rows instanceof Builder || $rows instanceof Relation;
        $rows = is_array($rows) ? collect($rows) : $rows;
        $perPage = min(max((int) $request->query('per_page') ?: 25, 1), 100);
        $total = $isQuery ? (clone $rows)->count() : $rows->count();
        $page = min(max((int) $request->query('page') ?: 1, 1), max((int) ceil($total / $perPage), 1));
        $items = $isQuery ? $rows->forPage($page, $perPage)->get() : $rows->forPage($page, $perPage);

        return [
            'data' => ($shape ? $items->map($shape) : $items)->values()->all(),
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
        ];
    }

    public static function invalid(string $message, ?string $field = null): ApiException
    {
        return new ApiException('invalid', $message, 422, $field);
    }

    public static function missing(): ApiException
    {
        return new ApiException('not_found', 'This record was not found.', 404);
    }

    public static function conflict(string $code, string $message): ApiException
    {
        return new ApiException($code, $message, 409);
    }

    /** A query value that must be one of a few words. */
    public static function choice(Request $request, string $key, array $options): string
    {
        $value = $request->query($key, $options[0]);
        if (! in_array($value, $options, true)) {
            throw self::invalid("Choose a valid {$key}.", $key);
        }

        return $value;
    }

    public static function search(Request $request): string
    {
        return mb_strtolower(trim((string) $request->query('q')));
    }

    public static function matches(string $search, ?string ...$values): bool
    {
        return $search === '' || str_contains(mb_strtolower(implode(' ', $values)), $search);
    }

    /** A required line of text. */
    public static function text(array $body, string $field, string $label, int $max): string
    {
        $value = self::optional($body, $field, $label, $max);
        if ($value === '') {
            throw self::invalid("{$label} is required.", $field);
        }

        return $value;
    }

    public static function optional(array $body, string $field, string $label, int $max): string
    {
        $value = is_string($body[$field] ?? null) ? trim($body[$field]) : '';
        if (mb_strlen($value) > $max) {
            throw self::invalid("{$label} can have {$max} characters at most.", $field);
        }

        return $value;
    }

    public static function whole(mixed $value, string $label, string $field, int $min, int $max): int
    {
        if (! is_int($value) || $value < $min || $value > $max) {
            throw self::invalid("{$label} must be a whole number from {$min} to {$max}.", $field);
        }

        return $value;
    }

    public static function oneOf(mixed $value, array $options, string $label, string $field): string
    {
        if (! in_array($value, $options, true)) {
            throw self::invalid("Choose a valid {$label}.", $field);
        }

        return $value;
    }

    /** A real calendar day such as "2026-12-30". */
    public static function date(mixed $value, string $field): string
    {
        if (! is_string($value) || ! preg_match('/^20\d\d-(\d\d)-(\d\d)$/', $value, $m) || ! checkdate((int) $m[1], (int) $m[2], (int) substr($value, 0, 4))) {
            throw self::invalid('Choose a date.', $field);
        }

        return $value;
    }

    /** An instant in UTC, as the browser sends it. */
    public static function instant(mixed $value, string $field): CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^20\d\d-\d\d-\d\dT[\d:.]+Z$/', $value)) {
            throw self::invalid('Choose a date and time.', $field);
        }
        try {
            return CarbonImmutable::parse($value)->utc();
        } catch (\Exception) {
            throw self::invalid('Choose a date and time.', $field);
        }
    }

    public const TIME = '/^([01]\d|2[0-3]):[0-5]\d$/';

    /** A number with halves allowed, because tablets can be split. */
    public static function halves(mixed $value, string $label, string $field, float $min, float $max): float
    {
        if (! (is_int($value) || is_float($value)) || $value < $min || $value > $max || fmod($value * 2, 1.0) !== 0.0) {
            throw self::invalid("{$label} must be from {$min} to {$max}, in steps of 0.5.", $field);
        }

        return (float) $value;
    }

    public static function paise(mixed $value, string $field = 'amountPaise', int $minRupees = 1): int
    {
        if (! is_int($value) || $value < $minRupees * 100 || $value > 10_000_000_000) {
            throw self::invalid('Enter an amount from ₹'.number_format($minRupees).' to ₹10,00,00,000.', $field);
        }

        return $value;
    }

    /** "2026-12-30" for this instant on the clock of the given time zone. */
    public static function day(DateTimeInterface|string $value, string $zone): string
    {
        return CarbonImmutable::parse($value)->setTimezone($zone)->format('Y-m-d');
    }

    public static function now(string $zone): CarbonInterface
    {
        return CarbonImmutable::now($zone);
    }
}
