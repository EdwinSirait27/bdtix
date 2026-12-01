<?php

namespace App\Jobs;

use App\Models\Tickets;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendResponseOverdueWhatsapp implements ShouldQueue
{
    use Queueable;

    public $timeout = 30;
    public $tries = 3;
    public $backoff = 30;

    public function __construct(public string $ticketId)
    {
        $this->onQueue('whatsappoverdue');
    }

    public function handle(): void
    {
        $ticket = Tickets::with('user.employee', 'store')->find($this->ticketId);

        // Tiket bisa saja sudah diambil selagi job mengantre
        if (! $ticket?->is_response_overdue) {
            return;
        }

        $employee = $ticket->user?->employee;
        $hash     = substr(hash('sha256', $ticket->id . config('app.key')), 0, 8);

        $message = implode("\n", [
            'WARNING BD TICKET RESPONSE OVERDUE',
            "Ticket No: {$ticket->ticket_number}",
            "Queue: {$ticket->queue_number}",
            'Date: ' . $ticket->created_at->timezone('Asia/Makassar')->format('d-m-Y H:i'),
            'User: ' . ($employee?->employee_name ?? '-'),
            'Location: ' . ($ticket->store?->name ?? '-'),
            'Phone Number: ' . ($employee?->telp_number ?? '-'),
            "Title: {$ticket->title}",
            "Categories: {$ticket->category}",
            "Sub Categories: {$ticket->sub_category}",
            'Not taken for more than ' . Tickets::RESPONSE_SLA_HOURS . ' hours',
            'Ticket Link: ' . route('editopenticketforadmin', $hash),
        ]);

        Http::timeout(10)->post('http://127.0.0.1:3000/send-message', [
            'group_id' => '120363424946872780@g.us',
            'text'     => $message,
        ])->throw();

        Log::info('WA_RESPONSE_OVERDUE_SENT', ['ticket_id' => $ticket->id]);
    }
}
