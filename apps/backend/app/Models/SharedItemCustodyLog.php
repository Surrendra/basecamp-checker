<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Database\Factories\SharedItemCustodyLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SharedItemCustodyLog extends Model
{
    /** @use HasFactory<SharedItemCustodyLogFactory> */
    use AppendOnly, HasFactory;

    protected $table = 'shared_item_custody_logs';

    protected $fillable = ['reservation_id', 'shared_item_assignment_id', 'from_reservation_detail_id', 'to_reservation_detail_id', 'transferred_by', 'transferred_at', 'reason'];

    protected function casts(): array
    {
        return [
            'transferred_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function sharedItemAssignment(): BelongsTo
    {
        return $this->belongsTo(SharedItemAssignment::class, 'shared_item_assignment_id');
    }

    public function fromParticipant(): BelongsTo
    {
        return $this->belongsTo(ReservationDetail::class, 'from_reservation_detail_id');
    }

    public function toParticipant(): BelongsTo
    {
        return $this->belongsTo(ReservationDetail::class, 'to_reservation_detail_id');
    }

    public function transferredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }
}
