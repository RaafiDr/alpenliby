<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MemberTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    /**
     * Normalize code prefix before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('code_prefix')) {
            $this->merge([
                'code_prefix' => strtoupper(trim((string) $this->input('code_prefix'))),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'code_prefix' => ['required', 'string', 'min:2', 'max:10', 'alpha_num'],
            'max_loans' => ['required', 'integer', 'min:1', 'max:100'],
            'loan_days' => ['required', 'integer', 'min:1', 'max:365'],
            'max_renewals' => ['required', 'integer', 'min:0', 'max:10'],
            'fine_per_day' => ['required', 'numeric', 'min:0'],
            'membership_months' => ['required', 'integer', 'min:1', 'max:120'],
        ];
    }
}
