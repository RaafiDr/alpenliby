<?php

namespace App\Http\Requests\Admin;

use App\Services\BrandingService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-system') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'library_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'library_subtitle' => ['sometimes', 'nullable', 'string', 'max:120'],
            'library_address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'library_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'library_theme_color' => ['sometimes', 'nullable', Rule::in(array_keys(BrandingService::THEMES))],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'remove_logo' => ['sometimes', 'boolean'],
            'due_date_mode' => ['required', Rule::in(['geser', 'hari_kerja'])],
            'renew_base' => ['required', Rule::in(['tanggal_perpanjang', 'jatuh_tempo_lama'])],
            'max_unpaid_fine' => ['required', 'integer', 'min:0'],
            'reservation_hold_days' => ['required', 'integer', 'min:1', 'max:30'],
            'visit_dedupe_minutes' => ['required', 'integer', 'min:1', 'max:240'],
            'late_strike_limit' => ['required', 'integer', 'min:1', 'max:20'],
            'late_strike_window_days' => ['required', 'integer', 'min:1', 'max:365'],
            'suspend_days' => ['required', 'integer', 'min:1', 'max:365'],
            'recalc_due_on_holiday' => ['sometimes', 'boolean'],
            'notification_channel' => ['required', Rule::in(['email', 'whatsapp'])],
            'due_reminder_days' => ['sometimes', 'integer', 'min:1', 'max:7'],
            'whatsapp_gateway_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'whatsapp_api_token' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
