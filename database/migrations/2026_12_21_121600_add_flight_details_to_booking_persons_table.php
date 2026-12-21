<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_persons', function (Blueprint $table) {
            $table->string('departure_airline', 100)->nullable()->after('ticket_status');
            $table->string('departure_flight', 50)->nullable()->after('departure_airline');
            $table->string('departure_from', 100)->nullable()->after('departure_flight');
            $table->string('departure_to', 100)->nullable()->after('departure_from');
            $table->date('departure_date')->nullable()->after('departure_to');
            $table->string('departure_time', 30)->nullable()->after('departure_date');
            $table->string('departure_pnr', 50)->nullable()->after('departure_time');
            $table->string('departure_ticket_file')->nullable()->after('departure_pnr');

            $table->string('arrival_airline', 100)->nullable()->after('departure_ticket_file');
            $table->string('arrival_flight', 50)->nullable()->after('arrival_airline');
            $table->string('arrival_from', 100)->nullable()->after('arrival_flight');
            $table->string('arrival_to', 100)->nullable()->after('arrival_from');
            $table->date('arrival_date')->nullable()->after('arrival_to');
            $table->string('arrival_time', 30)->nullable()->after('arrival_date');
            $table->string('arrival_pnr', 50)->nullable()->after('arrival_time');
            $table->string('arrival_ticket_file')->nullable()->after('arrival_pnr');
        });
    }

    public function down(): void
    {
        Schema::table('booking_persons', function (Blueprint $table) {
            $table->dropColumn([
                'departure_airline',
                'departure_flight',
                'departure_from',
                'departure_to',
                'departure_date',
                'departure_time',
                'departure_pnr',
                'departure_ticket_file',
                'arrival_airline',
                'arrival_flight',
                'arrival_from',
                'arrival_to',
                'arrival_date',
                'arrival_time',
                'arrival_pnr',
                'arrival_ticket_file',
            ]);
        });
    }
};
