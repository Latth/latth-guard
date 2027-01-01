<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hazır bir dilin kaydı, panelde ilk kez değiştirildiğinde oluşur
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('name', 60);
            $table->boolean('active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->longText('texts')->nullable(); // yalnızca panelde değiştirilen metinler (JSON)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('languages');
    }
};
