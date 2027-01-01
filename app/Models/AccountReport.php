<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Müşterinin bir hesap için gönderdiği sorun bildirimi. */
class AccountReport extends Model
{
    public const URGENCY_LOW = 1;

    public const URGENCY_NORMAL = 2;

    public const URGENCY_HIGH = 3;

    public const URGENCIES = [
        self::URGENCY_LOW => 'It can wait',
        self::URGENCY_NORMAL => 'Normal',
        self::URGENCY_HIGH => 'Urgent',
    ];

    /** Formda seçilebilen sorunlar; sayfalarda çeviriden geçer. */
    public const PROBLEMS = [
        1 => 'Sign-in details are wrong',
        2 => 'The guard code does not arrive',
        3 => 'The game is not in the library',
        4 => 'The account is banned',
        5 => 'Someone else is using the account',
        6 => 'Family view asks for a PIN',
        7 => 'Cloud save problem',
        8 => 'Connection problem',
        9 => 'The game does not download',
        10 => 'Offline mode does not work',
    ];

    protected $fillable = [
        'store_id',
        'account_id',
        'use_key',
        'problem',
        'urgency',
        'description',
        'contact',
        'purchase_source',
        'status',
    ];

    protected $casts = [
        'problem' => 'integer',
        'urgency' => 'integer',
        'status' => 'integer',
    ];

    public function problemTitle(): ?string
    {
        return isset(self::PROBLEMS[$this->problem]) ? __(self::PROBLEMS[$this->problem]) : null;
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
