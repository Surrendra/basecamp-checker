<?php

namespace App\Models;

use Database\Factories\InspectionItemRecordFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InspectionItemRecord extends Model
{
    /** @use HasFactory<InspectionItemRecordFactory> */
    use HasFactory;

    protected $table = 'inspection_item_records';

    protected $fillable = ['basecamp_id', 'reservation_id', 'inspection_item_id', 'reservation_detail_id', 'ownership', 'unit', 'item_name', 'item_category', 'notes'];

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class, 'basecamp_id');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function inspectionItem(): BelongsTo
    {
        return $this->belongsTo(InspectionItem::class, 'inspection_item_id');
    }

    public function reservationDetail(): BelongsTo
    {
        return $this->belongsTo(ReservationDetail::class, 'reservation_detail_id');
    }

    public function inspectionDetails(): HasMany
    {
        return $this->hasMany(WasteInspectionDetail::class, 'inspection_item_record_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(SharedItemAssignment::class, 'inspection_item_record_id');
    }

    public function sharedAssignment(): HasOne
    {
        return $this->hasOne(SharedItemAssignment::class, 'inspection_item_record_id');
    }

    public function scopeForBasecamp(Builder $query, int $basecampId): Builder
    {
        return $query->where($this->qualifyColumn('basecamp_id'), $basecampId);
    }
}
