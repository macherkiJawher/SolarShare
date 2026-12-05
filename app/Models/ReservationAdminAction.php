<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationAdminAction extends Model
{
    public const ACTION_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'reservation_id',
        'admin_id',
        'action',
        'reason',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
