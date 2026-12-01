<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
// class Tickets extends Model
// {
//     protected $table = 'ticket_tables';
//     public $incrementing = false;
//     protected $connection = 'mysql';
//     protected $keyType = 'string';
//     protected $fillable = [
//         'id',
//         'request_uuid',
//         'user_id',
//         'queue_number',
//         'queue_date',
//         'title',
//         'category',
//         'remark',
//         'sub_category',
//         'description',
//         'status',
//         'attachment_folder',
//         'attachment_url',
//         'executor_id',
//         'last_overdue_reminder_at',
//         'estimation_to',
//         'priority',
//         'progressed_at',
//         'notes_executor',
//         'finished',
//         'estimation',
//         'duration_type',
//         'duration_value',
//     ];
//     protected $casts = [
//     'estimation' => 'datetime',
//     'estimation_to' => 'datetime',
//     'progressed_at' => 'datetime',
//     'finished'   => 'datetime',
//     'last_overdue_reminder_at'   => 'datetime',
//     'created_at'   => 'datetime',
//     'queue_date'   => 'date',
// ];
//     protected static function booted()
//     {
//         static::creating(function ($model) {
//             $model->id ??= (string) Str::uuid();
//         });
//     }
//     public function executor()
//     {
//         return $this->belongsTo(User::class, 'executor_id', 'id');
//     }
//     public function attachments()
//     {
//         return $this->hasMany(Ticketattachments::class, 'ticket_id', 'id');
//     }
//     public function executorAttachments()
//     {
//         return $this->hasMany(TicketExecutorAttachment::class, 'ticket_id', 'id');
//     }
//     public function user()
//     {
//         return $this->belongsTo(User::class, 'user_id', 'id');
//     }
//     public function review()
// {
//     return $this->hasOne(TicketReview::class, 'ticket_id', 'id');
// }

// }
class Tickets extends Model
{
    // Batas respons tiket Open (24/7), dihitung dari created_at
    public const RESPONSE_SLA_HOURS = 2;

    protected $table = 'ticket_tables';
    public $incrementing = false;
    protected $connection = 'mysql';
    protected $keyType = 'string';
    protected $fillable = [
        'id',
        'ticket_number',
        'request_uuid',
        'user_id',
        'queue_number',
        'queue_date',
        'title',
        'category',
        'remark',
        'sub_category',
        'description',
        'status',
        'store_id',
        'attachment_folder',
        'attachment_url',
        'executor_id',
        'last_overdue_reminder_at',
        'estimation_to',
        'sla_due_at',
        'response_overdue_at',
        'priority',
        'progressed_at',
        'notes_executor',
        'finished',
        'estimation',
        'duration_type',
        'duration_value',
    ];
    protected $casts = [
    'estimation' => 'datetime',
    'estimation_to' => 'datetime',
    'sla_due_at' => 'datetime',
    'response_overdue_at' => 'datetime',
    'progressed_at' => 'datetime',
    'finished'   => 'datetime',
    'last_overdue_reminder_at'   => 'datetime',
    'created_at'   => 'datetime',
    'queue_date'   => 'date',
];
    protected static function booted()
    {
        static::creating(function ($model) {
            $model->id ??= (string) Str::uuid();
            $model->ticket_number ??= self::nextTicketNumber();
        });
    }

    // Nomor berikutnya bulan ini, contoh bdtix-2026-12-0001. Penambahannya atomik di MySQL,
    // dan ikut batal bila transaksi pembuatan tiket di-rollback.
    public static function nextTicketNumber(): string
    {
        $period     = now()->format('Y-m');
        $connection = DB::connection((new self)->getConnectionName());

        $connection->insert(
            'INSERT INTO ticket_sequences (period, last_number) VALUES (?, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)',
            [$period]
        );

        $number = $connection->selectOne('SELECT LAST_INSERT_ID() AS number', [], false)->number;

        return sprintf('bdtix-%s-%04d', $period, $number);
    }
    // Hash pendek yang dipakai di URL tiket
    public function scopeWhereHash($query, string $hash)
    {
        return $query->whereRaw(
            'SUBSTRING(SHA2(CONCAT(id, ?), 256), 1, 8) = ?',
            [config('app.key'), $hash]
        );
    }

    public function scopeResponseOverdue($query)
    {
        return $query->where('status', 'Open')
            ->where('created_at', '<=', now()->subHours(self::RESPONSE_SLA_HOURS));
    }

    public function getIsResponseOverdueAttribute(): bool
    {
        return $this->status === 'Open'
            && $this->created_at?->lte(now()->subHours(self::RESPONSE_SLA_HOURS));
    }

    // Tabel masih punya kolom lama 'executor' yang selalu kosong dan menutupi relasi bernama sama.
    // Tanpa accessor ini $ticket->executor bernilai null walau executor_id terisi.
    public function getExecutorAttribute()
    {
        return $this->getRelationValue('executor');
    }

    public function executor()
    {
        return $this->belongsTo(User::class, 'executor_id', 'id');
    }
    public function attachments()
    {
        return $this->hasMany(Ticketattachments::class, 'ticket_id', 'id');
    }
    public function executorAttachments()
    {
        return $this->hasMany(TicketExecutorAttachment::class, 'ticket_id', 'id');
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    public function review()
{
    return $this->hasOne(TicketReview::class, 'ticket_id', 'id');
}
    public function store()
{
    return $this->belongsTo(Store::class, 'store_id', 'id');
}

}
