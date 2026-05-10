<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('helpdesk_ticket_attachments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('helpdesk_ticket_id');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->timestamps();

            $table->index('helpdesk_ticket_id', 'idx_helpdesk_attach_ticket');

            $table->foreign('helpdesk_ticket_id', 'helpdesk_attach_ticket_fk')
                ->references('id')
                ->on('helpdesk_tickets')
                ->cascadeOnDelete();
        });

        if (Schema::hasColumn('helpdesk_tickets', 'attachment_path')) {
            $rows = DB::table('helpdesk_tickets')
                ->whereNotNull('attachment_path')
                ->where('attachment_path', '!=', '')
                ->get(['id', 'attachment_path']);

            foreach ($rows as $row) {
                DB::table('helpdesk_ticket_attachments')->insert([
                    'helpdesk_ticket_id' => $row->id,
                    'path' => $row->attachment_path,
                    'original_name' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            Schema::table('helpdesk_tickets', function (Blueprint $table) {
                $table->dropColumn('attachment_path');
            });
        }
    }

    public function down(): void
    {
        Schema::table('helpdesk_tickets', function (Blueprint $table) {
            $table->string('attachment_path')->nullable()->after('reported_user_id');
        });

        $attachments = DB::table('helpdesk_ticket_attachments')
            ->orderBy('id')
            ->get(['helpdesk_ticket_id', 'path']);

        $firstByTicket = [];
        foreach ($attachments as $a) {
            if (! isset($firstByTicket[$a->helpdesk_ticket_id])) {
                $firstByTicket[$a->helpdesk_ticket_id] = $a->path;
            }
        }

        foreach ($firstByTicket as $ticketId => $path) {
            DB::table('helpdesk_tickets')->where('id', $ticketId)->update(['attachment_path' => $path]);
        }

        Schema::dropIfExists('helpdesk_ticket_attachments');
    }
};
