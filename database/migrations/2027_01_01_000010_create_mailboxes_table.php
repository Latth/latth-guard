<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Posta kutuları hesaplardan ayrılır: bir kez kaydedilir, birçok hesapta seçilir. */
return new class extends Migration
{
    private const MOVED = ['email', 'password', 'mailbox_token', 'mailbox_token_at', 'mailbox_address'];

    public function up(): void
    {
        Schema::create('mailboxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->text('password')->nullable(); // şifreli
            // Outlook ve Hotmail: Microsoft yenileme belirteci (şifreli) ve bağlanan kutu; belirteç boşsa bağlantı kopmuştur
            $table->text('token')->nullable();
            $table->timestamp('token_at')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'email']);
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->foreignId('mailbox_id')->nullable()->constrained()->nullOnDelete();
        });

        // Şifreli değerler olduğu gibi taşınır. Aynı adres birden çok hesapta varsa son düzenlenen hesabınki geçerlidir.
        DB::table('accounts')->whereNotNull('email')->where('email', '!=', '')->orderByDesc('updated_at')->orderByDesc('id')
            ->get(['id', 'store_id', ...self::MOVED])
            ->groupBy(fn ($account) => $account->store_id.' '.strtolower(trim($account->email)))
            ->each(function ($accounts) {
                $connected = $accounts->sortByDesc('mailbox_token_at')->firstWhere('mailbox_token', '!=', null) ?? $accounts->firstWhere('mailbox_address', '!=', null);

                $id = DB::table('mailboxes')->insertGetId([
                    'store_id' => $accounts[0]->store_id,
                    'email' => strtolower(trim($accounts[0]->email)),
                    'password' => $accounts->firstWhere('password', '!=', null)?->password,
                    'token' => $connected?->mailbox_token,
                    'token_at' => $connected?->mailbox_token_at,
                    'address' => $connected?->mailbox_address,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $accounts->pluck('id')->chunk(500)->each(fn ($ids) => DB::table('accounts')->whereIn('id', $ids)->update(['mailbox_id' => $id]));
            });

        Schema::table('accounts', fn (Blueprint $table) => $table->dropColumn(self::MOVED));
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->text('password')->nullable();
            $table->text('mailbox_token')->nullable();
            $table->timestamp('mailbox_token_at')->nullable();
            $table->string('mailbox_address')->nullable();
        });

        DB::table('mailboxes')->get()->each(fn ($mailbox) => DB::table('accounts')->where('mailbox_id', $mailbox->id)->update([
            'email' => $mailbox->email,
            'password' => $mailbox->password,
            'mailbox_token' => $mailbox->token,
            'mailbox_token_at' => $mailbox->token_at,
            'mailbox_address' => $mailbox->address,
        ]));

        Schema::table('accounts', fn (Blueprint $table) => $table->dropConstrainedForeignId('mailbox_id'));
        Schema::dropIfExists('mailboxes');
    }
};
