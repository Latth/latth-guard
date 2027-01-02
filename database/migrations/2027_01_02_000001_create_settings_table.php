<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ayarın kaydı, panelde ilk kez değiştirildiğinde oluşur
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->text('value'); // JSON
            $table->timestamps();
        });

        // Mağazanın seçtiği tema; boşsa sitenin teması
        Schema::table('stores', fn (Blueprint $table) => $table->string('theme', 20)->nullable());
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $table) => $table->dropColumn('theme'));
        Schema::dropIfExists('settings');
    }
};
