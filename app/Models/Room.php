<?php

namespace App\Models;

use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'room_number', 'room_type_id', 'floor', 'capacity', 'price_per_night',
    'description', 'status',
])]
class Room extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => RoomStatus::class,
            'capacity' => 'integer',
            'floor' => 'integer',
            'price_per_night' => 'decimal:2',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(RoomType::class, 'room_type_id');
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(RoomFacility::class, 'room_facility_room', 'room_id', 'room_facility_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(RoomImage::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    #[Scope]
    protected function available(Builder $query): Builder
    {
        return $query->where('status', RoomStatus::Available->value);
    }
}
