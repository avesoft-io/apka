<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('office_actions', function (Blueprint $table) {
            $table->json('reminders_sent')->nullable()->after('reminder_sent_on');
        });

        DB::table('office_actions')
            ->whereNotNull('reminder_sent_for')
            ->orderBy('id')
            ->lazy()
            ->each(function (object $officeAction): void {
                DB::table('office_actions')->where('id', $officeAction->id)->update([
                    'reminders_sent' => json_encode([(string) $officeAction->reminder_sent_for]),
                ]);
            });

        Schema::table('office_actions', function (Blueprint $table) {
            $table->dropIndex(['outcome', 'reminder_date']);
            $table->dropColumn(['reminder_date', 'reminder_sent_for']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('office_actions', function (Blueprint $table) {
            $table->date('reminder_date')->nullable()->after('internal_response_date');
            $table->date('reminder_sent_for')->nullable()->after('reminder_sent_on');
            $table->index(['outcome', 'reminder_date']);
            $table->dropColumn('reminders_sent');
        });
    }
};
