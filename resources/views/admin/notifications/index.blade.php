@extends('layouts.admin')

@section('title', 'Semua Notifikasi')
@section('page', 'Notifikasi')

@section('content')

<div class="notification-page">


    {{-- PAGE HEADER --}}
    <div class="notification-page-header">

        <div class="notification-page-heading">
            <div class="notification-page-title-icon">
                <span class="material-symbols-rounded">
                    notifications
                </span>
            </div>

            <div>
                <h1>Semua Notifikasi</h1>
                <p>
                    Aktivitas booking, pembayaran, dan pesan
                    pengunjung MAJA-TIX.
                </p>
            </div>
        </div>

        {{-- HEADER ACTIONS --}}
        <div class="notification-page-header-actions">

            {{-- TOMBOL KEMBALI --}}
            <a href="{{ url()->previous() }}"
                class="notification-page-back">

                <span class="material-symbols-rounded">
                    arrow_back
                </span>

                Kembali
            </a>

            {{-- TANDAI SEMUA DIBACA --}}
            <form
                method="POST"
                action="{{ route('admin.notifications.read-all') }}">
                @csrf

                <button
                    type="submit"
                    class="notification-page-read-all"
                    @if($notifications->isEmpty()) disabled @endif
                    >
                    <span class="material-symbols-rounded">
                        done_all
                    </span>

                    Tandai semua dibaca
                </button>
            </form>

        </div>

    </div>



    {{-- =========================================
         NOTIFICATION CARD
    ========================================== --}}

    <div class="notification-page-card">

        {{-- LIST HEADER --}}
        <div class="notification-page-list-header">

            <div>
                <h3>Aktivitas Terbaru</h3>
                <p>Informasi aktivitas pada sistem MAJA-TIX.</p>
            </div>

            <span class="notification-page-total">
                {{ $notifications->total() }} Notifikasi
            </span>

        </div>


        {{-- NOTIFICATION LIST --}}
        <div class="notification-page-list">

            @forelse ($notifications as $notification)

            <article
                class="notification-page-item
                    {{ $notification->read_at ? 'is-read' : 'is-unread' }}">

                {{-- ICON --}}
                <div class="notification-page-icon">
                    <span class="material-symbols-rounded">
                        {{ $notification->icon ?: 'notifications' }}
                    </span>
                </div>


                {{-- CONTENT --}}
                <div class="notification-page-content">

                    {{-- TITLE --}}
                    <div class="notification-page-item-heading">

                        <h4>
                            {{ $notification->title }}
                        </h4>

                        @if (!$notification->read_at)
                        <span class="notification-page-unread-badge">
                            Baru
                        </span>
                        @endif

                    </div>


                    {{-- MESSAGE --}}
                    <p class="notification-page-message">
                        {{ $notification->message }}
                    </p>


                    {{-- FOOTER --}}
                    <div class="notification-page-item-footer">

                        <span class="notification-page-time">
                            <span class="material-symbols-rounded">
                                schedule
                            </span>

                            {{ $notification->created_at?->diffForHumans() }}
                        </span>


                        {{-- ACTION --}}
                        <form
                            method="POST"
                            action="{{ route('admin.notifications.read', [
                                    'notification' => $notification->id
                                ]) }}">
                            @csrf

                            <button
                                type="submit"
                                class="notification-page-open">
                                Buka detail

                                <span class="material-symbols-rounded">
                                    arrow_forward
                                </span>
                            </button>

                        </form>

                    </div>

                </div>


                {{-- UNREAD INDICATOR --}}
                @if (!$notification->read_at)
                <span
                    class="notification-page-indicator"
                    aria-label="Belum dibaca"></span>
                @endif

            </article>

            @empty

            {{-- EMPTY STATE --}}
            <div class="notification-page-empty">

                <div class="notification-page-empty-icon">
                    <span class="material-symbols-rounded">
                        notifications_off
                    </span>
                </div>

                <h3>Belum Ada Notifikasi</h3>

                <p>
                    Belum ada aktivitas yang perlu ditampilkan.
                    Notifikasi booking, pembayaran, dan pesan
                    pengunjung akan muncul di sini.
                </p>

            </div>

            @endforelse

        </div>

        {{-- PAGINATION --}}
        @if ($notifications->hasPages())

        <div class="notification-page-pagination">

            <div class="notification-page-pagination-info">
                Menampilkan
                <strong>{{ $notifications->firstItem() }}</strong>
                –
                <strong>{{ $notifications->lastItem() }}</strong>
                dari
                <strong>{{ $notifications->total() }}</strong>
                notifikasi
            </div>

            <div class="notification-page-pagination-links">
                {{ $notifications->onEachSide(1)->links() }}
            </div>

        </div>

        @endif
    </div>
</div>

@endsection