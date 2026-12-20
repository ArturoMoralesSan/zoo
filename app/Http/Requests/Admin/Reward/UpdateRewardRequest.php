<?php

namespace App\Http\Requests\Admin\Reward;

class UpdateRewardRequest extends StoreRewardRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rewards.edit') ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }
}
