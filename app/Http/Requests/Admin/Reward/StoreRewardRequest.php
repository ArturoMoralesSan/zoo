<?php

namespace App\Http\Requests\Admin\Reward;

use Illuminate\Foundation\Http\FormRequest;

class StoreRewardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rewards.create') ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'points' => ['required', 'integer', 'gt:0'],
            'stock' => ['required', 'integer', 'min:0'],
            // Canjes por usuario; vacío = sin límite.
            'max_per_user' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'points' => 'puntos necesarios',
            'stock' => 'stock',
            'max_per_user' => 'canjes por usuario',
            'image' => 'imagen',
            'remove_image' => 'eliminar imagen',
            'is_active' => 'estado',
        ];
    }
}
