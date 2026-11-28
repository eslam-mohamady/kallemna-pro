<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('media_path')->nullable()->after('type');
            $table->string('media_thumb_path')->nullable()->after('media_path');
            $table->string('media_mime')->nullable()->after('media_thumb_path');
            $table->string('media_original_name')->nullable()->after('media_mime');
            $table->unsignedBigInteger('media_size')->nullable()->after('media_original_name');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn([
                'media_path', 'media_thumb_path', 'media_mime',
                'media_original_name', 'media_size',
            ]);
        });
    }
};
