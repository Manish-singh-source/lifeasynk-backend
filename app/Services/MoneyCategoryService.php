<?php

namespace App\Services;

use App\Helpers\Api;
use App\Models\MasterListItem;
use Illuminate\Support\Collection;

/** The expense categories the admin keeps in the master lists. */
class MoneyCategoryService
{
    /** Places in the seeded list, for payments without a category of their own. The admin can rename them. */
    private const BILLS = 4;

    private const EMI = 6;

    private ?Collection $items = null;

    public function all(): Collection
    {
        return $this->items ??= MasterListItem::query()->where('kind', 'expense_categories')->orderBy('created_at')->orderBy('id')->get();
    }

    public function bills(): string
    {
        return $this->at(self::BILLS);
    }

    public function emi(): string
    {
        return $this->at(self::EMI);
    }

    private function at(int $place): string
    {
        return ($this->all()->get($place) ?? $this->all()->first())?->id ?? 'other';
    }

    /** A hidden category is not offered again, but a record that has it keeps it. */
    public function need(mixed $value, ?string $current): string
    {
        $item = is_string($value) ? $this->all()->firstWhere('id', $value) : null;
        if (! $item || ($item->hidden && $item->id !== $current)) {
            throw Api::invalid('Choose a category.', 'categoryId');
        }

        return $item->id;
    }

    public function optional(mixed $value, ?string $current): ?string
    {
        return $value ? $this->need($value, $current) : null;
    }
}
