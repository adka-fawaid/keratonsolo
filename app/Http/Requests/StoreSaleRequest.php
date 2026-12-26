<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'cashier';
    }

    public function rules(): array
    {
        return [
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'submission_token' => $this->isMethod('post') ? ['required', 'uuid'] : ['prohibited'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.ticket_category_id' => ['required', 'integer', 'distinct', 'exists:ticket_categories,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }
}
