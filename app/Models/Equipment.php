<?php

namespace App\Models;

use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Equipment extends Model
{
    public const CATEGORIES = [
        'Panneau solaire',
        'Batterie',
        'Éolienne',
        'Accessoire',
    ];

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_AVAILABLE = 'AVAILABLE';
    public const STATUS_UNAVAILABLE = 'UNAVAILABLE';
    public const STATUS_SUSPENDED = 'SUSPENDED';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING,
        self::STATUS_AVAILABLE,
        self::STATUS_UNAVAILABLE,
        self::STATUS_SUSPENDED,
    ];

    protected $table = 'equipments';

    protected $fillable = [
        'name',
        'description',
        'category',
        'brand',
        'power_watt',
        'daily_price',
        'location',
        'image',
        'status',
    ];

    /** @use HasFactory<EquipmentFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'power_watt' => 'integer',
            'daily_price' => 'decimal:2',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->image === null || ! Storage::disk('public')->exists($this->image)) {
            return asset('images/equipment-placeholder.svg');
        }

        return Storage::disk('public')->url($this->image);
    }
}
