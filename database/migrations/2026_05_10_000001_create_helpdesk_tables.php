<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('helpdesk_daily_counters', function (Blueprint $table) {
            $table->string('date_key', 6)->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('helpdesk_tickets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('ticket_number', 16)->unique();
            $table->string('category', 32);
            $table->string('reporter_full_name');
            $table->string('reporter_email');
            $table->string('reporter_phone', 64);
            $table->longText('description');
            $table->char('reported_user_id', 36)->nullable();
            $table->timestamps();

            $table->index('category', 'idx_helpdesk_tickets_category');
            $table->index('reporter_email', 'idx_helpdesk_tickets_reporter_email');

            $table->foreign('reported_user_id', 'helpdesk_tickets_reported_user_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('helpdesk_tickets');
        Schema::dropIfExists('helpdesk_daily_counters');
    }
};
