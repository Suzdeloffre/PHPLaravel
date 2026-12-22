<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Game;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /** Date de la première séance, donnée par startingAt() (sinon tirée au hasard). */
    protected ?CarbonInterface $firstStart = null;

    // Textes français courts (realText() de Faker charge un corpus de 40 Mo par instance).
    private const TITLES = [
        'Soirée découverte', 'Partie entre amis', 'Initiation pour débutants', 'Après-midi jeux',
        'Session du vendredi', 'Grande partie du week-end', 'Soirée stratégie', 'Aventure en terre inconnue',
    ];

    private const SENTENCES = [
        'Débutants bienvenus, les règles sont expliquées au début.',
        'Pensez à apporter de quoi grignoter.',
        'La partie dure environ trois heures.',
        'Les personnages sont prétirés, pas besoin de préparer quoi que ce soit.',
        'Ambiance détendue, on joue pour le plaisir.',
        'Le matériel est fourni sur place.',
        'Merci de prévenir en cas d\'absence.',
        'On pourra enchaîner sur une deuxième partie si le temps le permet.',
    ];

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'game_id' => fn () => Game::query()->inRandomOrder()->value('id') ?? Game::factory(),
            'game_label' => null,
            'series_id' => null,
            'title' => fake()->randomElement(self::TITLES),
            'description' => implode(' ', fake()->randomElements(self::SENTENCES, 3)),
            'type' => Event::TYPE_ONE_SHOT,
            'city' => fake()->randomElement(UserFactory::CITIES),
            'address' => fake()->streetAddress(),
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 3,
            'max_players' => 6,
            'status' => Event::STATUS_OPEN,
            'registrations_closed' => false,
        ];
    }

    /**
     * Après création, crée les séances selon le type, sauf si des séances ont été données (has()).
     * Surcharge plutôt que configure() : la closure de configure() resterait liée à la factory
     * d'origine et ne verrait pas la date fixée par startingAt().
     */
    protected function callAfterCreating(Collection $instances, ?Model $parent = null)
    {
        $instances->each(fn (Event $event) => $this->createSessions($event));

        parent::callAfterCreating($instances, $parent);
    }

    private function createSessions(Event $event): void
    {
        if ($event->sessions()->exists()) {
            return;
        }

        $start = Carbon::instance($this->firstStart ?? now()->addDays(fake()->numberBetween(5, 40))->setTime(19, 0));

        $sessions = match ($event->type) {
            Event::TYPE_CAMPAIGN => collect(range(0, 3))->map(fn (int $i) => [
                'starts_at' => $start->copy()->addWeeks($i),
                'ends_at' => $start->copy()->addWeeks($i)->addHours(4),
            ])->all(),
            Event::TYPE_CONVENTION => [['starts_at' => $start, 'ends_at' => $start->copy()->addDays(1)->setTime(18, 0)]],
            Event::TYPE_REGULAR => [['starts_at' => $start, 'ends_at' => $start->copy()->addHours(3)]],
            default => [['starts_at' => $start, 'ends_at' => $start->copy()->addHours(4)]],
        };

        $event->sessions()->createMany($sessions);
        $event->unsetRelation('sessions');
    }

    protected function newInstance(array $arguments = []): static
    {
        $factory = parent::newInstance($arguments);
        $factory->firstStart = $this->firstStart;

        return $factory;
    }

    public function startingAt(CarbonInterface $date): static
    {
        $factory = $this->newInstance();
        $factory->firstStart = $date;

        return $factory;
    }

    public function oneShot(): static
    {
        return $this->state(['type' => Event::TYPE_ONE_SHOT]);
    }

    public function campaign(): static
    {
        return $this->state(['type' => Event::TYPE_CAMPAIGN, 'min_players' => 3, 'max_players' => 5]);
    }

    public function regular(): static
    {
        return $this->state(['type' => Event::TYPE_REGULAR, 'min_players' => null, 'max_players' => 12]);
    }

    public function convention(): static
    {
        return $this->state([
            'type' => Event::TYPE_CONVENTION,
            'acceptance_mode' => null,
            'min_players' => null,
            'max_players' => null,
        ]);
    }

    public function manual(): static
    {
        return $this->state(['acceptance_mode' => Event::MODE_MANUAL]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => Event::STATUS_CANCELLED]);
    }
}
