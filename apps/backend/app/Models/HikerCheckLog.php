<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Database\Factories\HikerCheckLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HikerCheckLog extends Model
{
    /** @use HasFactory<HikerCheckLogFactory> */
    use AppendOnly, HasFactory;

    protected $table = 'hiker_check_logs';

    protected $fillable = ['reservation_detail_id', 'event', 'group_operation_id', 'recorded_by', 'occurred_at', 'notes'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function reservationDetail(): BelongsTo
    {
        return $this->belongsTo(ReservationDetail::class, 'reservation_detail_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
