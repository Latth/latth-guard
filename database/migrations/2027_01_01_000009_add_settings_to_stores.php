<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Logo artık yüklenir: sütunda adres değil, local diskteki dosya yolu durur
        Schema::table('stores', fn (Blueprint $table) => $table->renameColumn('img_url', 'logo'));

        Schema::table('stores', function (Blueprint $table) {
            // Müşterilere gösterilen iletişim bilgileri; giriş e-postası (admin_email) gösterilmez
            $table->string('contact_email')->nullable();
            $table->string('contact_whatsapp', 15)->nullable(); // ülke koduyla, yalnızca rakam
            $table->string('contact_discord')->nullable();
            $table->string('contact_website')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $table) => $table->dropColumn(['contact_email', 'contact_whatsapp', 'contact_discord', 'contact_website']));
        Schema::table('stores', fn (Blueprint $table) => $table->renameColumn('logo', 'img_url'));
    }
};
