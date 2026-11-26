<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Database\Factories\RegulationAcceptanceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegulationAcceptance extends Model
{
    /** @use HasFactory<RegulationAcceptanceFactory> */
    use AppendOnly, HasFactory;

    protected $table = 'regulation_acceptances';

    protected $fillable = ['basecamp_id', 'reservation_id', 'reservation_detail_id', 'basecamp_regulation_id', 'accepted_at', 'recorded_by'];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
        ];
    }

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class, 'basecamp_id');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function reservationDetail(): BelongsTo
    {
        return $this->belongsTo(ReservationDetail::class, 'reservation_detail_id');
    }

    public function basecampRegulation(): BelongsTo
    {
        return $this->belongsTo(BasecampRegulation::class, 'basecamp_regulation_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeForBasecamp(Builder $query, int $basecampId): Builder
    {
        return $query->where($this->qualifyColumn('basecamp_id'), $basecampId);
    }
}
