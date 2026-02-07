<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'payment_id' => ['required', 'string', 'max:255', 'unique:payments,payment_id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'status' => ['sometimes', 'string', Rule::in(['pending', 'successful', 'failed'])],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required' => 'Order ID is required.',
            'order_id.exists' => 'The selected order does not exist.',
            'payment_id.required' => 'Payment ID is required.',
            'payment_id.unique' => 'This payment ID has already been used.',
            'payment_method.required' => 'Payment method is required.',
            'status.in' => 'Status must be one of: pending, successful, failed.',
        ];
    }
}
