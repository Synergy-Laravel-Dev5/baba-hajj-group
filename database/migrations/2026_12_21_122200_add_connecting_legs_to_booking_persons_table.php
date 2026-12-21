<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_persons', function (Blueprint $table) {
            $table->json('departure_legs')->nullable()->after('departure_ticket_file');
            $table->json('arrival_legs')->nullable()->after('arrival_ticket_file');
        });
    }

    public function down(): void
    {
        Schema::table('booking_persons', function (Blueprint $table) {
            $table->dropColumn(['departure_legs', 'arrival_legs']);
        });
    }
};
