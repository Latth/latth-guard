<?php

namespace App\Models;

use App\Models\Concerns\SignsIn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Oyunun ana girişten sonra istediği ikinci hesap: Steam'deki GTA V için Rockstar, FC için EA. */
class LinkedLogin extends Model
{
    use SignsIn;

    protected $fillable = [
        'platform_name',
        'username',
        'password',
        'email_code',
        'mailbox_id',
        'totp_code',
        'totp_secret',
    ];

    protected $hidden = ['password', 'totp_secret', 'mailbox_id', 'mailbox'];

    protected $casts = [
        'password' => 'encrypted',
        'totp_secret' => 'encrypted',
        'email_code' => 'boolean',
        'totp_code' => 'boolean',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
