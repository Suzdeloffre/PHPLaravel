<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class Event extends Model
{
    use HasFactory;

    public const TYPE_ONE_SHOT   = 'one_shot';
    public const TYPE_CAMPAIGN   = 'campaign';
    public const TYPE_REGULAR    = 'regular';
    public const TYPE_CONVENTION = 'convention';
    public const TYPES = [
        self::TYPE_ONE_SHOT   => 'Partie ponctuelle',
        self::TYPE_CAMPAIGN   => 'Campagne',
        self::TYPE_REGULAR    => 'Rencontre régulière',
        self::TYPE_CONVENTION => 'Salon / grand évènement',
    ];

    public const MODE_AUTO   = 'auto';
    public const MODE_MANUAL = 'manual';

    public const STATUS_OPEN      = 'open';
    public const STATUS_CANCELLED = 'cancelled';

    public const FREQ_WEEKLY       = 'weekly';        // chaque semaine
    public const FREQ_BIWEEKLY     = 'biweekly';      // toutes les 2 semaines
    public const FREQ_MONTHLY_NTH  = 'monthly_nth';   // le Ne <jour> du mois, déduit de la 1re date
    public const FREQ_MONTHLY_LAST = 'monthly_last';  // le dernier <jour> du mois
    public const MAX_OCCURRENCES   = 52;

    public const SCOPE_ONE    = 'one';
    public const SCOPE_SERIES = 'series';

    public const FREE_WITHDRAWAL_DAYS = 2;

    protected $fillable = [
        'user_id', 'game_id', 'game_label', 'series_id', 'title', 'description', 'type',
        'city', 'address', 'acceptance_mode', 'min_players', 'max_players', 'status',
        'registrations_closed',
    ];

    protected function casts(): array
    {
        return [
            'min_players' => 'integer',
            'max_players' => 'integer',
            'registrations_closed' => 'boolean',
        ];
    }

    // ---- Relations -------------------------------------------------------

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /** Toutes les dates de la même série (elle-même comprise). */
    public function seriesSiblings(): HasMany
    {
        return $this->hasMany(Event::class, 'series_id', 'series_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(EventSession::class)->orderBy('starts_at');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest();
    }

    /** Inscrits qui comptent, pour la liste visible. */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'registrations')
            ->wherePivotIn('status', Registration::COUNTED_STATUSES)
            ->withTimestamps();
    }

    // ---- Scopes ----------------------------------------------------------

    /** Évènements dont la dernière séance n'est pas terminée. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereHas('sessions', fn (Builder $q) => $q
            ->where('ends_at', '>=', now())
            ->orWhere(fn (Builder $q) => $q->whereNull('ends_at')->where('starts_at', '>=', now())));
    }

    // ---- Règles métier (§3.2) --------------------------------------------

    public function gameName(): ?string
    {
        return $this->game?->name ?? $this->game_label;
    }

    public function startsAt(): ?Carbon
    {
        if (($this->attributes['sessions_min_starts_at'] ?? null) !== null) {
            return Carbon::parse($this->attributes['sessions_min_starts_at']);
        }

        return $this->sessions->first()?->starts_at;
    }

    public function endsAt(): ?Carbon
    {
        $last = $this->sessions->last();

        return $last ? ($last->ends_at ?? $last->starts_at) : null;
    }

    public function isPast(): bool
    {
        $end = $this->endsAt();

        return $end !== null && $end->lt(now());
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isConvention(): bool
    {
        return $this->type === self::TYPE_CONVENTION;
    }

    public function isInSeries(): bool
    {
        return $this->series_id !== null;
    }

    public function participantsCount(): int
    {
        if (array_key_exists('participants_count', $this->attributes)) {
            return (int) $this->attributes['participants_count'];
        }

        if ($this->relationLoaded('registrations')) {
            return $this->registrations->whereIn('status', Registration::COUNTED_STATUSES)->count();
        }

        return $this->registrations()->whereIn('status', Registration::COUNTED_STATUSES)->count();
    }

    public function isFull(): bool
    {
        return $this->max_players !== null && $this->participantsCount() >= $this->max_players;
    }

    public function isBelowMinimum(): bool
    {
        return $this->min_players !== null
            && ! $this->isPast()
            && ! $this->isCancelled()
            && $this->participantsCount() < $this->min_players;
    }

    public function registrationsOpen(): bool
    {
        $start = $this->startsAt();

        return ! $this->isConvention()
            && ! $this->isCancelled()
            && ! $this->registrations_closed
            && ! $this->isFull()
            && $start !== null
            && now()->lt($start);
    }

    /** Aucune ligne pour cet évènement, sauf une ligne « withdrawn » (réinscription permise). */
    public function canRegister(User $user): bool
    {
        if (! $this->registrationsOpen() || $user->id === $this->user_id) {
            return false;
        }

        return ! $this->registrations()
            ->where('user_id', $user->id)
            ->where('status', '!=', Registration::STATUS_WITHDRAWN)
            ->exists();
    }

    public function allowsFreeWithdrawal(): bool
    {
        $start = $this->startsAt();

        return $start !== null && now()->lt($start->copy()->subDays(self::FREE_WITHDRAWAL_DAYS));
    }

    public function hasActiveRegistrations(): bool
    {
        return $this->registrations()->whereIn('status', Registration::ACTIVE_STATUSES)->exists();
    }

    /** Adresse et participants : l'hôte ou un inscrit compté. */
    public function isVisibleDetailsFor(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->id === $this->user_id) {
            return true;
        }

        return $this->registrations()
            ->where('user_id', $user->id)
            ->whereIn('status', Registration::COUNTED_STATUSES)
            ->exists();
    }

    // ---- Séries (§3.3, §6.6) ---------------------------------------------

    /**
     * Liste des dates d'une série, sans rien écrire en base.
     *
     * @return Carbon[]
     */
    public static function generateSeries(CarbonInterface $first, CarbonInterface $until, string $frequency): array
    {
        $first = Carbon::instance($first);
        $until = Carbon::instance($until)->copy()->endOfDay();   // la date limite est incluse
        $dates = [];

        if (in_array($frequency, [self::FREQ_WEEKLY, self::FREQ_BIWEEKLY], true)) {
            $step = $frequency === self::FREQ_WEEKLY ? 1 : 2;
            for ($date = $first->copy(); $date->lte($until) && count($dates) < self::MAX_OCCURRENCES; $date = $date->copy()->addWeeks($step)) {
                $dates[] = $date;
            }

            return $dates;
        }

        if (! in_array($frequency, [self::FREQ_MONTHLY_NTH, self::FREQ_MONTHLY_LAST], true)) {
            throw new InvalidArgumentException("Fréquence inconnue : {$frequency}");
        }

        $n = intdiv($first->day - 1, 7) + 1;
        $month = $first->copy()->startOfMonth();

        while ($month->lte($until) && count($dates) < self::MAX_OCCURRENCES) {
            $date = $frequency === self::FREQ_MONTHLY_NTH
                ? $month->copy()->nthOfMonth($n, $first->dayOfWeek)   // false si ce jour n'existe pas : mois sauté
                : $month->copy()->lastOfMonth($first->dayOfWeek);

            if ($date !== false) {
                $date->setTimeFrom($first);
                if ($date->gt($until)) {
                    break;
                }
                if ($date->gte($first)) {
                    $dates[] = $date;
                }
            }

            $month->addMonthNoOverflow();
        }

        return $dates;
    }

    /** Dates visées par une modification : celle-ci, ou les dates à venir et non annulées de la série. */
    public function targetsFor(string $scope): Collection
    {
        if ($scope === self::SCOPE_ONE || ! $this->isInSeries()) {
            return collect([$this]);
        }

        return $this->seriesSiblings()->with('sessions')->get()
            ->reject(fn (Event $e) => $e->isPast() || $e->isCancelled());
    }
}
