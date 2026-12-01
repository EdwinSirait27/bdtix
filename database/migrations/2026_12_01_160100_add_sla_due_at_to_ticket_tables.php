<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tenggat awal untuk SLA. estimation_to boleh diperpanjang, sla_due_at tidak pernah berubah.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_tables', function (Blueprint $table) {
            $table->dateTime('sla_due_at')->nullable()->after('estimation_to');
        });

        DB::table('ticket_tables')
            ->whereNotNull('estimation_to')
            ->update(['sla_due_at' => DB::raw('estimation_to')]);
    }

    public function down(): void
    {
        Schema::table('ticket_tables', function (Blueprint $table) {
            $table->dropColumn('sla_due_at');
        });
    }
};
