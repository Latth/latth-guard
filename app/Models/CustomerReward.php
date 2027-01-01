<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerReward extends Model
{
    protected $fillable = ['customer_id', 'store_id', 'predefined_event_id', 'reward_key_id'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function predefinedEvent(): BelongsTo
    {
        return $this->belongsTo(PredefinedEvent::class);
    }

    public function rewardKey(): BelongsTo
    {
        return $this->belongsTo(LicenseKey::class, 'reward_key_id');
    }
}
