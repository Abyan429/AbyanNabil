<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id', 'full_name', 'identity_type', 'identity_number', 'phone', 'email',
    'address', 'nationality', 'emergency_contact_name', 'emergency_contact_phone',
    'guest_count', 'notes', 'id_document_path', 'created_by',
])]
class HotelGuest extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'hotel_guests';

    protected function casts(): array
    {
        return [
            'identity_number' => 'encrypted',
            'guest_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function checkOuts(): HasMany
    {
        return $this->hasMany(CheckOut::class);
    }
}
