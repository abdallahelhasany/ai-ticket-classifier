<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BulkClassifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    public function rules(): array
    {
        return [
            'pasted' => ['nullable', 'string', 'max:200000'],
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:1024'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (trim((string) $this->input('pasted')) === '' && ! $this->hasFile('file')) {
                    $validator->errors()->add('pasted', 'Paste at least one ticket or choose a CSV file.');
                }
            },
        ];
    }
}
