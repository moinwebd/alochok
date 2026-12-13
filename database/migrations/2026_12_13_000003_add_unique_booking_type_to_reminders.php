<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One reminder row per booking per threshold, enforced by the
     * database — ReminderService::scheduleFor() already uses
     * firstOrCreate, this closes the race where two confirms
     * could insert duplicates that would both fire.
     */
    public function up(): void
    {
        // Defensive dedupe (keep the earliest row) so the unique
        // index can never fail on an existing local database.
        $duplicates = DB::table('reminders')
            ->select('booking_id', 'type', DB::raw('MIN(id) as keep_id'))
            ->groupBy('booking_id', 'type')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('reminders')
                ->where('booking_id', $duplicate->booking_id)
                ->where('type', $duplicate->type)
                ->where('id', '!=', $duplicate->keep_id)
                ->delete();
        }

        Schema::table('reminders', function (Blueprint $table) {
            $table->unique(['booking_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('reminders', function (Blueprint $table) {
            $table->dropUnique(['booking_id', 'type']);
        });
    }
};
