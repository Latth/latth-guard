<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealerApplication extends Model
{
    protected $fillable = [
        'ref_code',
        'invited_by_store_id',
        'store_name',
        'admin_email',
        'message',
        'status',
        'approved_store_id',
    ];

    public function invitedByStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'invited_by_store_id');
    }

    public function approvedStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'approved_store_id');
    }
}
