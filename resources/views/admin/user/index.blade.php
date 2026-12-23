@extends('layouts.admin')

@section('title', 'Kelola User')
@section('page', 'Kelola User')

@section('content')

<div class="user-page">

    {{-- =========================
        HEADER
    ========================== --}}
    <div class="user-page-header">

        <div>
            <h1>Kelola User</h1>
            <p>
                Pantau data pengguna yang telah terdaftar
                pada sistem MAJA-TIX.
            </p>
        </div>

    </div>


    {{-- =========================
        STATISTIK USER
    ========================== --}}
    <div class="user-stats">

        {{-- Total User --}}
        <div class="user-stat-card">

            <div class="user-stat-icon">
                <span class="material-symbols-rounded">
                    group
                </span>
            </div>

            <div class="user-stat-content">
                <span>Total User</span>
                <strong>{{ number_format($totalUsers, 0, ",", ".") }}</strong>
            </div>

        </div>


        {{-- Warga Kota --}}
        <div class="user-stat-card">

            <div class="user-stat-icon">
                <span class="material-symbols-rounded">
                    location_city
                </span>
            </div>

            <div class="user-stat-content">
                <span>Warga Kota</span>

                <strong>
                    {{ number_format($wargaCount, 0, ",", ".") }}
                </strong>
            </div>

        </div>


        {{-- Bukan Warga Kota --}}
        <div class="user-stat-card">

            <div class="user-stat-icon">
                <span class="material-symbols-rounded">
                    person
                </span>
            </div>

            <div class="user-stat-content">
                <span>Bukan Warga Kota</span>

                <strong>
                    {{ number_format($nonWargaCount, 0, ",", ".") }}
                </strong>
            </div>

        </div>

    </div>


    {{-- =========================
        DATA USER
    ========================== --}}
    <div class="user-table-card">


        {{-- TABLE HEADER --}}
        <div class="user-table-header">

            <div class="user-table-title">
                <h3>Data User</h3>
                <p>Daftar pengguna yang telah melakukan registrasi.</p>
            </div>

            {{-- SEARCH SERVER-SIDE --}}
            <form
                method="GET"
                action="{{ route('admin.user.index') }}"
                class="user-search-form">

                <div class="user-search-field">

                    <span class="material-symbols-rounded">
                        search
                    </span>

                    <input
                        type="search"
                        name="q"
                        value="{{ $search ?? request('q') }}"
                        maxlength="100"
                        placeholder="Cari kontak atau ID pengguna..."
                        aria-label="Cari kontak atau ID pengguna"
                        autocomplete="off">

                    @if(!empty($search))
                    <a
                        href="{{ route('admin.user.index') }}"
                        class="user-search-clear"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian">
                        <span class="material-symbols-rounded">
                            close
                        </span>
                    </a>
                    @endif

                </div>

                <button type="submit" class="user-search-button">
                    <span class="material-symbols-rounded">
                        search
                    </span>
                    Cari
                </button>

            </form>

        </div>


        {{-- =========================================
     TABLE USER
========================================== --}}

        <div class="table-responsive">

            <table class="user-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIK</th>
                        <th>Tanggal Lahir</th>
                        <th>Status Warga</th>
                        <th>Terdaftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="userTableBody">

                    @forelse($users as $index => $user)

                    <tr>
                        {{-- No --}}
                        <td>
                            {{ $users->firstItem() + $index }}
                        </td>

                        {{-- NIK --}}
                        <td>
                            <span class="user-nik">
                                {{ $user['nik_masked'] }}
                            </span>
                        </td>

                        {{-- Tanggal Lahir --}}
                        <td>
                            {{ $user['tanggal_lahir_label'] }}
                        </td>

                        {{-- Status Warga --}}
                        <td>
                            @if ($user['is_warga_kota'] === true)
                            <span class="user-status warga">
                                Warga Kota
                            </span>
                            @elseif ($user['is_warga_kota'] === false)
                            <span class="user-status non-warga">
                                Bukan Warga Kota
                            </span>
                            @else
                            <span class="user-status">
                                Belum diverifikasi
                            </span>
                            @endif
                        </td>

                        {{-- Tanggal Terdaftar --}}
                        <td>
                            {{ \Carbon\Carbon::parse($user['created_at'])->format('d M Y') }}
                        </td>

                        {{-- Aksi --}}
                        <td>
                            <div class="regular-action-group">
                                <a
                                    href="{{ route('admin.user.detail', $user['id']) }}"
                                    class="user-action-btn view"
                                    title="Lihat Detail">
                                    <span class="material-symbols-rounded">
                                        visibility
                                    </span>
                                    Detail User
                                </a>
                            </div>
                        </td>
                    </tr>

                    @empty

                    <tr>
                        <td colspan="6" class="user-empty-cell">

                            <div class="user-empty-state">

                                <div class="user-empty-icon">
                                    <span class="material-symbols-rounded">
                                        {{ !empty($search) ? 'person_search' : 'group_off' }}
                                    </span>
                                </div>

                                <h4>
                                    {{ !empty($search)
                                    ? 'Pengguna Tidak Ditemukan'
                                    : 'Belum Ada Data Pengguna'
                                }}
                                </h4>

                                <p>
                                    {{ !empty($search)
                                    ? 'Tidak ditemukan pengguna yang sesuai dengan kata kunci pencarian Anda.'
                                    : 'Belum ada pengguna yang terdaftar pada sistem MAJA-TIX.'
                                }}
                                </p>

                                @if(!empty($search))
                                <a
                                    href="{{ route('admin.user.index') }}"
                                    class="user-empty-reset">
                                    <span class="material-symbols-rounded">
                                        refresh
                                    </span>
                                    Tampilkan Semua Pengguna
                                </a>
                                @endif

                            </div>

                        </td>
                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- =========================================
    PAGINATION USER
========================================== --}}

        @if ($users->hasPages())

        <div class="user-pagination">

            <div class="user-pagination-info">
                Menampilkan
                <strong>{{ $users->firstItem() }}</strong>
                –
                <strong>{{ $users->lastItem() }}</strong>
                dari
                <strong>{{ $users->total() }}</strong>
                pengguna
            </div>

            <div class="user-pagination-links">
                {{ $users->onEachSide(1)->appends(request()->query())->links() }}
            </div>

        </div>

        @endif



    </div>
</div>

@endsection