<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('helpdesk_tickets', function (Blueprint $table) {
            $table->string('status', 32)->default('open')->after('reported_user_id');
            $table->index('status', 'idx_helpdesk_tickets_status');
        });

        Schema::create('helpdesk_ticket_replies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('helpdesk_ticket_id');
            $table->string('event_kind', 32);
            $table->string('actor_display_name');
            $table->longText('body');
            $table->string('escalation_target_name')->nullable();
            $table->timestamps();

            $table->index('helpdesk_ticket_id', 'idx_helpdesk_replies_ticket');
            $table->foreign('helpdesk_ticket_id', 'helpdesk_replies_ticket_fk')
                ->references('id')
                ->on('helpdesk_tickets')
                ->cascadeOnDelete();
        });

        Schema::create('helpdesk_ticket_reply_attachments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('helpdesk_ticket_reply_id');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->timestamps();

            $table->index('helpdesk_ticket_reply_id', 'idx_helpdesk_reply_att_reply');

            $table->foreign('helpdesk_ticket_reply_id', 'helpdesk_reply_att_reply_fk')
                ->references('id')
                ->on('helpdesk_ticket_replies')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('helpdesk_ticket_reply_attachments');
        Schema::dropIfExists('helpdesk_ticket_replies');

        Schema::table('helpdesk_tickets', function (Blueprint $table) {
            $table->dropIndex('idx_helpdesk_tickets_status');
            $table->dropColumn('status');
        });
    }
};
