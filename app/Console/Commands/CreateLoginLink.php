<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Utils\StoreLoginCode;
use Illuminate\Console\Command;

/** E-posta ayarı yapılmadan panele girebilmek için tek kullanımlık bağlantı. */
class CreateLoginLink extends Command
{
    private const MINUTES = 10;

    protected $signature = 'guard:login-link {email : Login email of the store}';

    protected $description = 'Print a one-time panel login link for a store';

    public function handle(): int
    {
        $store = Store::firstWhere('admin_email', $this->argument('email'));

        if (! $store) {
            $this->components->error('No store uses this email.');

            return self::FAILURE;
        }

        if (! $store->canUsePanel()) {
            $this->components->error('Panel access of this store is turned off.');

            return self::FAILURE;
        }

        $this->line(route('store.login-link', StoreLoginCode::issueLinkToken($store, self::MINUTES)));
        $this->components->info('Works once, for '.self::MINUTES.' minutes. Do not share it.');

        return self::SUCCESS;
    }
}
