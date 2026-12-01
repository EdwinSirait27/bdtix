<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Nomor tiket: bdtix-tahun-bulan-urutan (contoh bdtix-2026-12-0001), urutan mulai lagi dari 0001 tiap bulan.
return new class extends Migration
{
    public function up(): void
    {
        // Nomor terakhir yang dipakai per bulan
        Schema::create('ticket_sequences', function (Blueprint $table) {
            $table->char('period', 7)->primary();
            $table->unsignedInteger('last_number');
        });

        Schema::table('ticket_tables', function (Blueprint $table) {
            $table->string('ticket_number', 30)->nullable()->after('id');
        });

        $this->backfill();

        Schema::table('ticket_tables', function (Blueprint $table) {
            $table->unique('ticket_number', 'ticket_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_tables', function (Blueprint $table) {
            $table->dropUnique('ticket_number_unique');
            $table->dropColumn('ticket_number');
        });

        Schema::dropIfExists('ticket_sequences');
    }

    // Tiket lama diberi nomor sesuai bulan dan urutan pembuatannya
    private function backfill(): void
    {
        $last = [];

        $tickets = DB::table('ticket_tables')
            ->whereNotNull('created_at')
            ->orderBy('created_at')
            ->orderBy('queue_number')
            ->orderBy('id')
            ->get(['id', 'created_at']);

        foreach ($tickets as $ticket) {
            $period        = substr($ticket->created_at, 0, 7);
            $last[$period] = ($last[$period] ?? 0) + 1;

            DB::table('ticket_tables')
                ->where('id', $ticket->id)
                ->update(['ticket_number' => sprintf('bdtix-%s-%04d', $period, $last[$period])]);
        }

        foreach ($last as $period => $number) {
            DB::table('ticket_sequences')->insert(['period' => $period, 'last_number' => $number]);
        }
    }
};
