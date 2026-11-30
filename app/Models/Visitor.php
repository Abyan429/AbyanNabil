<?php

namespace App\Models;

use App\Enums\VisitorStatus;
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
    'visit_number', 'full_name', 'company', 'phone', 'email', 'purpose_id',
    'host_name', 'host_user_id', 'scheduled_at', 'checked_in_at', 'checked_out_at',
    'status', 'photo_path', 'signature_path', 'notes', 'created_by',
])]
class Visitor extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => VisitorStatus::class,
            'scheduled_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function purpose(): BelongsTo
    {
        return $this->belongsTo(VisitorPurpose::class, 'purpose_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pass(): HasOne
    {
        return $this->hasOne(VisitorPass::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VisitorLog::class);
    }

    public function durationInMinutes(): ?int
    {
        if ($this->checked_in_at === null || $this->checked_out_at === null) {
            return null;
        }

        return (int) $this->checked_in_at->diffInMinutes($this->checked_out_at);
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('status', VisitorStatus::CheckedIn->value);
    }

    #[Scope]
    protected function today(Builder $query): Builder
    {
        return $query->whereDate('scheduled_at', today());
    }
}
