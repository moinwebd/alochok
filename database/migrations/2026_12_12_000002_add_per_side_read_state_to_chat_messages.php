<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-side chat read state. The old single `read_at` was set by
 * whoever opened the thread first, so an assistant reading a
 * message also cleared the organiser's unread badge (and an admin
 * merely viewing cleared both). Now each side has its own column:
 *  - organiser-sent messages are read via `speaker_read_at`
 *    (speaker owner OR assistant — one shared speaker side);
 *  - speaker-side messages are read via `organiser_read_at`.
 * `read_at` stays as a harmless legacy mirror (first recipient
 * read) so nothing that still reads it breaks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->timestamp('speaker_read_at')->nullable()->after('read_at');
            $table->timestamp('organiser_read_at')->nullable()->after('speaker_read_at');
        });

        // Backfill from the legacy column: a message the organiser
        // sent was read by the speaker side, and vice versa.
        DB::table('chat_messages')
            ->join('chat_threads', 'chat_threads.id', '=', 'chat_messages.thread_id')
            ->whereNotNull('chat_messages.read_at')
            ->select('chat_messages.id', 'chat_messages.user_id', 'chat_messages.read_at', 'chat_threads.organiser_id')
            ->orderBy('chat_messages.id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    $column = (int) $row->user_id === (int) $row->organiser_id
                        ? 'speaker_read_at'
                        : 'organiser_read_at';
                    DB::table('chat_messages')->where('id', $row->id)
                        ->update([$column => $row->read_at]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropColumn(['speaker_read_at', 'organiser_read_at']);
        });
    }
};
