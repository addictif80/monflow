<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MonFlow — Le streaming musical collaboratif</title>
    <meta name="description" content="Le streaming musical qui s'écoute à plusieurs : playlists collaboratives, profils publics, lecteur web et apps mobiles. Sans publicité, sans algorithme.">
    <meta name="theme-color" content="#05060d">
    <link rel="canonical" href="{{ rtrim(config('app.url'), '/') }}/">
    <meta property="og:type" content="website">
    <meta property="og:title" content="MonFlow — Plongez dans le sillon">
    <meta property="og:description" content="Le streaming musical qui s'écoute à plusieurs. Sans publicité, sans algorithme.">
    <meta property="og:url" content="{{ rtrim(config('app.url'), '/') }}/">
    <meta property="og:image" content="{{ rtrim(config('app.url'), '/') }}/icons/icon-512.png">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.json">
    <link rel="stylesheet" href="/css/landing.css?v={{ @filemtime(public_path('css/landing.css')) }}">
</head>
<body>
    <canvas id="stage" aria-hidden="true"></canvas>
    <div class="veil" aria-hidden="true"></div>

    <header class="nav" id="nav">
        <a href="/" class="brand" aria-label="MonFlow, accueil">
            <img src="/icons/icon-192.png" alt="" width="28" height="28">
            <span>MonFlow</span>
        </a>
        <nav class="nav-links" aria-label="Navigation principale">
            <a href="#fonctions">Fonctionnalités</a>
            @if($plans->isNotEmpty())<a href="#formules">Formules</a>@endif
            <a href="#faq">FAQ</a>
        </nav>
        <div class="nav-cta">
            <a href="/login" class="btn btn-ghost">Connexion</a>
            <a href="/register" class="btn btn-solid">Créer un compte</a>
        </div>
    </header>

    <main>
        {{-- ───────── Hero ───────── --}}
        <section class="hero" id="top">
            <div class="hero-copy">
                <p class="eyebrow reveal"><span class="dot"></span> Streaming musical collaboratif</p>
                <h1 class="reveal" style="--d:.08s">Plongez dans<br><em>le sillon.</em></h1>
                <p class="lead reveal" style="--d:.16s">
                    Le streaming musical qui s'écoute à plusieurs : construisez des playlists à plusieurs,
                    partagez vos goûts, découvrez ceux des autres. Sans publicité, sans algorithme.
                </p>
                <div class="hero-actions reveal" style="--d:.24s">
                    <a href="/register" class="btn btn-solid btn-lg">Commencer</a>
                    <button type="button" id="soundToggle" class="btn btn-glass btn-lg" aria-pressed="false" hidden>
                        <span class="eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                        <span data-label>Écouter le sillon</span>
                    </button>
                </div>
                <p class="hint reveal" style="--d:.32s">Un son généré dans votre navigateur, rien à télécharger. Le volume est modéré.</p>
            </div>
            <a href="#fonctions" class="scroll-cue" aria-label="Défiler vers les fonctionnalités">
                <span>Défiler pour plonger</span><i></i>
            </a>
        </section>

        {{-- ───────── Fonctionnalités ───────── --}}
        <section class="block" id="fonctions">
            <header class="block-head reveal">
                <p class="eyebrow">Ce qui nous distingue</p>
                <h2>La musique est meilleure<br>quand on la partage.</h2>
            </header>

            <div class="cards">
                <article class="card tilt reveal">
                    <div class="ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><path d="M12 3v2M21 12h-2"/></svg></div>
                    <h3>Des playlists à plusieurs</h3>
                    <p>Invitez des amis comme collaborateurs : chacun ajoute ses morceaux à la même playlist, qui se met à jour pour tout le monde.</p>
                </article>
                <article class="card tilt reveal" style="--d:.06s">
                    <div class="ico"><svg viewBox="0 0 24 24"><rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18.5h2"/></svg></div>
                    <h3>Partout avec vous</h3>
                    <p>Lecteur web intégré, et compatibilité avec de nombreuses applications mobiles : Symfonium, Ultrasonic, play:Sub, Amperfy… Android Auto et CarPlay via ces applications.</p>
                </article>
                <article class="card tilt reveal" style="--d:.12s">
                    <div class="ico"><svg viewBox="0 0 24 24"><path d="M4 7h11M4 12h11M4 17h7"/><path d="M19 15V6l-3 1"/><circle cx="17" cy="16" r="2"/></svg></div>
                    <h3>Une communauté, un profil</h3>
                    <p>Rendez vos playlists publiques, abonnez-vous à celles des autres membres et partagez votre profil avec un simple lien.</p>
                </article>
                <article class="card tilt reveal">
                    <div class="ico"><svg viewBox="0 0 24 24"><path d="M5 5h14M5 9h14M5 13h9M5 17h6"/></svg></div>
                    <h3>Paroles synchronisées</h3>
                    <p>Suivez les paroles pendant l'écoute dans le lecteur web, sans quitter la page.</p>
                </article>
                <article class="card tilt reveal" style="--d:.06s">
                    <div class="ico"><svg viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="12" rx="2"/><path d="M12 8v12M3 13h18M12 8c-2-4-6-3-5 0M12 8c2-4 6-3 5 0"/></svg></div>
                    <h3>Offrez de la musique</h3>
                    <p>Envoyez un abonnement en cadeau : le compte du destinataire est créé pour lui. Rechargez aussi votre portefeuille pour payer en un clic.</p>
                </article>
                <article class="card tilt reveal" style="--d:.12s">
                    <div class="ico"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/></svg></div>
                    <h3>Sans pub, sans algorithme</h3>
                    <p>Vous écoutez ce que vous et vos amis choisissez, pas ce qu'une recommandation automatique vous impose. Appareils, données et compte restent sous votre contrôle ; paiements sécurisés par Stripe.</p>
                </article>
            </div>
        </section>

        {{-- ───────── Comment ça marche ───────── --}}
        <section class="block" id="etapes">
            <header class="block-head reveal">
                <p class="eyebrow">Trois minutes, pas plus</p>
                <h2>Du clic à la première note.</h2>
            </header>
            <ol class="steps">
                <li class="step reveal"><span class="num">01</span><h3>Créez votre compte</h3><p>Une adresse email, un mot de passe, une confirmation. Votre accès est prêt automatiquement.</p></li>
                <li class="step reveal" style="--d:.08s"><span class="num">02</span><h3>Choisissez une formule</h3><p>Prépayez 1, 3, 6 ou 12 mois par carte, avec un éventuel code promo, ou utilisez votre portefeuille.</p></li>
                <li class="step reveal" style="--d:.16s"><span class="num">03</span><h3>Écoutez partout</h3><p>Ouvrez le lecteur web, ou saisissez les mêmes identifiants dans votre application mobile préférée, puis invitez vos amis.</p></li>
            </ol>
        </section>

        {{-- ───────── Formules ───────── --}}
        @if($plans->isNotEmpty())
        <section class="block" id="formules">
            <header class="block-head reveal">
                <p class="eyebrow">Formules</p>
                <h2>Simple et sans surprise.</h2>
            </header>
            <div class="plans {{ $plans->count() === 1 ? 'plans-one' : '' }}">
                @foreach($plans as $plan)
                    <article class="plan tilt reveal" style="--d:{{ min($loop->index, 3) * .07 }}s">
                        <h3>{{ $plan->name }}</h3>
                        @if($plan->description)<p class="plan-desc">{{ $plan->description }}</p>@endif
                        <p class="price">
                            <strong>{{ rtrim(rtrim(number_format((float) $plan->price, 2, ',', ' '), '0'), ',') }}&nbsp;&euro;</strong>
                            <span>/ {{ $plan->billing_label }}</span>
                        </p>
                        <ul>
                            <li>{{ $plan->max_devices }} appareil{{ $plan->max_devices > 1 ? 's' : '' }} simultané{{ $plan->max_devices > 1 ? 's' : '' }}</li>
                            <li>Lecteur web, paroles synchronisées</li>
                            <li>Playlists collaboratives et profil public</li>
                        </ul>
                        <a href="/register" class="btn btn-solid btn-block">Choisir cette formule</a>
                    </article>
                @endforeach
            </div>
            <p class="fineprint reveal">Vous choisissez la durée de prépaiement (1, 3, 6 ou 12 mois) lors de la souscription.</p>
        </section>
        @endif

        {{-- ───────── FAQ ───────── --}}
        <section class="block" id="faq">
            <header class="block-head reveal">
                <p class="eyebrow">Questions fréquentes</p>
                <h2>Tout ce qu'on nous demande.</h2>
            </header>
            <div class="faq reveal">
                <details>
                    <summary>Sur quoi puis-je écouter MonFlow ?</summary>
                    <p>Le lecteur web de MonFlow fonctionne dans n'importe quel navigateur. Pour le mobile, de nombreuses applications compatibles conviennent : Symfonium, Ultrasonic ou DSub sur Android (Android Auto compatible pour certaines), play:Sub ou Amperfy sur iOS (CarPlay compatible pour certaines).</p>
                </details>
                <details>
                    <summary>Comment fonctionnent les playlists collaboratives ?</summary>
                    <p>Depuis une de vos playlists, invitez un autre membre : il devient collaborateur et peut y ajouter ou retirer des morceaux. Vous pouvez aussi la rendre publique pour que d'autres membres s'y abonnent et la suivent.</p>
                </details>
                <details>
                    <summary>Que se passe-t-il si mon paiement échoue ?</summary>
                    <p>Vous êtes prévenu par email. Après {{ $suspendDays }} jours d'impayé, l'accès est suspendu, mais vos playlists et votre historique sont conservés. Un paiement réactive l'accès automatiquement, sans rien reconfigurer sur vos appareils. Sans régularisation, le compte est supprimé après {{ $deleteDays }} jours, et un avertissement vous est envoyé avant.</p>
                </details>
                <details>
                    <summary>Mes données sont-elles protégées ?</summary>
                    <p>Les paiements passent par Stripe : nous ne voyons jamais votre numéro de carte. Depuis votre espace, vous pouvez exporter l'ensemble de vos données ou supprimer votre compte à tout moment.</p>
                </details>
                <details>
                    <summary>Puis-je offrir un abonnement ?</summary>
                    <p>Oui. Indiquez l'email de la personne et payez : son compte est créé automatiquement avec l'abonnement offert.</p>
                </details>
                <details>
                    <summary>Comment contacter le support ?</summary>
                    <p>Depuis votre espace client, ouvrez un ticket : la conversation reste regroupée dans un seul fil, avec l'historique de vos échanges.</p>
                </details>
            </div>
        </section>

        {{-- ───────── Appel final ───────── --}}
        <section class="finale">
            <h2 class="reveal">Prêt à mettre le disque ?</h2>
            <p class="lead reveal" style="--d:.08s">Créez votre compte, la musique commence juste après.</p>
            <div class="hero-actions reveal" style="--d:.16s">
                <a href="/register" class="btn btn-solid btn-lg">Créer mon compte</a>
                <a href="/login" class="btn btn-glass btn-lg">J'ai déjà un compte</a>
            </div>
        </section>
    </main>

    <footer class="foot">
        <span>&copy; {{ date('Y') }} MonFlow</span>
        <span class="foot-links"><a href="/login">Connexion</a><a href="/register">Inscription</a><a href="/forgot-password">Mot de passe oublié</a></span>
    </footer>

    <script src="/js/landing.js?v={{ @filemtime(public_path('js/landing.js')) }}" defer></script>
    <script>
    // Révélations au scroll + inclinaison 3D des cartes (indépendant de WebGL)
    (function () {
        var nav = document.getElementById('nav');
        var onScroll = function () { nav.classList.toggle('is-stuck', window.scrollY > 24); };
        onScroll(); window.addEventListener('scroll', onScroll, { passive: true });

        var items = document.querySelectorAll('.reveal');
        if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            items.forEach(function (el) { el.classList.add('in'); });
        } else {
            var io = new IntersectionObserver(function (es) {
                es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
            }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
            items.forEach(function (el) { io.observe(el); });
        }

        if (window.matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)').matches) {
            document.querySelectorAll('.tilt').forEach(function (el) {
                el.addEventListener('pointermove', function (e) {
                    var r = el.getBoundingClientRect();
                    var x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
                    el.style.setProperty('--rx', ((0.5 - y) * 9).toFixed(2) + 'deg');
                    el.style.setProperty('--ry', ((x - 0.5) * 11).toFixed(2) + 'deg');
                    el.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
                    el.style.setProperty('--my', (y * 100).toFixed(1) + '%');
                });
                el.addEventListener('pointerleave', function () { el.style.setProperty('--rx', '0deg'); el.style.setProperty('--ry', '0deg'); });
            });
        }
    })();
    </script>
</body>
</html>
