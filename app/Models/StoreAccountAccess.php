<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bayinin üst mağazaya ait bir hesabı satma izni. */
class StoreAccountAccess extends Model
{
    protected $table = 'store_account_access';

    protected $fillable = [
        'store_id',
        'account_id',
        'enabled',
        'max_keys',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'max_keys' => 'integer',
    ];

    /** Bayi bu hesabı daha kaç anahtara bağlayabilir? max_keys boşsa sınır yoktur. */
    public function hasRoomFor(int $quantity, bool $lock = false): bool
    {
        if ($this->max_keys === null) {
            return true;
        }

        $used = KeySlot::where('account_id', $this->account_id)
            ->whereHas('licenseKey', fn ($query) => $query->where('store_id', $this->store_id))
            // Kilitli okuma: eşzamanlı satışlar güncel sayıyı görür
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->count();

        return $used + $quantity <= $this->max_keys;
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
