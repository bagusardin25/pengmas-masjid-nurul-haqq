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
        // Tabel 1 baris: pengaturan sinkronisasi channel YouTube untuk Galeri Video.
        Schema::create('youtube_channels', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('singleton')->default(1)->unique();
            $table->string('channel_input')->nullable();
            $table->string('channel_id', 64)->nullable();
            $table->string('channel_title')->nullable();
            $table->string('uploads_playlist_id', 64)->nullable();
            $table->foreignId('default_category_id')->nullable()->constrained('gallery_categories')->nullOnDelete();
            $table->string('default_status', 20)->default('published');
            $table->unsignedSmallInteger('max_videos')->default(12);
            $table->boolean('skip_shorts')->default(true);
            $table->boolean('auto_sync')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_sync_summary')->nullable();
            $table->string('last_sync_error')->nullable();
            $table->timestamps();
        });

        Schema::table('gallery_videos', function (Blueprint $table) {
            if (! Schema::hasColumn('gallery_videos', 'source')) {
                $table->string('source', 20)->default('manual')->index()->after('status');
            }

            $table->index('youtube_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gallery_videos', function (Blueprint $table) {
            $table->dropIndex(['youtube_id']);

            if (Schema::hasColumn('gallery_videos', 'source')) {
                $table->dropIndex(['source']);
                $table->dropColumn('source');
            }
        });

        Schema::dropIfExists('youtube_channels');
    }
};
