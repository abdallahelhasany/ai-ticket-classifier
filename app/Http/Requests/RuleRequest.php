<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\ClassificationRule;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'match_type' => ['required', Rule::in(['keyword', 'regex'])],
            'pattern' => ['required', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(Category::query()->pluck('slug')->all())],
            'priority' => ['nullable', Rule::in(config('classifier.priorities'))],
            'team' => ['nullable', Rule::in(Team::query()->pluck('slug')->all())],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->filled('category') && ! $this->filled('priority') && ! $this->filled('team')) {
                    $validator->errors()->add('category', 'A rule must force at least one of category, priority or team.');
                }

                if ($this->input('match_type') === 'regex' && is_string($this->input('pattern'))
                    && @preg_match(ClassificationRule::compileRegex($this->input('pattern')), '') === false) {
                    $validator->errors()->add('pattern', 'This is not a valid regular expression.');
                }
            },
        ];
    }

    public function ruleData(): array
    {
        $data = $this->validated();
        $data['position'] = (int) ($data['position'] ?? 0);
        $data['active'] = $this->boolean('active');
        foreach (['category', 'priority', 'team'] as $field) {
            $data[$field] = $data[$field] ?? null;
        }

        return $data;
    }
}
