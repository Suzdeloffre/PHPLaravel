@php
    $isEdit = isset($event);
    $firstSession = $isEdit ? $event->sessions->first() : null;
    $defaultStart = $firstSession?->starts_at?->format('Y-m-d\TH:i') ?? '';
    $defaultEnd = $firstSession?->ends_at?->format('Y-m-d\TH:i') ?? '';
    $selectedType = $isEdit ? $event->type : old('type', \App\Models\Event::TYPE_ONE_SHOT);
@endphp

<fieldset>
    <legend>Informations générales</legend>

    <p>
        <label for="title">Titre</label><br>
        <input type="text" id="title" name="title" value="{{ old('title', $event->title ?? '') }}" required maxlength="100">
        <x-form-error field="title" />
    </p>

    @if ($isEdit)
        <p>
            <strong>Type :</strong> {{ \App\Models\Event::TYPES[$event->type] ?? $event->type }}
            <small>(non modifiable après création)</small>
        </p>
    @else
        <p>
            <label for="type">Type d'évènement</label><br>
            <select id="type" name="type" required>
                @foreach (\App\Models\Event::TYPES as $typeKey => $typeLabel)
                    <option value="{{ $typeKey }}" @selected($selectedType === $typeKey)>
                        {{ $typeLabel }}
                    </option>
                @endforeach
            </select>
            <x-form-error field="type" />
        </p>
    @endif

    <p>
        <label for="description">Description</label><br>
        <textarea id="description" name="description" rows="5" cols="60" required maxlength="5000">{{ old('description', $event->description ?? '') }}</textarea>
        <x-form-error field="description" />
    </p>
</fieldset>

<fieldset>
    <legend>Jeu (facultatif)</legend>

    <p>
        <label for="game_id">Jeu dans la liste</label><br>
        <select id="game_id" name="game_id">
            <option value="">— Aucun ou autre jeu —</option>
            @foreach ($games as $game)
                <option value="{{ $game->id }}" @selected((string) old('game_id', $event->game_id ?? '') === (string) $game->id)>
                    {{ $game->name }}
                </option>
            @endforeach
        </select>
        <x-form-error field="game_id" />
    </p>

    <p>
        <label for="game_label">Ou noter un autre jeu (laisser la liste vide ci-dessus)</label><br>
        <input type="text" id="game_label" name="game_label" value="{{ old('game_label', $event->game_label ?? '') }}" maxlength="100">
        <x-form-error field="game_label" />
    </p>

    <p>
        <label>
            <input type="checkbox" name="request_game" value="1" @checked(old('request_game'))>
            Demander l'ajout de ce jeu à la liste officielle
        </label>
    </p>
</fieldset>

<fieldset>
    <legend>Lieu</legend>

    <p>
        <label for="city">Ville</label><br>
        <input type="text" id="city" name="city" value="{{ old('city', $event->city ?? '') }}" required maxlength="100">
        <x-form-error field="city" />
    </p>

    <p>
        <label for="address">Adresse exacte (visible uniquement par vous et les inscrits acceptés)</label><br>
        <input type="text" id="address" name="address" value="{{ old('address', $event->address ?? '') }}" maxlength="255">
        <x-form-error field="address" />
    </p>
</fieldset>

@if (! $isEdit || ! $event->isConvention())
    <fieldset>
        <legend>Inscriptions (sauf salon)</legend>

        <p>
            <label for="acceptance_mode">Mode d'acceptation</label><br>
            <select id="acceptance_mode" name="acceptance_mode">
                <option value="{{ \App\Models\Event::MODE_AUTO }}" @selected(old('acceptance_mode', $event->acceptance_mode ?? \App\Models\Event::MODE_AUTO) === \App\Models\Event::MODE_AUTO)>
                    Acceptation automatique (premier arrivé, premier servi)
                </option>
                <option value="{{ \App\Models\Event::MODE_MANUAL }}" @selected(old('acceptance_mode', $event->acceptance_mode ?? '') === \App\Models\Event::MODE_MANUAL)>
                    Validation manuelle par l'hôte
                </option>
            </select>
            <x-form-error field="acceptance_mode" />
        </p>

        <p>
            <label for="min_players">Nombre minimum de joueurs</label><br>
            <input type="number" id="min_players" name="min_players" min="1" max="100" value="{{ old('min_players', $event->min_players ?? 2) }}">
            <x-form-error field="min_players" />
        </p>

        <p>
            <label for="max_players">Nombre maximum de joueurs</label><br>
            <input type="number" id="max_players" name="max_players" min="1" max="100" value="{{ old('max_players', $event->max_players ?? 6) }}">
            <x-form-error field="max_players" />
        </p>
    </fieldset>
@endif

@if (! $isEdit || $event->type !== \App\Models\Event::TYPE_CAMPAIGN)
    <fieldset>
        <legend>{{ $isEdit ? 'Date et heure' : 'Première séance' }}</legend>

        <p>
            <label for="starts_at">Début</label><br>
            <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', $defaultStart) }}" @required(! $isEdit)>
            <x-form-error field="starts_at" />
        </p>

        <p>
            <label for="ends_at">Fin (facultatif)</label><br>
            <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', $defaultEnd) }}">
            <x-form-error field="ends_at" />
        </p>
    </fieldset>
@endif
