<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * İkinci giriş: Steam'deki oyunun ayrıca istediği Rockstar, EA ya da Ubisoft hesabı. Kod geçmişi de
 * slotlardan ayrılır, çünkü artık her girişin kendi bekleme süresi ve kod sayısı vardır.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('linked_logins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('platform_name');
            $table->string('username')->nullable();
            $table->text('password')->nullable(); // şifreli
            $table->boolean('email_code')->default(false);
            $table->foreignId('mailbox_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('totp_code')->default(false);
            $table->text('totp_secret')->nullable(); // şifreli
            $table->timestamps();
        });

        Schema::create('login_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('key_slot_id')->constrained()->cascadeOnDelete();
            $table->string('login', 10); // main / linked
            $table->string('type', 10); // email / totp
            $table->string('code', 20)->nullable(); // yalnızca e-posta kodu saklanır
            $table->dateTime('taken_at')->index();
            $table->unsignedInteger('total')->default(1);
            $table->timestamps();
            $table->unique(['key_slot_id', 'login', 'type']);
        });

        Schema::table('license_keys', function (Blueprint $table) {
            $table->unsignedInteger('max_codes')->nullable(); // giriş başına en fazla kod, null = sınırsız
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('email_code')->default(false);
            $table->renameColumn('has_rockstar', 'totp_code');
            $table->renameColumn('rockstar_secret', 'totp_secret');
        });

        $this->splitAccounts();
        $this->moveCodes();

        Schema::table('accounts', fn (Blueprint $table) => $table->dropColumn('otp_type'));
        Schema::table('key_slots', fn (Blueprint $table) => $table->dropIndex(['last_code_get']));
        Schema::table('key_slots', fn (Blueprint $table) => $table->dropColumn(['last_code', 'last_code_get', 'rockstar_last_used']));

        // Yeni kurulumda platformları DatabaseSeeder ekler
        if (DB::table('platforms')->exists()) {
            foreach (['ea' => 'EA App', 'ubisoft' => 'Ubisoft Connect'] as $slug => $name) {
                DB::table('platforms')->insertOrIgnore(['slug' => $slug, 'name' => $name, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    /** E-postadan bugüne kadar yalnızca Steam kodu okundu: ana giriş Steam'dir, yanındaki 2FA anahtarı ikinci giriştir. */
    private function splitAccounts(): void
    {
        DB::table('accounts')->where('otp_type', 'email')->where('totp_code', true)->whereNotNull('totp_secret')
            ->orderBy('id')->select(['id', 'platform_name', 'totp_secret'])
            ->chunkById(200, function ($accounts) {
                foreach ($accounts as $account) {
                    DB::table('linked_logins')->insert([
                        'account_id' => $account->id,
                        'platform_name' => $account->platform_name && stripos($account->platform_name, 'steam') !== 0 ? $account->platform_name : 'Rockstar',
                        'totp_code' => true,
                        'totp_secret' => $account->totp_secret,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('accounts')->whereIn('id', $accounts->pluck('id'))->update(['totp_code' => false, 'totp_secret' => null]);
            });

        DB::table('accounts')->where('otp_type', 'email')->update(['email_code' => true]);
        DB::table('accounts')->where('otp_type', 'email')
            ->where(fn ($query) => $query->whereNull('platform_name')->orWhere('platform_name', 'not like', 'steam%'))
            ->update(['platform_name' => 'Steam']);
    }

    private function moveCodes(): void
    {
        $linked = DB::table('linked_logins')->pluck('account_id')->flip();

        DB::table('key_slots')->where(fn ($query) => $query->whereNotNull('last_code_get')->orWhereNotNull('rockstar_last_used'))
            ->orderBy('id')->select(['id', 'account_id', 'last_code', 'last_code_get', 'rockstar_last_used'])
            ->chunkById(200, function ($slots) use ($linked) {
                $rows = [];

                foreach ($slots as $slot) {
                    if ($slot->last_code_get) {
                        $rows[] = [$slot->id, 'main', 'email', $slot->last_code, $slot->last_code_get];
                    }

                    if ($slot->rockstar_last_used) {
                        $rows[] = [$slot->id, $linked->has($slot->account_id) ? 'linked' : 'main', 'totp', null, $slot->rockstar_last_used];
                    }
                }

                DB::table('login_codes')->insert(array_map(fn ($row) => [
                    ...array_combine(['key_slot_id', 'login', 'type', 'code', 'taken_at'], $row),
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $rows));
            });
    }

    /** İkinci girişin 2FA anahtarı hesaba döner; kullanıcı adı ve şifresinin eski düzende yeri yoktur. */
    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('otp_type', 10)->default('none');
        });
        Schema::table('key_slots', function (Blueprint $table) {
            $table->string('last_code', 20)->nullable();
            $table->dateTime('last_code_get')->nullable()->index();
            $table->dateTime('rockstar_last_used')->nullable();
        });

        DB::table('linked_logins')->where('totp_code', true)->get(['account_id', 'totp_secret'])->each(fn ($login) => DB::table('accounts')
            ->where('id', $login->account_id)->where('totp_code', false)->update(['totp_code' => true, 'totp_secret' => $login->totp_secret]));
        DB::table('accounts')->where('totp_code', true)->update(['otp_type' => 'totp']);
        DB::table('accounts')->where('email_code', true)->update(['otp_type' => 'email']);

        DB::table('login_codes')->orderBy('taken_at')->get()->each(fn ($code) => DB::table('key_slots')->where('id', $code->key_slot_id)->update(
            $code->type === 'email' ? ['last_code' => $code->code, 'last_code_get' => $code->taken_at] : ['rockstar_last_used' => $code->taken_at]
        ));

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('email_code');
            $table->renameColumn('totp_code', 'has_rockstar');
            $table->renameColumn('totp_secret', 'rockstar_secret');
        });
        Schema::table('license_keys', fn (Blueprint $table) => $table->dropColumn('max_codes'));
        Schema::dropIfExists('login_codes');
        Schema::dropIfExists('linked_logins');
    }
};
