<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('ticket'));
    }

    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(Category::query()->pluck('slug')->all())],
            'priority' => ['required', Rule::in(config('classifier.priorities'))],
            'team' => ['required', Rule::in(Team::query()->pluck('slug')->all())],
        ];
    }
}
