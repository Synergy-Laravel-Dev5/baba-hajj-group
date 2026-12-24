<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('flight_seat_blocks', 'return_pnr')) {
            Schema::table('flight_seat_blocks', function (Blueprint $table) {
                $table->string('return_pnr', 40)->nullable()->after('arr_time');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('flight_seat_blocks', 'return_pnr')) {
            Schema::table('flight_seat_blocks', function (Blueprint $table) {
                $table->dropColumn('return_pnr');
            });
        }
    }
};
