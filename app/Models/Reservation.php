<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'reservation_number', 'hotel_guest_id', 'room_id', 'check_in_date', 'check_out_date',
    'nights', 'guest_count', 'total_amount', 'payment_status', 'status', 'notes', 'created_by',
])]
class Reservation extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'payment_status' => PaymentStatus::class,
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'nights' => 'integer',
            'guest_count' => 'integer',
            'total_amount' => 'decimal:2',
        ];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(HotelGuest::class, 'hotel_guest_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function additionalGuests(): HasMany
    {
        return $this->hasMany(ReservationGuest::class);
    }

    public function checkIn(): HasOne
    {
        return $this->hasOne(CheckIn::class);
    }

    public function checkOut(): HasOne
    {
        return $this->hasOne(CheckOut::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            ReservationStatus::CheckedOut->value,
            ReservationStatus::Cancelled->value,
        ]);
    }

    #[Scope]
    protected function occupying(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ReservationStatus::Confirmed->value,
            ReservationStatus::CheckedIn->value,
        ]);
    }
}
