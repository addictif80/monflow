@extends('layouts.admin')

@section('title', 'Tableau de bord — Admin MonFlow')

@section('content')
@php
    $delta = $revenueMonth - $revenueLastMonth;
    $deltaPct = $revenueLastMonth > 0 ? round($delta / $revenueLastMonth * 100) : null;
    $todo = collect([
        ['n' => $openTickets, 'label' => 'tickets à traiter', 'sub' => $waitingTickets . ' sans réponse', 'href' => '/admin/tickets', 'tone' => 'indigo'],
        ['n' => $newFeedbacks, 'label' => 'nouveaux feedbacks', 'sub' => 'à examiner', 'href' => '/admin/feedbacks', 'tone' => 'yellow'],
        ['n' => $overdueSubs, 'label' => 'abonnements en retard', 'sub' => 'échéance dépassée', 'href' => '/admin/subscriptions', 'tone' => 'red'],
        ['n' => $failedPaymentsMonth, 'label' => 'paiements échoués', 'sub' => 'ce mois-ci', 'href' => '/admin/payments', 'tone' => 'red'],
        ['n' => $expiringSoon, 'label' => 'expirations sous 7 j', 'sub' => 'à anticiper', 'href' => '/admin/subscriptions', 'tone' => 'yellow'],
    ])->filter(fn ($t) => $t['n'] > 0);
    $tones = [
        'indigo' => 'text-indigo-300 border-indigo-500/25 bg-indigo-500/[0.07] hover:bg-indigo-500/[0.12]',
        'yellow' => 'text-yellow-300 border-yellow-500/25 bg-yellow-500/[0.07] hover:bg-yellow-500/[0.12]',
        'red' => 'text-red-300 border-red-500/25 bg-red-500/[0.07] hover:bg-red-500/[0.12]',
    ];
@endphp

<div class="flex flex-wrap items-end justify-between gap-3 mb-6">
    <div>
        <h1 class="text-base font-semibold text-zinc-100">Tableau de bord</h1>
        <p class="text-sm text-zinc-500 mt-0.5">Vue d'ensemble de la plateforme · {{ now()->translatedFormat('l j F Y') }}</p>
    </div>
    <div class="flex gap-2 text-sm">
        <a href="/admin/users/create" class="px-3 py-1.5 rounded-lg border border-zinc-800 text-zinc-300 hover:bg-zinc-800/60">+ Utilisateur</a>
        <a href="/admin/tickets/create" class="px-3 py-1.5 rounded-lg border border-zinc-800 text-zinc-300 hover:bg-zinc-800/60">+ Ticket</a>
    </div>
</div>

{{-- À traiter --}}
@if($todo->isNotEmpty())
<div class="mb-6">
    <h2 class="text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-2">À traiter</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-{{ min($todo->count(), 5) }} gap-3">
        @foreach($todo as $t)
            <a href="{{ $t['href'] }}" class="flex items-center gap-3 rounded-xl border px-4 py-3 transition {{ $tones[$t['tone']] }}">
                <span class="text-2xl font-semibold tabular-nums leading-none">{{ $t['n'] }}</span>
                <span class="min-w-0">
                    <span class="block text-sm font-medium leading-tight">{{ $t['label'] }}</span>
                    <span class="block text-xs opacity-70 mt-0.5">{{ $t['sub'] }}</span>
                </span>
            </a>
        @endforeach
    </div>
</div>
@else
<div class="mb-6 flex items-center gap-3 rounded-xl border border-emerald-500/20 bg-emerald-500/[0.06] px-4 py-3 text-sm text-emerald-300">
    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
    Rien à traiter pour le moment.
</div>
@endif

{{-- KPIs --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5">
        <p class="text-xs font-medium text-zinc-500 uppercase tracking-wider">Revenus du mois</p>
        <p class="text-2xl font-semibold text-emerald-400 mt-1 tabular-nums">{{ number_format($revenueMonth, 2, ',', ' ') }} &euro;</p>
        <p class="text-xs mt-1 {{ $delta >= 0 ? 'text-emerald-500' : 'text-red-400' }}">
            {{ $delta >= 0 ? '+' : '' }}{{ number_format($delta, 2, ',', ' ') }} &euro;@if($deltaPct !== null) ({{ $deltaPct >= 0 ? '+' : '' }}{{ $deltaPct }} %)@endif vs mois dernier
        </p>
    </div>
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5">
        <p class="text-xs font-medium text-zinc-500 uppercase tracking-wider" title="Prix des formules des abonnements actifs, ramenés au mois">MRR estimé</p>
        <p class="text-2xl font-semibold text-zinc-100 mt-1 tabular-nums">{{ number_format($mrr, 2, ',', ' ') }} &euro;</p>
        <p class="text-xs text-zinc-600 mt-1">{{ number_format($arpu, 2, ',', ' ') }} &euro; par abonné / mois</p>
    </div>
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5">
        <p class="text-xs font-medium text-zinc-500 uppercase tracking-wider">Abonnements actifs</p>
        <p class="text-2xl font-semibold text-indigo-400 mt-1 tabular-nums">{{ $activeSubs }}</p>
        <p class="text-xs text-zinc-600 mt-1">{{ $churnMonth }} résilié{{ $churnMonth > 1 ? 's' : '' }} ce mois</p>
    </div>
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5">
        <p class="text-xs font-medium text-zinc-500 uppercase tracking-wider">Utilisateurs</p>
        <p class="text-2xl font-semibold text-zinc-100 mt-1 tabular-nums">{{ $totalUsers }} <span class="text-sm font-normal text-emerald-400">+{{ $newUsersMonth }} ce mois</span></p>
        <p class="text-xs text-zinc-600 mt-1">{{ $activeUsers }} actifs · {{ $suspendedUsers }} suspendus · {{ $deletedUsers }} supprimés</p>
    </div>
</div>

{{-- Revenus --}}
<div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-sm font-medium text-zinc-300">Revenus des 6 derniers mois</h2>
        <span class="text-xs text-zinc-600">Paiements réussis</span>
    </div>
    @if($monthlyRevenue->sum() > 0)
        <div class="relative h-56"><canvas id="revenueChart"></canvas></div>
        <script src="/js/vendor/chart.umd.js"></script>
        <script>
        (function () {
            var labels = @json($monthlyRevenue->keys()->values());
            var data = @json($monthlyRevenue->values());
            var last = data.length - 1;
            new Chart(document.getElementById('revenueChart'), {
                type: 'bar',
                data: { labels: labels, datasets: [{
                    label: 'Revenus (€)', data: data, borderRadius: 6, borderWidth: 1, maxBarThickness: 56,
                    backgroundColor: data.map(function (_, i) { return i === last ? 'rgba(129,140,248,.7)' : 'rgba(99,102,241,.28)'; }),
                    borderColor: 'rgb(99,102,241)',
                }] },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { color: '#71717a', callback: function (v) { return v + ' €'; } }, grid: { color: 'rgba(255,255,255,.05)' }, border: { display: false } },
                        x: { ticks: { color: '#71717a' }, grid: { display: false }, border: { display: false } }
                    },
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' ' + c.parsed.y.toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' €'; } } } }
                }
            });
        })();
        </script>
    @else
        <p class="text-sm text-zinc-600 py-10 text-center">Aucun paiement réussi sur cette période.</p>
    @endif
</div>

<div class="grid grid-cols-1 xl:grid-cols-5 gap-6">
    {{-- Paiements récents --}}
    <div class="xl:col-span-3 bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-zinc-800 flex items-center justify-between">
            <h2 class="text-sm font-medium text-zinc-300">Paiements récents</h2>
            <a href="/admin/payments" class="text-xs text-indigo-400 hover:text-indigo-300">Tout voir →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-zinc-800">
                        <th class="px-4 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Utilisateur</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Montant</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Statut</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/50">
                    @forelse($recentPayments as $payment)
                        <tr class="hover:bg-zinc-800/30 transition">
                            <td class="px-4 py-3 text-zinc-300">
                                @if($payment->user)<a href="/admin/users/{{ $payment->user->id }}" class="hover:text-indigo-300">{{ $payment->user->username }}</a>@else — @endif
                            </td>
                            <td class="px-4 py-3 text-zinc-300 tabular-nums whitespace-nowrap">{{ number_format($payment->amount, 2, ',', ' ') }} &euro;</td>
                            <td class="px-4 py-3"><x-status :value="$payment->status" /></td>
                            <td class="px-4 py-3 text-zinc-500 whitespace-nowrap">{{ $payment->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-zinc-600">Aucun paiement récent.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tickets récents --}}
    <div class="xl:col-span-2 bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-zinc-800 flex items-center justify-between">
            <h2 class="text-sm font-medium text-zinc-300">Tickets récents</h2>
            <a href="/admin/tickets" class="text-xs text-indigo-400 hover:text-indigo-300">Tout voir →</a>
        </div>
        <ul class="divide-y divide-zinc-800/50">
            @forelse($recentTickets as $ticket)
                <li>
                    <a href="/admin/tickets/{{ $ticket->id }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-zinc-800/30 transition">
                        <span class="min-w-0">
                            <span class="block text-sm text-zinc-200 truncate">{{ $ticket->subject }}</span>
                            <span class="block text-xs text-zinc-500 mt-0.5">{{ $ticket->user->username ?? '—' }} · {{ $ticket->created_at->diffForHumans() }}</span>
                        </span>
                        <x-status :value="$ticket->status" />
                    </a>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-sm text-zinc-600">Aucun ticket récent.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
