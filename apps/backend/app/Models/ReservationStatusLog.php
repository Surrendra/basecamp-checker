<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Database\Factories\ReservationStatusLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationStatusLog extends Model
{
    /** @use HasFactory<ReservationStatusLogFactory> */
    use AppendOnly, HasFactory;

    protected $table = 'reservation_status_logs';

    protected $fillable = ['reservation_id', 'from_status', 'to_status', 'changed_by', 'reason', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
