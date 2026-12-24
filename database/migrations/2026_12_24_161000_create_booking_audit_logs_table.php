<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('booking_audit_logs')) {
            Schema::create('booking_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('booking_id')->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('action', 60); // created, updated, trashed, restored, prefix_changed, deleted
                $table->string('summary', 500)->nullable();
                $table->json('changes')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_audit_logs');
    }
};
