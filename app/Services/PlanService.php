<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Helpers\Api;
use App\Models\AppSetting;
use App\Models\CustomerPlan;
use App\Models\Plan;
use App\Models\User;

/** What a customer's plan includes. */
class PlanService
{
    public function settings(): AppSetting
    {
        return AppSetting::query()->firstOrFail();
    }

    /** The plan's modules, without those switched off for everyone. */
    public function modulesOf(Plan $plan): array
    {
        $on = collect($this->settings()->modules)->where('enabled', true)->pluck('no')->all();

        return array_values(array_intersect($plan->modules, $on));
    }

    public function of(User $user): CustomerPlan
    {
        $plan = $user->customerPlan()->with('plan')->first()
            ?? $user->customerPlan()->create(['plan_id' => 'free', 'status' => 'free', 'started_at' => now()]);

        return $plan->loadMissing('plan');
    }

    public function has(User $user, int $module): bool
    {
        return in_array($module, $this->modulesOf($this->of($user)->plan), true);
    }

    public function need(User $user, int $module): void
    {
        if (! $this->has($user, $module)) {
            $name = config("modules.{$module}.name");
            throw new ApiException('not_in_plan', "{$name} is not in your plan.", 403);
        }
    }

    /** Stops a new medicine, bill or loan when the plan's limit is reached. */
    public function needRoom(User $user, int $used, string $things): void
    {
        $plan = $this->of($user)->plan;
        $limit = $plan->limits['records'] ?? null;
        if ($limit !== null && $used >= $limit) {
            throw new ApiException('plan_limit', "The {$plan->name} plan includes {$limit} {$things}. Choose a bigger plan to add more.", 403);
        }
    }

    /** The shape of a customer plan, used by both panels. */
    public function toArray(CustomerPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'userId' => $plan->user_id,
            'planId' => $plan->plan_id,
            'planName' => $plan->plan->name,
            'status' => $plan->status,
            'cycle' => $plan->cycle,
            'pricePaise' => (int) $plan->price_paise,
            'startedAt' => Api::iso($plan->started_at),
            'renewsAt' => Api::iso($plan->renews_at),
            'trialEndsAt' => Api::iso($plan->trial_ends_at),
            'graceEndsAt' => Api::iso($plan->grace_ends_at),
            'upgradedAt' => Api::iso($plan->upgraded_at),
            'cancelledAt' => Api::iso($plan->cancelled_at),
            'next' => $plan->next,
        ];
    }
}
