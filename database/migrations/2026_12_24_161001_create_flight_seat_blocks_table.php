<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('flight_seat_blocks')) {
            Schema::create('flight_seat_blocks', function (Blueprint $table) {
                $table->id();
                $table->string('pnr', 40)->index();
                $table->string('airline', 120)->nullable();
                $table->string('flight_number', 60)->nullable();
                $table->string('from_sector', 30)->nullable();
                $table->string('to_sector', 30)->nullable();
                $table->date('flight_date')->nullable();
                $table->string('dep_time', 30)->nullable();
                $table->string('arr_time', 30)->nullable();
                $table->string('return_flight_number', 60)->nullable();
                $table->string('return_from_sector', 30)->nullable();
                $table->string('return_to_sector', 30)->nullable();
                $table->date('return_date')->nullable();
                $table->string('return_dep_time', 30)->nullable();
                $table->string('return_arr_time', 30)->nullable();
                $table->unsignedInteger('total_seats')->default(0);
                $table->decimal('cost_per_seat', 12, 2)->nullable();
                $table->string('supplier', 150)->nullable();
                $table->string('status', 30)->default('active'); // active, closed, cancelled
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_seat_blocks');
    }
};
