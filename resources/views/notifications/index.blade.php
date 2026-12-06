@extends('layouts.front')

@section('title', 'Mes notifications — SolarShare')

@section('content')
    <section class="ss-page-heading">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
            <div>
                <span class="ss-section-kicker">Mon activité</span>
                <h1 class="ss-section-title">Mes notifications</h1>
                <p class="ss-section-copy mb-0">
                    Vous avez {{ $unreadCount }} notification{{ $unreadCount === 1 ? '' : 's' }} non lue{{ $unreadCount === 1 ? '' : 's' }}.
                </p>
            </div>
            @if ($unreadCount > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-outline-success ss-button" type="submit">Tout marquer comme lu</button>
                </form>
            @endif
        </div>
    </section>

    <section class="ss-section pt-0">
        <div class="container">
            @if ($notifications->isEmpty())
                <div class="ss-empty-panel">
                    <span class="ss-empty-icon" aria-hidden="true">♢</span>
                    <h2>Aucune notification</h2>
                    <p>Vos notifications apparaîtront ici lorsque vous aurez de nouvelles activités.</p>
                </div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach ($notifications as $notification)
                        @php
                            $data = $notification->data;
                            $iconSymbols = [
                                'calendar' => '▦',
                                'check' => '✓',
                                'circle-check' => '✓',
                                'bell' => '♢',
                                'mail' => '✉',
                            ];
                            $icon = $iconSymbols[$data['icon'] ?? ''] ?? '♢';
                            $isOpenable = in_array($notification->getKey(), $openableNotificationIds, true);
                        @endphp
                        <article class="card border-0 shadow-sm {{ $notification->read_at ? 'bg-white' : 'border-start border-4 border-success' }}">
                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex align-items-start gap-3">
                                    <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 2.75rem; height: 2.75rem;" aria-hidden="true">
                                        <span class="fs-4">{{ $icon }}</span>
                                    </span>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2">
                                            <div>
                                                <h2 class="h5 mb-1">{{ $data['title'] ?? 'Notification' }}</h2>
                                                <p class="text-body-secondary mb-2">{{ $data['message'] ?? '' }}</p>
                                            </div>
                                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                @if ($notification->read_at)
                                                    <span class="badge text-bg-light">Lue</span>
                                                @else
                                                    <span class="badge text-bg-success">Non lue</span>
                                                @endif
                                                <time class="small text-body-secondary" datetime="{{ $notification->created_at->toIso8601String() }}">
                                                    {{ $notification->created_at->diffForHumans() }}
                                                </time>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                            @if ($isOpenable)
                                                <a class="btn btn-sm btn-outline-success" href="{{ route('notifications.open', $notification) }}">Ouvrir</a>
                                            @endif
                                            @if ($notification->read_at)
                                                <form action="{{ route('notifications.unread', $notification) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Marquer comme non lue</button>
                                                </form>
                                            @else
                                                <form action="{{ route('notifications.read', $notification) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Marquer comme lue</button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-4">{{ $notifications->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>
@endsection
