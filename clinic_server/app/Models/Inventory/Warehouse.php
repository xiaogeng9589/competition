<?php

namespace App\Models\Inventory;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    protected $guarded = [];

    protected $casts = ['clinic_id' => 'integer', 'is_default' => 'boolean', 'enabled' => 'boolean'];

    public function locations(): HasMany
    {
        return $this->hasMany(WarehouseLocation::class);
    }
}
