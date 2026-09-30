<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformInvoiceProfile extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id', 'title', 'tax_no', 'address', 'phone', 'bank_name', 'bank_account', 'email',
    ];
}
