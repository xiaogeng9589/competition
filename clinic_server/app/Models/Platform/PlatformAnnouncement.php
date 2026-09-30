<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformAnnouncement extends BaseModel
{
    use SoftDeletes;

    protected $fillable = ['title', 'content', 'audience_type', 'audience_id', 'status', 'published_by', 'published_at'];

    protected $casts = ['audience_id' => 'integer', 'published_by' => 'integer', 'published_at' => 'datetime'];
}
