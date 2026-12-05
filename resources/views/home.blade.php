@extends('layouts.front')

@section('title', 'SolarShare — L’énergie en partage')

@section('content')
    <section class="ss-hero">
        <div class="container">
            <div class="row align-items-center gy-5">
                <div class="col-lg-6">
                    <span class="ss-eyebrow"><span class="ss-eyebrow-dot"></span> Une énergie plus accessible, ensemble</span>
                    <h1 class="ss-hero-title">L’énergie durable<br>se <span>partage.</span></h1>
                    <p class="ss-hero-copy">SolarShare rapproche les personnes et les équipements énergétiques pour faire avancer la transition, à l’échelle de votre quartier.</p>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a class="btn btn-primary btn-lg ss-button" href="{{ route('equipment.index') }}">Explorer les équipements <span aria-hidden="true">→</span></a>
                        @guest
                            <a class="btn btn-outline-success btn-lg ss-button-outline" href="{{ route('register') }}">Rejoindre SolarShare</a>
                        @else
                            <a class="btn btn-outline-success btn-lg ss-button-outline" href="{{ route('home') }}">Mon espace</a>
                        @endguest
                    </div>
                    <div class="ss-hero-proof mt-4">
                        <span class="ss-proof-icon" aria-hidden="true">✓</span>
                        <span>Une communauté locale. Des ressources mieux utilisées.</span>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="ss-hero-art" aria-label="Illustration d’équipements solaires partagés">
                        <div class="ss-sun-orbit ss-orbit-one"></div>
                        <div class="ss-sun-orbit ss-orbit-two"></div>
                        <div class="ss-sun-disc"></div>
                        <div class="ss-solar-panel" aria-hidden="true">
                            <div class="ss-panel-grid"></div>
                            <div class="ss-panel-leg"></div>
                        </div>
                        <div class="ss-art-leaf ss-art-leaf-one" aria-hidden="true">✦</div>
                        <div class="ss-art-leaf ss-art-leaf-two" aria-hidden="true">✧</div>
                        <div class="ss-art-caption">
                            <span class="ss-art-caption-icon" aria-hidden="true">↗</span>
                            <span><strong>Partager, c’est produire plus</strong><small>Une énergie utile à tous</small></span>
                        </div>
                        <span class="ss-art-spark ss-spark-one" aria-hidden="true">✳</span>
                        <span class="ss-art-spark ss-spark-two" aria-hidden="true">✦</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="ss-section ss-intro-section">
        <div class="container">
            <div class="row align-items-end gy-3 mb-5">
                <div class="col-lg-7">
                    <span class="ss-section-kicker">Notre ambition</span>
                    <h2 class="ss-section-title">La transition énergétique<br class="d-none d-md-block"> commence près de chez vous.</h2>
                </div>
                <div class="col-lg-5">
                    <p class="ss-section-copy mb-0">Les équipements renouvelables sont parfois coûteux ou peu utilisés. SolarShare facilite leur partage pour rendre l’énergie propre plus accessible et mieux valoriser les ressources existantes.</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <article class="ss-value-card">
                        <span class="ss-value-icon ss-icon-green" aria-hidden="true">◎</span>
                        <h3>À l’échelle locale</h3>
                        <p>Favorisez les échanges de proximité et les liens entre membres de votre communauté.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="ss-value-card">
                        <span class="ss-value-icon ss-icon-sand" aria-hidden="true">↗</span>
                        <h3>Des ressources partagées</h3>
                        <p>Donnez davantage d’usage aux équipements énergétiques déjà disponibles.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="ss-value-card">
                        <span class="ss-value-icon ss-icon-blue" aria-hidden="true">✳</span>
                        <h3>Un impact collectif</h3>
                        <p>Contribuez, à votre rythme, à un modèle énergétique plus sobre et durable.</p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="ss-section ss-category-section">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
                <div>
                    <span class="ss-section-kicker">Le catalogue</span>
                    <h2 class="ss-section-title mb-0">Des solutions pour vos projets</h2>
                </div>
                <a class="ss-text-link" href="{{ route('equipment.index') }}">Voir le catalogue <span aria-hidden="true">→</span></a>
            </div>
            <div class="row g-3">
                <div class="col-6 col-lg-3"><a class="ss-category-card" href="{{ route('equipment.index') }}"><span class="ss-category-symbol ss-category-sun" aria-hidden="true">☼</span><strong>Panneaux solaires</strong><small>Produire de l’énergie</small></a></div>
                <div class="col-6 col-lg-3"><a class="ss-category-card" href="{{ route('equipment.index') }}"><span class="ss-category-symbol ss-category-battery" aria-hidden="true">▰</span><strong>Batteries</strong><small>Stocker et alimenter</small></a></div>
                <div class="col-6 col-lg-3"><a class="ss-category-card" href="{{ route('equipment.index') }}"><span class="ss-category-symbol ss-category-wind" aria-hidden="true">✣</span><strong>Éoliennes</strong><small>Valoriser le vent</small></a></div>
                <div class="col-6 col-lg-3"><a class="ss-category-card" href="{{ route('equipment.index') }}"><span class="ss-category-symbol ss-category-tools" aria-hidden="true">⌁</span><strong>Accessoires</strong><small>Compléter votre installation</small></a></div>
            </div>
        </div>
    </section>

    <section class="ss-section ss-steps-section">
        <div class="container">
            <div class="text-center mx-auto ss-steps-heading">
                <span class="ss-section-kicker">Simple comme le partage</span>
                <h2 class="ss-section-title">Comment ça marche ?</h2>
                <p class="ss-section-copy">Trois étapes pour faire circuler les ressources énergétiques dans votre communauté.</p>
            </div>
            <div class="row g-4 mt-3">
                <div class="col-md-4">
                    <article class="ss-step-card">
                        <span class="ss-step-number">01</span>
                        <div class="ss-step-line"></div>
                        <h3>Rejoignez la communauté</h3>
                        <p>Créez votre compte et découvrez les équipements proposés autour de vous.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="ss-step-card">
                        <span class="ss-step-number">02</span>
                        <div class="ss-step-line"></div>
                        <h3>Trouvez la bonne solution</h3>
                        <p>Explorez le catalogue et choisissez un équipement adapté à votre besoin.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="ss-step-card">
                        <span class="ss-step-number">03</span>
                        <div class="ss-step-line"></div>
                        <h3>Partagez l’énergie</h3>
                        <p>Organisez un échange de proximité et participez à une énergie plus collective.</p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="ss-cta-section">
        <div class="container">
            <div class="ss-cta-panel">
                <div>
                    <span class="ss-cta-kicker">Le futur se construit ensemble</span>
                    <h2>Faites partie du mouvement.</h2>
                    <p>Rejoignez SolarShare et contribuez à une énergie plus accessible, plus locale et mieux partagée.</p>
                </div>
                @guest
                    <a class="btn btn-light btn-lg ss-cta-button" href="{{ route('register') }}">Créer mon compte <span aria-hidden="true">→</span></a>
                @else
                    <a class="btn btn-light btn-lg ss-cta-button" href="{{ route('home') }}">Accéder à mon espace <span aria-hidden="true">→</span></a>
                @endguest
                <span class="ss-cta-decoration ss-cta-decoration-one" aria-hidden="true"></span>
                <span class="ss-cta-decoration ss-cta-decoration-two" aria-hidden="true"></span>
            </div>
        </div>
    </section>
@endsection
