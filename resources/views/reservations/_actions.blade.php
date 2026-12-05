@if ($mode === 'received' && $reservation->status === \App\Models\Reservation::STATUS_PENDING)
    @can('accept', $reservation)
        <form method="POST" action="{{ route('reservations.accept', $reservation) }}" onsubmit="return confirm('Accepter cette demande de réservation ?');">
            @csrf
            @method('PATCH')
            <button class="btn btn-success btn-sm" type="submit">Accepter</button>
        </form>
    @endcan
    @can('reject', $reservation)
        <form method="POST" action="{{ route('reservations.reject', $reservation) }}" onsubmit="return confirm('Refuser cette demande de réservation ?');">
            @csrf
            @method('PATCH')
            <button class="btn btn-outline-danger btn-sm" type="submit">Refuser</button>
        </form>
    @endcan
@elseif ($mode === 'mine')
    @can('cancel', $reservation)
        @if (
            $reservation->status === \App\Models\Reservation::STATUS_PENDING
            || (
                $reservation->status === \App\Models\Reservation::STATUS_ACCEPTED
                && $reservation->start_date->toDateString() > today()->toDateString()
            )
        )
            <form method="POST" action="{{ route('reservations.cancel', $reservation) }}" onsubmit="return confirm('Annuler cette réservation ?');">
                @csrf
                @method('PATCH')
                <button class="btn btn-outline-danger btn-sm" type="submit">Annuler</button>
            </form>
        @endif
    @endcan
@endif
