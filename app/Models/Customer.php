<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Customer extends Authenticatable
{
    protected $fillable = ['name', 'username', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed'];

    public function licenseKeys(): HasMany
    {
        return $this->hasMany(LicenseKey::class);
    }

    public function rewards(): HasMany
    {
        return $this->hasMany(CustomerReward::class);
    }

    // Müşterilerin e-postası yok; giriş kullanıcı adıyla yapılır
    public function getEmailForPasswordReset(): string
    {
        return '';
    }
}
