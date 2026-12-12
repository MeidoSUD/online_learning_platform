<?php

namespace App\Http\Requests\Iap;

use Illuminate\Foundation\Http\FormRequest;

class VerifyApplePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'transaction_id' => ['required_without:signed_transaction', 'nullable', 'string', 'max:255'],
            'signed_transaction' => ['required_without:transaction_id', 'nullable', 'string'],
            'product_id' => ['nullable', 'string', 'max:191'],
            'order_uuid' => ['nullable', 'uuid'],
        ];
    }

    public function messages(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            'transaction_id.required_without' => $isAr
                ? 'معرّف معاملة Apple أو المعاملة الموقعة مطلوب.'
                : 'Apple transaction_id or signed_transaction is required.',
            'signed_transaction.required_without' => $isAr
                ? 'المعاملة الموقعة أو معرّف معاملة Apple مطلوب.'
                : 'Apple signed_transaction or transaction_id is required.',
        ];
    }
}
