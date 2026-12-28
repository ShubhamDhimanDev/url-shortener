<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Actions\Plans\SavePlanAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StorePlanRequest;
use App\Http\Requests\SuperAdmin\UpdatePlanRequest;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::withTrashed()
            ->with('features')
            ->withCount('subscriptions')
            ->orderBy('sort_order')
            ->get();

        return view('super-admin.plans.index', compact('plans'));
    }

    public function create(): View
    {
        $featureKeys = Plan::FEATURE_KEYS;

        return view('super-admin.plans.create', compact('featureKeys'));
    }

    public function store(StorePlanRequest $request, SavePlanAction $savePlan): RedirectResponse
    {
        $plan = $savePlan->create($request->validated());

        return redirect()
            ->route('super-admin.plans.index')
            ->with('success', "Plan \"{$plan->name}\" created successfully.");
    }

    public function edit(Plan $plan): View
    {
        $plan->loadMissing('features');
        $featureKeys    = Plan::FEATURE_KEYS;
        $featureValues  = $plan->features->pluck('feature_value', 'feature_key');

        return view('super-admin.plans.edit', compact('plan', 'featureKeys', 'featureValues'));
    }

    public function update(UpdatePlanRequest $request, Plan $plan, SavePlanAction $savePlan): RedirectResponse
    {
        $savePlan->update($plan, $request->validated());

        return redirect()
            ->route('super-admin.plans.index')
            ->with('success', "Plan \"{$plan->name}\" updated successfully.");
    }

    public function toggleActive(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        return back()->with('success', 'Plan visibility updated.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $request->validate(['order' => 'required|array', 'order.*' => 'integer|exists:plans,id']);

        Plan::reorder($request->order);

        return back()->with('success', 'Plans reordered.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        $plan->deleteAsAdmin();

        return redirect()
            ->route('super-admin.plans.index')
            ->with('success', 'Plan deleted.');
    }
}
