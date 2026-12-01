<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Waktu tiket Open ditandai lewat batas respons. Juga penanda agar WA hanya dikirim sekali.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_tables', function (Blueprint $table) {
            $table->dateTime('response_overdue_at')->nullable()->after('sla_due_at');
        });

        // Tiket lama yang sudah lewat 2 jam langsung ditandai, supaya tidak membanjiri grup WA.
        DB::table('ticket_tables')
            ->where('status', 'Open')
            ->where('created_at', '<=', now()->subHours(2))
            ->update(['response_overdue_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('ticket_tables', function (Blueprint $table) {
            $table->dropColumn('response_overdue_at');
        });
    }
};
