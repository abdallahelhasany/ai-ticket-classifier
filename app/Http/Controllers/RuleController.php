<?php

namespace App\Http\Controllers;

use App\Http\Requests\RuleRequest;
use App\Models\Category;
use App\Models\ClassificationRule;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RuleController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ClassificationRule::class);

        return view('rules.index', [
            'rules' => ClassificationRule::query()->orderBy('position')->orderBy('id')->get(),
            'categories' => Category::query()->pluck('name', 'slug'),
            'teams' => Team::query()->pluck('name', 'slug'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ClassificationRule::class);

        return view('rules.form', $this->formData(new ClassificationRule(['match_type' => 'keyword', 'active' => true, 'position' => 0])));
    }

    public function store(RuleRequest $request): RedirectResponse
    {
        ClassificationRule::query()->create($request->ruleData());

        return redirect()->route('rules.index')->with('status', 'Rule created.');
    }

    public function edit(ClassificationRule $rule): View
    {
        Gate::authorize('update', $rule);

        return view('rules.form', $this->formData($rule));
    }

    public function update(RuleRequest $request, ClassificationRule $rule): RedirectResponse
    {
        $rule->update($request->ruleData());

        return redirect()->route('rules.index')->with('status', 'Rule updated.');
    }

    public function destroy(ClassificationRule $rule): RedirectResponse
    {
        Gate::authorize('delete', $rule);
        $rule->delete();

        return redirect()->route('rules.index')->with('status', 'Rule deleted.');
    }

    private function formData(ClassificationRule $rule): array
    {
        return [
            'rule' => $rule,
            'categories' => Category::query()->pluck('name', 'slug'),
            'teams' => Team::query()->pluck('name', 'slug'),
            'priorities' => config('classifier.priorities'),
        ];
    }
}
