@extends('layouts.front')

@section('title', 'SolarBot — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container">
            <span class="ss-section-kicker">Votre guide énergétique</span>
            <h1 class="ss-section-title">SolarBot</h1>
            <p class="ss-section-copy mb-0">Posez vos questions sur SolarShare, les équipements renouvelables et les économies d’énergie.</p>
        </div>
    </section>

    <section class="ss-section pt-0">
        <div class="container">
            <div class="row g-4 align-items-start">
                <div class="col-lg-7">
                    <section class="ss-solarbot-panel" data-solarbot
                        data-chat-url="{{ route('assistant.chat') }}"
                        data-clear-url="{{ route('assistant.clear') }}"
                        data-csrf="{{ csrf_token() }}"
                        aria-labelledby="solarbot-chat-title">
                        <header class="ss-solarbot-header">
                            <span class="ss-assistant-orb" aria-hidden="true">✳</span>
                            <div>
                                <h2 id="solarbot-chat-title">Discutez avec SolarBot</h2>
                                <p>Les réponses IA sont indicatives. Les annonces proviennent du catalogue SolarShare.</p>
                            </div>
                            <button class="btn btn-outline-secondary btn-sm ms-auto" type="button" data-solarbot-clear>Effacer</button>
                        </header>

                        <div class="ss-solarbot-messages" data-solarbot-messages role="log" aria-live="polite" aria-relevant="additions text">
                            @forelse ($conversation as $entry)
                                <article class="ss-solarbot-message {{ ($entry['role'] ?? '') === 'user' ? 'ss-solarbot-user' : 'ss-solarbot-assistant' }}">
                                    <span class="ss-solarbot-sender">{{ ($entry['role'] ?? '') === 'user' ? 'Vous' : 'SolarBot' }}</span>
                                    <p>{{ $entry['text'] ?? '' }}</p>
                                    @if (($entry['role'] ?? '') !== 'user')
                                        <span class="ss-solarbot-source">{{ match ($entry['source'] ?? null) {
                                            'gemini' => 'Gemini AI',
                                            'laravel' => 'Assistant Laravel',
                                            default => 'Source non enregistrée',
                                        } }}</span>
                                    @endif
                                </article>
                            @empty
                                <article class="ss-solarbot-message ss-solarbot-assistant">
                                    <span class="ss-solarbot-sender">SolarBot</span>
                                    <p>Bonjour ! Je peux vous aider à explorer les équipements, comprendre le fonctionnement de SolarShare ou estimer une puissance solaire.</p>
                                    <span class="ss-solarbot-source">Assistant Laravel</span>
                                </article>
                            @endforelse
                        </div>

                        <div class="ss-solarbot-prompts" aria-label="Questions suggérées">
                            <button type="button" class="btn btn-outline-success btn-sm" data-solarbot-prompt="Je cherche un panneau solaire pour une petite maison.">Trouver un panneau solaire</button>
                            <button type="button" class="btn btn-outline-success btn-sm" data-solarbot-prompt="Comment réserver un équipement sur SolarShare ?">Comment réserver ?</button>
                        </div>

                        <form class="ss-solarbot-compose" data-solarbot-form>
                            <label class="visually-hidden" for="solarbot-message">Votre message à SolarBot</label>
                            <textarea class="form-control" id="solarbot-message" name="message" rows="2" maxlength="2000" required placeholder="Écrivez votre question…"></textarea>
                            <button class="btn btn-primary ss-button" type="submit" data-solarbot-send>Envoyer</button>
                        </form>
                        <p class="ss-solarbot-status small mb-0" data-solarbot-status role="status"></p>
                    </section>
                </div>

                <div class="col-lg-5">
                    <section class="ss-solarbot-tool-panel mb-4" aria-labelledby="energy-calculator-title">
                        <span class="ss-section-kicker">Estimation indicative</span>
                        <h2 id="energy-calculator-title">Calculateur de puissance</h2>
                        <p>Le calcul est effectué par SolarShare, sans transmettre vos données à l’IA.</p>
                        <form data-energy-calculator data-url="{{ route('assistant.calculate') }}" data-csrf="{{ csrf_token() }}">
                            <div class="mb-3">
                                <label class="form-label" for="daily-kwh">Consommation par jour (kWh)</label>
                                <input class="form-control" id="daily-kwh" name="daily_kwh" type="number" min="0.01" max="1000" step="0.01" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="sun-hours">Ensoleillement par jour (heures)</label>
                                <input class="form-control" id="sun-hours" name="sun_hours" type="number" min="0.1" max="24" step="0.1" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="efficiency-percent">Rendement estimé (%)</label>
                                <input class="form-control" id="efficiency-percent" name="efficiency_percent" type="number" min="1" max="100" step="1" value="80" required>
                            </div>
                            <button class="btn btn-primary ss-button" type="submit">Calculer la puissance</button>
                        </form>
                        <div class="ss-energy-result mt-3" data-energy-result data-source-label aria-live="polite"></div>
                    </section>
                    <div class="ss-empty-note">Les estimations sont simplifiées. Faites valider tout projet d’installation par un professionnel qualifié.</div>
                </div>
            </div>
        </div>
    </section>
@endsection
