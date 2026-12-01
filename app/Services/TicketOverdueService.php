<?php
namespace App\Services;

use App\Models\Tickets;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Jobs\SendOverdueTicketWhatsapp;
use App\Jobs\SendResponseOverdueWhatsapp;

class TicketOverdueService
{

    // Tiket Open yang lewat batas respons: status tetap Open, ditandai dan dikirim WA satu kali.
    public function markResponseOverdue(): int
    {
        $count = 0;

        Tickets::responseOverdue()
            ->whereNull('response_overdue_at')
            ->chunkById(100, function ($tickets) use (&$count) {
                foreach ($tickets as $ticket) {
                    // Update bersyarat: aman bila tiket diambil atau scheduler tumpang tindih
                    $marked = Tickets::responseOverdue()
                        ->whereKey($ticket->id)
                        ->whereNull('response_overdue_at')
                        ->update(['response_overdue_at' => now()]);

                    if ($marked) {
                        SendResponseOverdueWhatsapp::dispatch($ticket->id);
                        Log::info('TICKET_RESPONSE_OVERDUE', ['ticket_id' => $ticket->id]);
                        $count++;
                    }
                }
            });

        return $count;
    }

    // Tiket Progress yang lewat estimation_to, tanpa toleransi (sama dengan perhitungan SLA).
    public function markOverdue(): int
    {
        $now   = Carbon::now();
        $count = 0;

        Tickets::where('status', 'Progress')
            ->where('estimation_to', '<', $now)
            ->chunkById(100, function ($tickets) use ($now, &$count) {
                foreach ($tickets as $ticket) {
                    // Update bersyarat: lewati bila tiket baru ditutup atau diperpanjang sejak dibaca
                    $marked = Tickets::whereKey($ticket->id)
                        ->where('status', 'Progress')
                        ->where('estimation_to', $ticket->estimation_to)
                        ->update(['status' => 'Overdue']);

                    if (!$marked) {
                        continue;
                    }

                    SendOverdueTicketWhatsapp::dispatch($ticket->id)
                        ->onQueue('whatsappoverdue');

                    Log::info('TICKET_MARKED_OVERDUE', [
                        'ticket_id'     => $ticket->id,
                        'priority'      => $ticket->priority,
                        'now'           => $now->toDateTimeString(),
                        'estimation_to' => $ticket->estimation_to->toDateTimeString(),
                    ]);

                    $count++;
                }
            });

        return $count;
    }
}
