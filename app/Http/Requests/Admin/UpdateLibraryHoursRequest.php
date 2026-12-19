<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateLibraryHoursRequest extends FormRequest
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
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.weekday' => ['required', 'integer', 'between:0,6'],
            'hours.*.is_closed' => ['sometimes', 'boolean'],
            'hours.*.open_time' => ['nullable', 'date_format:H:i'],
            'hours.*.close_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    /**
     * Configure the validator instance to verify open/close times on open days.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var array<int, array<string, mixed>> $hours */
            $hours = $this->input('hours', []);

            foreach ($hours as $index => $row) {
                $isClosed = filter_var($row['is_closed'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($isClosed) {
                    continue;
                }

                $open = $row['open_time'] ?? null;
                $close = $row['close_time'] ?? null;

                if (empty($open) || empty($close)) {
                    $validator->errors()->add("hours.{$index}.open_time", 'Jam buka dan tutup wajib diisi untuk hari buka.');

                    continue;
                }

                if ($close <= $open) {
                    $validator->errors()->add("hours.{$index}.close_time", 'Jam tutup harus lebih akhir dari jam buka.');
                }
            }
        });
    }
}
