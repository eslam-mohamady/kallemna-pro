<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('client_message_id', 64)->nullable()->after('user_id');
            $table->unique(['conversation_id', 'client_message_id']);
        });

        // FULLTEXT indexes are MySQL-specific; guard for sqlite (tests).
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE messages ADD FULLTEXT messages_body_fulltext (body)');
        }
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropUnique(['conversation_id', 'client_message_id']);
            $table->dropColumn('client_message_id');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE messages DROP INDEX messages_body_fulltext');
        }
    }
};
