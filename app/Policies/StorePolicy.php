<?php

namespace App\Policies;

use App\Models\Store;

class StorePolicy
{
    /** Bayiyi yalnızca üst mağazası yönetir. */
    public function manageDealer(Store $store, Store $dealer): bool
    {
        return $store->superadmin && $dealer->parent_store_id === $store->id;
    }
}
