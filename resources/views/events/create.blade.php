<x-layout>
    <x-slot:title>Créer un évènement — Rencontres jeux</x-slot:title>

    <h1>Créer un évènement</h1>

    <form method="POST" action="{{ route('events.store') }}" class="card">
        @csrf

        @include('events._form', ['games' => $games])

        <fieldset>
            <legend>Série (uniquement pour une rencontre régulière)</legend>

            <p>
                <label>
                    <input type="checkbox" name="generate_series" value="1" @checked(old('generate_series'))>
                    Créer toute la série (jusqu'à {{ \App\Models\Event::MAX_OCCURRENCES }} dates)
                </label>
            </p>

            <p>
                <label for="frequency">Fréquence</label><br>
                <select id="frequency" name="frequency">
                    @foreach ($frequencies as $freqKey => $freqLabel)
                        <option value="{{ $freqKey }}" @selected(old('frequency', \App\Models\Event::FREQ_WEEKLY) === $freqKey)>
                            {{ $freqLabel }}
                        </option>
                    @endforeach
                </select>
                <x-form-error field="frequency" />
            </p>

            <p>
                <label for="until">Jusqu'au</label><br>
                <input type="date" id="until" name="until" value="{{ old('until') }}">
                <x-form-error field="until" />
            </p>

            <p>
                <button type="submit" formaction="{{ route('events.preview') }}">Aperçu des dates de la série</button>
            </p>
        </fieldset>

        <p>
            <button type="submit">Créer l'évènement</button>
            <a href="{{ route('events.index') }}">Annuler</a>
        </p>
    </form>

    @if (session('preview'))
        <section class="card">
            <h2>Aperçu de la série ({{ count(session('preview')) }} dates)</h2>
            <ul>
                @foreach (session('preview') as $previewDate)
                    <li>{{ \Illuminate\Support\Carbon::parse($previewDate)->translatedFormat('l j F Y à H\hi') }}</li>
                @endforeach
            </ul>
            <p>Vérifiez les dates ci-dessus puis cliquez sur « Créer l'évènement ».</p>
        </section>
    @endif
</x-layout>
