<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Daftar jadwal kelas TPQ (mis. Kelas Sore, Kelas Malam) agar bisa ditambah/ubah dari dashboard.
        Schema::create('tpq_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('days', 100);
            $table->string('time', 100);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        if (Schema::hasColumn('tpq_pages', 'info_schedule')) {
            Schema::table('tpq_pages', function (Blueprint $table) {
                $table->dropColumn('info_schedule');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('tpq_pages', 'info_schedule')) {
            Schema::table('tpq_pages', function (Blueprint $table) {
                $table->string('info_schedule')->nullable()->after('info_age_range');
            });
        }

        Schema::dropIfExists('tpq_schedules');
    }
};
