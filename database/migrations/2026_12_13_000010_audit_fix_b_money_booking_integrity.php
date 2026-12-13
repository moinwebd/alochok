<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit fix area B (money / data integrity / booking state).
 *
 * - H2: TrxID normalization backfill + dedupe + unique index per
 *   payment table. Dedupe is NON-destructive: the earliest live row
 *   keeps the TrxID; later live duplicates are renamed to
 *   "<TRXID>-DUP-<id>" and noted in admin_notes for manual review —
 *   no row is deleted and no money record disappears. On SQLite the
 *   unique index is partial (status != 'rejected') so a rejected
 *   record's TrxID may still be retried, matching app validation;
 *   other drivers get a plain unique index (dedupe then covers
 *   rejected rows too).
 * - M5: speakers.max_bookings_per_day (existing multi-per-day
 *   speakers default to a cap of 3, everyone else 1).
 * - M6: refund record fields on booking_payments.
 * - Premium expiry reminder dedupe stamps.
 * - Contact inbox reply record; admin user disable stamp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->unsignedInteger('max_bookings_per_day')->default(1);
        });
        DB::table('speakers')->where('allow_multiple_per_day', true)
            ->update(['max_bookings_per_day' => 3]);

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('disabled_at')->nullable();
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->text('reply_body')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('booking_payments', function (Blueprint $table) {
            $table->string('refund_trx_id')->nullable();
            $table->integer('refund_amount_bdt')->nullable();
            $table->string('refund_method')->nullable();
            $table->timestamp('refunded_at')->nullable();
        });

        Schema::table('premium_requests', function (Blueprint $table) {
            $table->timestamp('expiry_reminder_7d_sent_at')->nullable();
            $table->timestamp('expiry_reminder_1d_sent_at')->nullable();
        });

        foreach (['booking_payments', 'premium_requests'] as $table) {
            $this->normalizeAndDedupeTrxIds($table);
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::statement(
                    "CREATE UNIQUE INDEX {$table}_method_trx_unique ".
                    "ON {$table} (payment_method, trx_id) ".
                    "WHERE trx_id IS NOT NULL AND status != 'rejected'"
                );
            } else {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->unique(['payment_method', 'trx_id'], $table.'_method_trx_unique');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['booking_payments', 'premium_requests'] as $table) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::statement("DROP INDEX IF EXISTS {$table}_method_trx_unique");
            } else {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->dropUnique($table.'_method_trx_unique');
                });
            }
        }
        Schema::table('premium_requests', function (Blueprint $table) {
            $table->dropColumn(['expiry_reminder_7d_sent_at', 'expiry_reminder_1d_sent_at']);
        });
        Schema::table('booking_payments', function (Blueprint $table) {
            $table->dropColumn(['refund_trx_id', 'refund_amount_bdt', 'refund_method', 'refunded_at']);
        });
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replied_by');
            $table->dropColumn(['reply_body', 'replied_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('disabled_at');
        });
        Schema::table('speakers', function (Blueprint $table) {
            $table->dropColumn('max_bookings_per_day');
        });
    }

    private function normalizeAndDedupeTrxIds(string $table): void
    {
        $partialIndex = DB::connection()->getDriverName() === 'sqlite';
        $seen = [];
        $rows = DB::table($table)->whereNotNull('trx_id')->orderBy('id')->get();
        foreach ($rows as $row) {
            $normalized = strtoupper(preg_replace('/[\s\-]+/', '', trim((string) $row->trx_id)) ?? '');
            if ($normalized === '') {
                DB::table($table)->where('id', $row->id)->update(['trx_id' => null]);
                continue;
            }
            // With a partial index, rejected rows are outside the
            // uniqueness scope: normalize them but never rename.
            $inScope = ! $partialIndex || $row->status !== 'rejected';
            $key = ($row->payment_method ?? '').'|'.$normalized;
            if ($inScope && isset($seen[$key])) {
                $renamed = $normalized.'-DUP-'.$row->id;
                $note = trim(($row->admin_notes ? $row->admin_notes."\n" : '')
                    .'অডিট ফিক্স (H2): একই TrxID-র দ্বৈত রেকর্ড — মূল TrxID: '.$normalized
                    .'। আগের রেকর্ডটি রাখা হয়েছে, এটি যাচাই করে সিদ্ধান্ত নিন।');
                DB::table($table)->where('id', $row->id)
                    ->update(['trx_id' => $renamed, 'admin_notes' => $note]);
                continue;
            }
            if ($inScope) {
                $seen[$key] = $row->id;
            }
            if ($normalized !== $row->trx_id) {
                DB::table($table)->where('id', $row->id)->update(['trx_id' => $normalized]);
            }
        }
    }
};
