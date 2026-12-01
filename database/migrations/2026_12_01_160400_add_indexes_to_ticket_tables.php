<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_tables', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'ticket_status_created_index');
            $table->index(['executor_id', 'status'], 'ticket_executor_status_index');
            $table->index('created_at', 'ticket_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_tables', function (Blueprint $table) {
            $table->dropIndex('ticket_status_created_index');
            $table->dropIndex('ticket_executor_status_index');
            $table->dropIndex('ticket_created_index');
        });
    }
};
