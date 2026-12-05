@php
    $statusPresentation = [
        \App\Models\Reservation::STATUS_PENDING => ['En attente', 'warning'],
        \App\Models\Reservation::STATUS_ACCEPTED => ['Acceptée', 'success'],
        \App\Models\Reservation::STATUS_REJECTED => ['Refusée', 'danger'],
        \App\Models\Reservation::STATUS_CANCELLED => ['Annulée', 'secondary'],
        \App\Models\Reservation::STATUS_COMPLETED => ['Terminée', 'primary'],
    ];
    [$statusLabel, $statusColor] = $statusPresentation[$reservation->status] ?? [$reservation->status, 'secondary'];
@endphp

<span class="badge rounded-pill text-bg-{{ $statusColor }}">{{ $statusLabel }}</span>
