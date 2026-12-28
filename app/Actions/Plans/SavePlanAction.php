<?php

namespace App\Actions\Plans;

use App\Models\Plan;
use App\Models\PlanFeature;
use App\Services\ActivityRecorder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Creates or changes a plan, from data that StorePlanRequest's or UpdatePlanRequest's rules accepted.
 */
class SavePlanAction
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    public function create(array $data): Plan
    {
        $plan = Plan::create([
            'name'          => $data['name'],
            'slug'          => Str::slug($data['name']),
            'description'   => $data['description'] ?? null,
            'price_monthly' => $data['price_monthly'],
            'price_yearly'  => $data['price_yearly'],
            'currency'      => $data['currency'] ?? 'INR',
            'trial_days'    => $data['trial_days'] ?? 0,
            'is_active'     => (bool) ($data['is_active'] ?? true),
            'is_public'     => (bool) ($data['is_public'] ?? true),
            'sort_order'    => Plan::max('sort_order') + 1,
        ]);

        $this->syncFeatures($plan, $data['features'] ?? []);

        return $plan;
    }

    /** Features that are not in the data are removed from the plan. */
    public function update(Plan $plan, array $data): void
    {
        $plan->update(Arr::only($data, [
            'name', 'description', 'price_monthly', 'price_yearly',
            'currency', 'trial_days', 'is_active', 'is_public',
        ]));

        $before = $plan->features()->pluck('feature_value', 'feature_key');
        $this->syncFeatures($plan, $data['features'] ?? []);
        $after = $plan->features()->pluck('feature_value', 'feature_key');

        $changes = $before->merge($after)->keys()
            ->filter(fn ($key) => $before->get($key) !== $after->get($key))
            ->mapWithKeys(fn ($key) => [$key => [$before->get($key, ''), $after->get($key)]]);

        if ($changes->isNotEmpty()) {
            $this->activity->record('plan.updated', "Changed what plan {$plan->name} includes", $plan, $changes->all());
        }
    }

    private function syncFeatures(Plan $plan, array $features): void
    {
        $features = Arr::only($features, Plan::FEATURE_KEYS);

        foreach ($features as $key => $value) {
            PlanFeature::updateOrCreate(
                ['plan_id' => $plan->id, 'feature_key' => $key],
                ['feature_value' => (string) $value]
            );
        }

        $plan->features()
            ->whereNotIn('feature_key', array_keys($features))
            ->delete();
    }
}
