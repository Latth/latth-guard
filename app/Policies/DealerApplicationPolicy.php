<?php

namespace App\Policies;

use App\Models\DealerApplication;
use App\Models\Store;

class DealerApplicationPolicy
{
    /** Başvuruyu yalnızca davet eden mağaza sonuçlandırır. */
    public function review(Store $store, DealerApplication $application): bool
    {
        return $store->superadmin && $application->invited_by_store_id === $store->id;
    }
}
