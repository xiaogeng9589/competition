<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class InventoryActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'remark' => [$this->routeIs('*.reject') ? 'required' : 'nullable', 'string', 'max:500'],
            'pay_method' => ['nullable', 'string', 'max:50'],
        ];
    }
}
