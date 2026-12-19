<?php

namespace App\Http\Requests\Admin;

use App\Enums\MovementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookMovementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'movement_type' => [
                'required',
                Rule::in([
                    MovementType::PindahRak->value,
                    MovementType::Perbaikan->value,
                    MovementType::SelesaiPerbaikan->value,
                    MovementType::Hilang->value,
                    MovementType::Ditemukan->value,
                    MovementType::Dihapus->value,
                ]),
            ],
            'to_shelf_id' => ['nullable', 'integer', 'exists:shelves,id', 'required_if:movement_type,pindah_rak'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
