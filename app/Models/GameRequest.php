<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUSES = [
        self::STATUS_PENDING  => 'En attente',
        self::STATUS_APPROVED => 'Ajouté',
        self::STATUS_REJECTED => 'Refusé',
    ];

    protected $fillable = ['user_id', 'name', 'status'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
