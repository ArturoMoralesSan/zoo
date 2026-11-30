<?php

namespace App\Http\Requests\Admin\AccountDeletionRequest;

use App\Enums\AccountDeletionRequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountDeletionRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::enum(AccountDeletionRequestStatus::class),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Solo al marcarla como atendida.
            'delete_account' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'estado',
            'notes' => 'notas',
            'delete_account' => 'eliminar la cuenta',
        ];
    }
}
