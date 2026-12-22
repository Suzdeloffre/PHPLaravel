<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    use HasFactory;

    public const STATUS_PENDING              = 'pending';
    public const STATUS_ACCEPTED             = 'accepted';
    public const STATUS_WITHDRAWAL_REQUESTED = 'withdrawal_requested';
    public const STATUS_REFUSED              = 'refused';
    public const STATUS_WITHDRAWN            = 'withdrawn';

    public const STATUSES = [
        self::STATUS_PENDING              => 'En attente',
        self::STATUS_ACCEPTED             => 'Accepté',
        self::STATUS_WITHDRAWAL_REQUESTED => 'Désinscription demandée',
        self::STATUS_REFUSED              => 'Refusé',
        self::STATUS_WITHDRAWN            => 'Désinscrit',
    ];

    // Les inscrits « actifs » sont exactement ceux qui comptent pour le maximum.
    public const COUNTED_STATUSES = [self::STATUS_ACCEPTED, self::STATUS_WITHDRAWAL_REQUESTED];
    public const ACTIVE_STATUSES  = self::COUNTED_STATUSES;

    protected $fillable = ['event_id', 'user_id', 'status'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
