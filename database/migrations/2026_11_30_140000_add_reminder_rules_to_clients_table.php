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
        Schema::table('clients', function (Blueprint $table) {
            $table->string('first_reminder')->default('4 weeks')->after('code');
            $table->string('second_reminder')->default('1 week')->after('first_reminder');
            $table->string('third_reminder')->default('3 working days')->after('second_reminder');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'first_reminder',
                'second_reminder',
                'third_reminder',
            ]);
        });
    }
};
