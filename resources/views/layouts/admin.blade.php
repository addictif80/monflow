<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin — MonFlow')</title>
    <link rel="stylesheet" href="/css/app.css?v={{ @filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="/css/monflow.css?v={{ @filemtime(public_path('css/monflow.css')) }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
</head>
@php
    // Icônes (tracés SVG, style outline 24x24)
    $ic = [
        'home' => 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
        'users' => 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM4 20c0-3.3 3.6-6 8-6s8 2.7 8 6',
        'tag' => 'M3 12V4h8l10 10-8 8L3 12zM7.5 8.5h.01',
        'repeat' => 'M4 9a8 8 0 0113.7-3.7L20 8M20 4v4h-4M20 15a8 8 0 01-13.7 3.7L4 16M4 20v-4h4',
        'gift' => 'M4 9h16v4H4zM6 13v7h12v-7M12 9v11M12 9c-2-4-6-3-5 0M12 9c2-4 6-3 5 0',
        'card' => 'M3 6h18v12H3zM3 10h18M7 15h3',
        'undo' => 'M9 14L4 9l5-5M4 9h10a6 6 0 010 12h-3',
        'doc' => 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6',
        'chat' => 'M4 5h16v11H9l-5 4zM8 9h8M8 12h5',
        'star' => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z',
        'mail' => 'M3 6h18v12H3zM3 7l9 6 9-6',
        'mic' => 'M5 6h14M5 11h14M5 16h8',
        'disc' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 14a2 2 0 100-4 2 2 0 000 4z',
        'copy' => 'M8 8h12v12H8zM4 16V4h12',
        'log' => 'M4 5h16M4 10h16M4 15h10M4 20h7',
        'shield' => 'M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z',
        'terminal' => 'M4 5h16v14H4zM8 10l3 2-3 2M13 15h3',
        'bolt' => 'M13 3L5 14h6l-1 7 8-11h-6z',
        'send' => 'M4 12l16-8-6 16-3-7z',
        'cog' => 'M12 15a3 3 0 100-6 3 3 0 000 6zM19 12a7 7 0 00-.1-1.2l2-1.5-2-3.4-2.3.9a7 7 0 00-2-1.2L14 3h-4l-.6 2.6a7 7 0 00-2 1.2l-2.3-.9-2 3.4 2 1.5A7 7 0 005 12c0 .4 0 .8.1 1.2l-2 1.5 2 3.4 2.3-.9c.6.5 1.3.9 2 1.2L10 21h4l.6-2.6c.7-.3 1.4-.7 2-1.2l2.3.9 2-3.4-2-1.5c.1-.4.1-.8.1-1.2z',
        'receipt' => 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6',
        'out' => 'M10 4H5v16h5M15 8l4 4-4 4M19 12H9',
    ];
    // Compteurs « à traiter » (deux COUNT indexés ; pas de cache : aucun store configuré dans ce projet)
    $badges = [
        'tickets' => \App\Models\Ticket::whereIn('status', ['open', 'in_progress'])->count(),
        'feedbacks' => \App\Models\Feedback::where('status', 'new')->count(),
    ];
    $groups = [
        'Navigation' => [
            ['/admin', 'Tableau de bord', 'home', 'admin'],
            ['/admin/users', 'Utilisateurs', 'users', 'admin/users*'],
            ['/admin/plans', 'Formules', 'tag', 'admin/plans*'],
            ['/admin/subscriptions', 'Abonnements', 'repeat', 'admin/subscriptions*'],
        ],
        'Finance' => [
            ['/admin/promos', 'Codes promo', 'gift', 'admin/promos*'],
            ['/admin/payments', 'Paiements', 'card', 'admin/payments*'],
            ['/admin/refunds', 'Remboursements', 'undo', 'admin/refunds*'],
            ['/admin/settings/urssaf-report', 'Déclaration URSSAF', 'doc', 'admin/settings/urssaf-report*'],
        ],
        'Support' => [
            ['/admin/tickets', 'Tickets', 'chat', 'admin/tickets*', $badges['tickets']],
            ['/admin/feedbacks', 'Feedbacks', 'star', 'admin/feedbacks*', $badges['feedbacks']],
            ['/admin/newsletters', 'Newsletters', 'send', 'admin/newsletters*'],
        ],
        'Musique' => [
            ['/admin/lyrics', 'Paroles', 'mic', 'admin/lyrics*'],
            ['/admin/metadata', 'Métadonnées', 'disc', 'admin/metadata*'],
            ['/admin/duplicates', 'Doublons', 'copy', 'admin/duplicates*'],
        ],
        'Système' => [
            ['/admin/email-logs', 'Journal des mails', 'mail', 'admin/email-logs*'],
            ['/admin/audit-logs', "Journal d'audit", 'shield', 'admin/audit-logs*'],
            ['/admin/logs', 'Logs serveur', 'terminal', 'admin/logs*'],
            ['/admin/settings/stripe', 'Intégration Stripe', 'bolt', 'admin/settings/stripe*'],
            ['/admin/settings/smtp', 'Config SMTP', 'mail', 'admin/settings/smtp*'],
            ['/admin/settings/restoration-fee', 'Frais de restauration', 'receipt', 'admin/settings/restoration-fee*'],
            ['/admin/settings/email-templates', 'Templates email', 'cog', 'admin/settings/email-templates*'],
        ],
    ];
@endphp
<body class="bg-zinc-950 text-zinc-100 min-h-screen lg:flex">
    {{-- Barre supérieure mobile --}}
    <div class="lg:hidden sticky top-0 z-40 flex items-center gap-3 px-4 h-12 border-b border-white/[0.07]" style="background:rgba(7,8,16,.88);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px)">
        <button type="button" id="navOpen" aria-label="Ouvrir le menu" aria-controls="adminSidebar" aria-expanded="false" class="p-2 -ml-2 text-zinc-300 hover:text-white">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <img src="/icons/icon-192.png" alt="" class="w-6 h-6 rounded-md">
        <span class="text-sm font-bold text-gradient">MonFlow</span>
        <span class="text-xs text-zinc-500 bg-zinc-800/60 px-1.5 py-0.5 rounded font-medium">Admin</span>
        @if(($badges['tickets'] + $badges['feedbacks']) > 0)
            <a href="/admin/tickets" class="ml-auto text-xs font-medium text-yellow-300 bg-yellow-500/10 border border-yellow-500/20 rounded-full px-2.5 py-1">{{ $badges['tickets'] + $badges['feedbacks'] }} à traiter</a>
        @endif
    </div>
    <div id="navScrim" class="lg:hidden fixed inset-0 z-40 bg-black/60 opacity-0 pointer-events-none transition-opacity duration-200"></div>

    <aside id="adminSidebar" class="fixed lg:sticky top-0 left-0 z-50 w-64 lg:w-56 h-screen overflow-y-auto border-r p-3 flex flex-col gap-0.5 text-sm flex-shrink-0 -translate-x-full lg:translate-x-0 transition-transform duration-200" style="background:rgba(7,8,16,.96);border-color:rgba(255,255,255,.07);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)">
        <div class="flex items-center justify-between">
            <a href="/admin" class="flex items-center gap-2 px-3 py-2 mb-3">
                <img src="/icons/icon-192.png" alt="MonFlow" class="w-6 h-6 rounded-md flex-shrink-0">
                <span class="text-sm font-bold text-gradient">MonFlow</span>
                <span class="text-xs text-zinc-600 bg-zinc-800/60 px-1.5 py-0.5 rounded font-medium">Admin</span>
            </a>
            <button type="button" id="navClose" aria-label="Fermer le menu" class="lg:hidden p-2 mb-3 text-zinc-500 hover:text-zinc-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        @foreach($groups as $title => $items)
            <span class="text-[10px] font-semibold text-zinc-600 uppercase tracking-wider px-3 {{ $loop->first ? 'mt-1' : 'mt-4' }} mb-1">{{ $title }}</span>
            @foreach($items as $it)
                @php $active = $it[3] === 'admin' ? request()->is('admin') : request()->is($it[3]); @endphp
                <a href="{{ $it[0] }}" @if($active) aria-current="page" @endif
                   class="group text-sm px-3 py-2 rounded-lg flex items-center gap-2.5 {{ $active ? 'text-indigo-300 bg-indigo-500/10' : 'text-zinc-400 hover:text-zinc-200 hover:bg-zinc-800/50' }}">
                    <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-indigo-400' : 'text-zinc-600 group-hover:text-zinc-400' }}" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $ic[$it[2]] }}"/></svg>
                    <span class="flex-1 truncate">{{ $it[1] }}</span>
                    @if(!empty($it[4]))<span class="text-[10px] font-semibold leading-none px-1.5 py-1 rounded-full bg-yellow-500/15 text-yellow-300 border border-yellow-500/20">{{ $it[4] }}</span>@endif
                </a>
            @endforeach
        @endforeach

        <div class="mt-auto pt-4 border-t border-zinc-800">
            <a href="/portal" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-zinc-500 hover:text-zinc-200 hover:bg-zinc-800/50">
                <svg class="w-4 h-4 flex-shrink-0 text-zinc-600" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $ic['users'] }}"/></svg>Voir l'espace client
            </a>
            <span class="text-zinc-500 block px-3 pt-2 text-xs truncate">{{ Auth::user()->username }}</span>
            <form action="/logout" method="POST" class="px-3 pb-1">@csrf<button class="text-sm text-zinc-600 hover:text-zinc-400 py-1">Déconnexion</button></form>
        </div>
    </aside>

    <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8" style="background:transparent">
        @if(session('success'))<div class="mb-5 flex items-start gap-3 bg-emerald-500/10 border border-emerald-500/20 rounded-lg p-3 text-sm text-emerald-400">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="mb-5 flex items-start gap-3 bg-red-500/10 border border-red-500/20 rounded-lg p-3 text-sm text-red-400">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="mb-5 bg-red-500/10 border border-red-500/20 rounded-lg p-3 text-sm text-red-400 space-y-1">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        @yield('content')
    </main>

    <script>
    (function () {
        var sb = document.getElementById('adminSidebar'), scrim = document.getElementById('navScrim'), open = document.getElementById('navOpen');
        function set(on) {
            sb.classList.toggle('-translate-x-full', !on);
            scrim.classList.toggle('opacity-0', !on); scrim.classList.toggle('pointer-events-none', !on);
            open.setAttribute('aria-expanded', String(on));
            document.body.style.overflow = on ? 'hidden' : '';
        }
        open.addEventListener('click', function () { set(true); });
        document.getElementById('navClose').addEventListener('click', function () { set(false); });
        scrim.addEventListener('click', function () { set(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
        window.matchMedia('(min-width: 1024px)').addEventListener('change', function (m) { if (m.matches) set(false); });
    })();
    </script>
</body>
</html>
