<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel 1 baris: pengaturan rotasi slide & jadwal dinamis Ikrar TPQ pada Layar TV Masjid.
        Schema::create('tv_display_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('singleton')->default(1)->unique();
            $table->unsignedSmallInteger('slide_interval_seconds')->default(15);
            $table->boolean('show_doa_slide')->default(true);
            $table->boolean('ikrar_enabled')->default(true);
            $table->string('ikrar_title')->default('Ikrar Santri TPQ Masjid Nurul Haqq');
            $table->string('ikrar_subtitle')->nullable();
            $table->text('ikrar_content')->nullable();
            $table->json('ikrar_schedules')->nullable();
            $table->json('ikrar_days')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tv_display_settings');
    }
};
