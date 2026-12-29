@props(['value', 'kind' => null])
@php
    // Libellés FR + couleur par valeur d'enum (utilisateur, abonnement, paiement, ticket, feedback…)
    $map = [
        'active' => ['Actif', 'emerald'], 'succeeded' => ['Réussi', 'emerald'], 'processed' => ['Traité', 'emerald'], 'sent' => ['Envoyé', 'emerald'], 'resolved' => ['Résolu', 'emerald'],
        'pending' => ['En attente', 'yellow'], 'waiting_customer' => ['Attente client', 'yellow'], 'draft' => ['Brouillon', 'yellow'], 'sending' => ['Envoi…', 'yellow'], 'new' => ['Nouveau', 'yellow'],
        'open' => ['Ouvert', 'indigo'], 'in_progress' => ['En cours', 'indigo'], 'reviewed' => ['Examiné', 'indigo'],
        'suspended' => ['Suspendu', 'red'], 'failed' => ['Échoué', 'red'], 'expired' => ['Expiré', 'red'],
        'refunded' => ['Remboursé', 'zinc'], 'partially_refunded' => ['Remb. partiel', 'zinc'], 'cancelled' => ['Résilié', 'zinc'],
        'deleted' => ['Supprimé', 'zinc'], 'closed' => ['Fermé', 'zinc'], 'dismissed' => ['Écarté', 'zinc'],
    ];
    [$label, $color] = $map[$value] ?? [$value, 'zinc'];
    $styles = [
        'emerald' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
        'yellow' => 'bg-yellow-500/10 text-yellow-400 border-yellow-500/20',
        'indigo' => 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20',
        'red' => 'bg-red-500/10 text-red-400 border-red-500/20',
        'zinc' => 'bg-zinc-800 text-zinc-400 border-zinc-700',
    ][$color];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex px-2 py-0.5 rounded-full text-xs font-medium border whitespace-nowrap $styles"]) }}>{{ $label }}</span>
