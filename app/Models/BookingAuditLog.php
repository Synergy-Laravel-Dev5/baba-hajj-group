<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingAuditLog extends Model
{
    protected $fillable = [
        'booking_id',
        'user_id',
        'action',
        'summary',
        'changes',
        'ip_address',
    ];

    protected $casts = [
        'changes' => 'array',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(int $bookingId, string $action, ?string $summary = null, array $changes = []): ?self
    {
        try {
            return static::create([
                'booking_id' => $bookingId,
                'user_id'    => auth()->id(),
                'action'     => $action,
                'summary'    => $summary,
                'changes'    => !empty($changes) ? $changes : null,
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
