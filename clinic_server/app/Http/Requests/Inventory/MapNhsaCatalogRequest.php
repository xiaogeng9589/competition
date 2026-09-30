<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class MapNhsaCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['inventory_item_id' => ['required', 'integer'], 'catalog_id' => ['required', 'integer']];
    }
}
