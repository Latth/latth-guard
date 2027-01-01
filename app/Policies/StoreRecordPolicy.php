<?php

namespace App\Policies;

use App\Models\Store;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/** Hesap, posta kutusu, anahtar, rapor, API anahtarı, etkinlik ve yorumlar: yalnızca sahibi olan mağaza yönetir. */
class StoreRecordPolicy
{
    public function manage(Store $store, Model $record): Response
    {
        // 404: başka mağazanın kaydının var olduğu da belli edilmez
        return $record->store_id === $store->id ? Response::allow() : Response::denyAsNotFound();
    }
}
