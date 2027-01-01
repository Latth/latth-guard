<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->text('mailbox_token')->nullable(); // Microsoft yenileme belirteci, şifreli
            $table->timestamp('mailbox_token_at')->nullable();
            $table->string('mailbox_address')->nullable(); // bağlanan kutu; belirteç boşsa bağlantı kopmuştur
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn(['mailbox_token', 'mailbox_token_at', 'mailbox_address']);
        });
    }
};
