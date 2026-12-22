@extends('layouts.app')

@section('title', 'Portofolio Detail')

@section('content')
<div class="page-header">
    <div class="page-title">
        <div class="judul-baris">
            <h1>Portofolio Detail</h1>
            <div class="mode-tabel" role="group" aria-label="Mode tampilan">
                <button type="button" class="btn btn-sm" data-mode="super">Super Simple</button>
                <button type="button" class="btn btn-sm" data-mode="simple">Simple</button>
                <button type="button" class="btn btn-sm" data-mode="full">Full</button>
            </div>
        </div>
        <p>Pantau saldo kepemilikan aset, harga rata-rata beli (average price), serta keuntungan/kerugian belum terealisasi</p>
    </div>
    <div class="header-actions" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
        <span id="countdownBadge" class="badge badge-neutral" style="font-family: monospace; font-size: 0.75rem; background: rgba(var(--tint-rgb), 0.08); border: 1px solid var(--border-light); display: none;">
            Refresh: <span id="countdownTimer">120</span>s
        </span>
        <span class="badge {{ $is_live ? 'badge-success' : 'badge-danger' }}">
            {{ $is_live ? 'Koneksi API Tokocrypto: LIVE' : 'Mode Fallback: Database Trade Logs' }}
        </span>
        @if($boleh_sinkron ?? false)
            <form method="POST" action="{{ route('portfolio.sync-tokocrypto') }}" style="display: flex; align-items: center; gap: 0.5rem; margin: 0;"
                  onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Menyinkronkan…';">
                @csrf
                <span style="font-size: 0.75rem; color: var(--text-muted);">
                    Sinkron jurnal: {{ $sinkron_terakhir ? $sinkron_terakhir->format('d M H:i') . ' WIB' : 'belum pernah' }}
                </span>
                <button type="submit" class="btn btn-secondary" style="padding: 0.35rem 0.85rem; font-size: 0.8rem;">Sinkron sekarang</button>
            </form>
        @endif
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success mb-4">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger mb-4">{{ session('error') }}</div>
@endif

<!-- Portfolio Performance Boxes -->
<div class="stats-grid stats-porto">
    <!-- Card 1: Valuation -->
    <div class="glass-card">
        <div class="card-title">
            <span><span class="lbl-panjang">Nilai Portofolio Saat Ini</span><span class="lbl-pendek">Nilai</span></span>
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="stat-value text-success">${{ number_format($total_valuation_usdt, 2) }}</div>
        <div class="stat-desc">≈ Rp {{ number_format($total_valuation_idr, 0, ',', '.') }}</div>
    </div>

    <!-- Card 2: Cost Basis -->
    <div class="glass-card">
        <div class="card-title">
            <span><span class="lbl-panjang">Modal Investasi (Cost Basis)</span><span class="lbl-pendek">Modal</span></span>
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
        </div>
        <div class="stat-value" style="color: var(--text-main);">${{ number_format($total_cost_usdt, 2) }}</div>
        <div class="stat-desc">≈ Rp {{ number_format($total_cost_idr, 0, ',', '.') }}</div>
    </div>

    <!-- Card 3: Unrealized Profit/Loss -->
    <div class="glass-card">
        <div class="card-title">
            <span><span class="lbl-panjang">PNL Belum Terealisasi (Unrealized PNL)</span><span class="lbl-pendek">PNL</span></span>
            @if($total_pnl_usdt >= 0)
                <span class="badge badge-success">PROFIT</span>
            @else
                <span class="badge badge-danger">LOSS</span>
            @endif
        </div>
        <div class="stat-value {{ $total_pnl_usdt >= 0 ? 'text-success' : 'text-danger' }}">
            {{ $total_pnl_usdt >= 0 ? '+' : '-' }}${{ number_format(abs($total_pnl_usdt), 2) }}
            <span class="pnl-pct" style="font-size: 1.1rem; font-weight: 600; margin-left: 0.25rem;">
                ({{ $total_pnl_usdt >= 0 ? '+' : '' }}{{ number_format($total_pnl_percent, 2) }}%)
            </span>
        </div>
        <div class="stat-desc {{ $total_pnl_usdt >= 0 ? 'text-success' : 'text-danger' }}">
            ≈ {{ $total_pnl_usdt >= 0 ? '+' : '-' }}Rp {{ number_format(abs($total_pnl_idr), 0, ',', '.') }}
        </div>
    </div>
</div>

<!-- Detailed Asset Holdings Table -->
@php $labelBatas = number_format($batas_aset_kecil_usdt, fmod($batas_aset_kecil_usdt, 1) == 0 ? 0 : 2); @endphp
<div class="glass-card mb-6">
    <div class="card-title" style="flex-wrap: wrap; gap: 0.75rem;">
        <span>Rincian Kepemilikan Aset</span>
        <!-- Di ponsel judul kolom disembunyikan, jadi urutan dipilih dari sini -->
        <div class="sort-mobile" style="gap: 0.5rem; align-items: center;">
            <select id="sortKeySelect" class="form-control" style="padding: 0.45rem 0.75rem; font-size: 0.85rem; width: auto;">
                <option value="">Urutan bawaan</option>
            </select>
            <button type="button" id="sortDirBtn" class="btn btn-secondary btn-sm" title="Balik arah urutan">↓</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="custom-table table-kartu" id="assetTable">
            <thead>
                <tr>
                    <th class="th-sort" data-sort-key="asset" data-sort-type="text">Aset</th>
                    <th class="th-sort kol-full" data-sort-key="saldo">Jumlah Saldo</th>
                    <th class="th-sort kol-full" data-sort-key="durasi">Durasi</th>
                    <th class="th-sort kol-biasa" data-sort-key="avg">Harga Rata-rata Beli</th>
                    <th class="th-sort kol-biasa" data-sort-key="harga">Harga Pasar</th>
                    <th class="th-sort kol-biasa" data-sort-key="modal">Modal (Cost Basis)</th>
                    <th class="th-sort kol-biasa" data-sort-key="nilai">Nilai Saat Ini</th>
                    <th class="th-sort kol-biasa" data-sort-key="pnl">PNL Belum Terealisasi</th>
                    <th class="th-sort kol-biasa" data-sort-key="pnlpct">PNL (%)</th>
                    <th class="th-sort kol-super" data-sort-key="harga">Beli<br><span class="sub-th">Pasar (USD)</span></th>
                    <th class="th-sort kol-super" data-sort-key="pnl">Modal<br><span class="sub-th">PNL (Rp)</span></th>
                    <th class="th-sort kol-full" data-sort-key="sumber" data-sort-type="text">Sumber</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $asset)
                    @php
                        $dinilai = $asset['can_be_valued'] ?? true;
                        $pernahJualRugi = !empty($asset['adjusted_avg_usdt']);
                    @endphp
                    {{-- Nilai mentah untuk sorting; kosong = tidak bisa dinilai, selalu ditaruh paling bawah --}}
                    <tr @class(['aset-tersembunyi' => $asset['tersembunyi'] ?? false, 'row-jual-rugi' => $pernahJualRugi, 'ada-riwayat' => !empty($asset['history'])])
                        @if(!empty($asset['history'])) data-riwayat="{{ $asset['asset'] }}" title="Klik untuk lihat riwayat transaksi" @endif
                        data-sort-asset="{{ $asset['asset'] }}"
                        data-sort-saldo="{{ $asset['total'] }}"
                        data-sort-durasi="{{ $asset['first_buy_date'] ? (int) floor((time() - strtotime($asset['first_buy_date'])) / 86400) : '' }}"
                        data-sort-avg="{{ $asset['avg_buy_price_usdt'] }}"
                        data-sort-harga="{{ $asset['current_price_usdt'] }}"
                        data-sort-modal="{{ $dinilai ? $asset['cost_usdt'] : '' }}"
                        data-sort-nilai="{{ $asset['value_usdt'] }}"
                        data-sort-pnl="{{ $dinilai ? $asset['pnl_usdt'] : '' }}"
                        data-sort-pnlpct="{{ $dinilai ? $asset['pnl_percent'] : '' }}"
                        data-sort-sumber="{{ $asset['source'] }}">
                        <td class="kartu-judul" style="font-weight: 800; font-size: 1.1rem; color: var(--color-secondary);">
                            {{ $asset['asset'] }}
                        </td>
                        <td class="kol-full" data-label="Jumlah Saldo" style="font-family: monospace; font-weight: 600;">
                            {{ number_format($asset['total'], 6) }}
                            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 400; margin-top: 0.15rem;">
                                Tersedia: {{ number_format($asset['free'], 4) }} | Order: {{ number_format($asset['locked'], 4) }}
                            </div>
                        </td>
                        <td class="kol-full" data-label="Durasi">
                            <span class="badge" style="background: rgba(var(--tint-rgb), 0.06); border: 1px solid rgba(var(--tint-rgb), 0.1); color: var(--text-main); font-weight: 600; padding: 0.35rem 0.65rem; border-radius: 6px; display: inline-block;">
                                {{ $asset['duration_text'] }}
                            </span>
                            @if($asset['first_buy_date'])
                                <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.25rem;">
                                    Sejak: {{ $asset['first_buy_date'] }}
                                </div>
                            @endif
                        </td>
                        <td class="kol-biasa" data-label="Rata-rata Beli" style="font-family: monospace;">
                            ${{ number_format($asset['avg_buy_price_usdt'], 4) }}
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem;">
                                Rp {{ number_format($asset['avg_buy_price_idr'], 0, ',', '.') }}
                            </div>
                            @if($pernahJualRugi)
                                <div style="font-size: 0.72rem; color: var(--color-warning, #d97706); margin-top: 0.2rem;" title="AVG di atas sudah Loss-Adjusted: rugi dari jual rugi dibebankan ke sisa koin. Ini AVG biasa (akuntansi/exchange).">
                                    AVG biasa: ${{ number_format($asset['avg_biasa_usdt'], 4) }}
                                </div>
                            @endif
                        </td>
                        <td class="kol-biasa" data-label="Harga Pasar" style="font-family: monospace; font-weight: 500;">
                            ${{ number_format($asset['current_price_usdt'], 4) }}
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem;">
                                Rp {{ number_format($asset['current_price_idr'], 0, ',', '.') }}
                            </div>
                        </td>
                        <td class="kol-biasa" data-label="Modal" style="font-family: monospace;">
                            @if($asset['can_be_valued'] ?? true)
                                ${{ number_format($asset['cost_usdt'], 2) }}
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem;">
                                    Rp {{ number_format($asset['cost_idr'], 0, ',', '.') }}
                                </div>
                            @else
                                <span style="color: var(--text-muted);">&mdash;</span>
                            @endif
                        </td>
                        <td class="kol-biasa" data-label="Nilai Saat Ini" style="font-family: monospace; font-weight: 600;">
                            ${{ number_format($asset['value_usdt'], 2) }}
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem;">
                                Rp {{ number_format($asset['value_idr'], 0, ',', '.') }}
                            </div>
                        </td>
                        <td data-label="PNL Belum Terealisasi" style="font-family: monospace; font-weight: 600;" class="kol-biasa {{ ($asset['can_be_valued'] ?? true) ? ($asset['pnl_usdt'] >= 0 ? 'text-success' : 'text-danger') : '' }}">
                            @if(!($asset['can_be_valued'] ?? true))
                                <span style="color: var(--text-muted);">&mdash;</span>
                            @elseif($asset['pnl_usdt'] >= 0)
                                +${{ number_format($asset['pnl_usdt'], 2) }}
                                <div style="font-size: 0.75rem; margin-top: 0.15rem;">
                                    +Rp {{ number_format($asset['pnl_idr'], 0, ',', '.') }}
                                </div>
                            @else
                                -${{ number_format(abs($asset['pnl_usdt']), 2) }}
                                <div style="font-size: 0.75rem; margin-top: 0.15rem;">
                                    -Rp {{ number_format(abs($asset['pnl_idr']), 0, ',', '.') }}
                                </div>
                            @endif
                        </td>
                        <td data-label="PNL (%)" style="font-family: monospace; font-weight: 700;" class="kol-biasa {{ ($asset['can_be_valued'] ?? true) ? ($asset['pnl_percent'] >= 0 ? 'text-success' : 'text-danger') : '' }}">
                            @if($asset['can_be_valued'] ?? true)
                                {{ $asset['pnl_percent'] >= 0 ? '+' : '' }}{{ number_format($asset['pnl_percent'], 2) }}%
                            @else
                                <span style="color: var(--text-muted);" title="Tidak punya harga pasar, jadi tidak bisa dinilai">tidak dinilai</span>
                            @endif
                        </td>
                        {{-- Kolom mode Super Simple --}}
                        @php
                            // Harga >= $1 cukup 2 desimal supaya kolom tidak melebar
                            $usd = fn($v) => '$' . number_format($v, abs($v) >= 1 ? 2 : 4);
                        @endphp
                        <td class="kol-super">
                            <div class="baris-1">{{ $usd($asset['avg_buy_price_usdt']) }}</div>
                            <div class="baris-2">{{ $usd($asset['current_price_usdt']) }}</div>
                        </td>
                        <td class="kol-super">
                            @if($dinilai)
                                <div class="baris-1">Rp {{ number_format($asset['cost_idr'], 0, ',', '.') }}</div>
                                <div class="baris-2 {{ $asset['pnl_idr'] >= 0 ? 'text-success' : 'text-danger' }}" style="font-weight: 600;">
                                    <span class="nilai-rp">{{ $asset['pnl_idr'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($asset['pnl_idr']), 0, ',', '.') }}</span>
                                    <span class="pnl-persen">({{ $asset['pnl_percent'] >= 0 ? '+' : '' }}{{ number_format($asset['pnl_percent'], 1) }}%)</span>
                                </div>
                            @else
                                <span style="color: var(--text-muted);">&mdash;</span>
                            @endif
                        </td>
                        <td class="kol-full" data-label="Sumber" style="font-size: 0.75rem; color: var(--text-muted); font-style: italic;">
                            {{ $asset['source'] }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="kartu-kosong" style="text-align: center; color: var(--text-muted); padding: 3rem 0;">
                            Tidak ada saldo aset aktif di portfolio saat ini.
                        </td>
                    </tr>
                @endforelse
                @if(count($assets) > 0 && ($aset_tampil_jumlah ?? 0) === 0)
                    <tr class="baris-semua-tersembunyi">
                        <td colspan="14" class="kartu-kosong" style="text-align: center; color: var(--text-muted); padding: 3rem 0;">
                            Semua aset bernilai di bawah ${{ $labelBatas }} atau tanpa harga pasar, jadi disembunyikan.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    @php $jumlahTersembunyi = ($aset_kecil_jumlah ?? 0) + count($aset_tanpa_harga ?? []); @endphp
    @if($jumlahTersembunyi > 0)
        <div class="info-tersembunyi" style="margin-top: 0.85rem; font-size: 0.8rem; color: var(--text-muted); display: flex; gap: 0.5rem 0.75rem; align-items: center; flex-wrap: wrap;">
            <span>
                @if(($aset_kecil_jumlah ?? 0) > 0)
                    {{ $aset_kecil_jumlah }} aset di bawah ${{ $labelBatas }}
                    (total ${{ number_format($aset_kecil_nilai_usdt, 2) }})
                @endif
                @if(!empty($aset_tanpa_harga))
                    {{ ($aset_kecil_jumlah ?? 0) > 0 ? '+' : '' }} {{ count($aset_tanpa_harga) }} tanpa harga pasar
                @endif
                <span class="teks-status">disembunyikan</span>. Nilainya tetap dihitung di total portofolio.
            </span>
            <button type="button" id="toggleSemuaAset" class="btn btn-secondary btn-sm">Tampilkan semua ({{ $jumlahTersembunyi }})</button>
        </div>
    @endif
    <form method="POST" action="{{ route('portfolio.batas-aset-kecil') }}"
          style="margin: 0.85rem 0 0; font-size: 0.8rem; color: var(--text-muted); display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
        @csrf
        <label for="batasAsetKecil">Sembunyikan aset di bawah $</label>
        <input type="number" id="batasAsetKecil" name="batas_aset_kecil" class="form-control" required
               min="0" max="1000000" step="0.01" inputmode="decimal"
               value="{{ old('batas_aset_kecil', $batas_aset_kecil_usdt) }}"
               style="width: 6rem; padding: 0.35rem 0.6rem; font-size: 0.8rem;">
        <button type="submit" class="btn btn-secondary btn-sm">Simpan</button>
        @error('batas_aset_kecil')
            <span class="text-danger">{{ $message }}</span>
        @enderror
    </form>
</div>

{{-- Popup riwayat transaksi per aset (posisi yang sedang terbuka) --}}
<dialog id="dialogRiwayat" class="dialog-riwayat">
    <div class="dialog-riwayat-head">
        <div>
            <h3 id="riwayatJudul" style="margin: 0;"></h3>
            <div id="riwayatRingkas" style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;"></div>
        </div>
        <button type="button" class="btn btn-secondary btn-sm" data-tutup-riwayat>&times;</button>
    </div>
    <div id="riwayatKartu" class="riwayat-kartu"></div>
    <div class="table-responsive">
        <table class="custom-table tabel-riwayat">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Tipe</th>
                    <th class="ka">Jumlah</th>
                    <th class="ka">Harga</th>
                    <th class="ka" title="Jarak harga sekarang terhadap harga transaksi">Ke Harga Kini</th>
                    <th class="ka">Nilai ($)</th>
                    <th class="ka">P/L Jual</th>
                    <th class="ka">AVG Setelah</th>
                    <th class="ka">Adj AVG</th>
                </tr>
            </thead>
            <tbody id="riwayatBody"></tbody>
        </table>
    </div>
    <div id="riwayatJualRugi" class="badge-jual-rugi" style="margin-top: 0.75rem; white-space: normal; display: none;"></div>
    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.75rem;">
        Hanya transaksi sejak posisi terakhir dibuka. P/L jual dihitung terhadap AVG biasa.
    </div>
</dialog>
@php
    // Disusun di sini, bukan di dalam @json: Blade salah memotong ekspresi panjang berkoma
    $dataRiwayat = collect($assets)
        ->filter(fn($a) => !empty($a['history']))
        ->mapWithKeys(fn($a) => [$a['asset'] => [
            'harga' => (float) $a['current_price_usdt'],
            'riwayat' => $a['history'],
            'rugi' => !empty($a['adjusted_avg_usdt']) ? (float) ($a['realized_loss_usdt'] ?? 0) : null,
        ]]);
@endphp
<script type="application/json" id="dataRiwayat">@json($dataRiwayat)</script>
@endsection

@section('scripts')
<style>
    /* ---- Riwayat transaksi (klik baris) ---- */
    #assetTable tr.ada-riwayat { cursor: pointer; }
    #assetTable tr.ada-riwayat:hover > td { background: rgba(var(--tint-rgb), 0.05); }
    #assetTable tr.row-jual-rugi.ada-riwayat:hover > td { background: rgba(245, 158, 11, 0.13); }
    .dialog-riwayat {
        width: min(960px, 96vw); max-height: 88vh; padding: 1.1rem 1.25rem; margin: auto;
        border: 1px solid rgba(var(--tint-rgb), 0.12); border-radius: 14px;
        background: var(--bg-surface-solid, #fff); color: var(--text-main);
    }
    .dialog-riwayat::backdrop { background: rgba(0, 0, 0, 0.55); }
    .dialog-riwayat-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; margin-bottom: 0.85rem; }
    .tabel-riwayat { width: 100%; font-size: 0.82rem; }
    .tabel-riwayat th, .tabel-riwayat td { padding: 0.5rem 0.6rem; white-space: nowrap; }
    .tabel-riwayat .ka { text-align: right; font-family: monospace; }
    .tabel-riwayat tr.jual-rugi > td { background: rgba(245, 158, 11, 0.08); }
    /* Ponsel: popup menempel di bawah layar, tiap transaksi jadi kartu */
    @media (max-width: 640px) {
        .dialog-riwayat {
            width: 100vw; max-width: 100vw; max-height: 85vh; margin: auto 0 0 0;
            padding: 0.9rem 0.85rem calc(0.9rem + env(safe-area-inset-bottom));
            border-radius: 16px 16px 0 0; border-bottom: none;
        }
        .dialog-riwayat-head { position: sticky; top: -0.9rem; z-index: 1; background: var(--bg-surface-solid, #fff); padding: 0.9rem 0 0.6rem; margin: -0.9rem 0 0.6rem; }
        .dialog-riwayat-head h3 { font-size: 1.05rem; }
        .dialog-riwayat .table-responsive { overflow: visible; }
        .tabel-riwayat thead { display: none; }
        .tabel-riwayat, .tabel-riwayat tbody { display: block; }
        .tabel-riwayat tr {
            display: grid; grid-template-columns: 1fr 1fr; gap: 0.3rem 0.9rem;
            padding: 0.7rem 0.75rem; margin-bottom: 0.6rem;
            border: 1px solid rgba(var(--tint-rgb), 0.1); border-radius: 10px;
        }
        .tabel-riwayat tr.jual-rugi { background: rgba(245, 158, 11, 0.08); border-color: rgba(245, 158, 11, 0.35); }
        .tabel-riwayat tr.jual-rugi > td { background: none; }
        .tabel-riwayat td { display: flex; justify-content: space-between; gap: 0.5rem; padding: 0; border: none; white-space: normal; font-size: 0.8rem; }
        .tabel-riwayat td[data-label]::before { content: attr(data-label); color: var(--text-muted); font-family: system-ui, sans-serif; font-weight: 400; font-size: 0.72rem; white-space: nowrap; }
        /* Baris pertama kartu: tipe + tanggal kiri, nilai $ kanan */
        .tabel-riwayat td.r-tipe { order: -3; }
        .tabel-riwayat td.r-nilai { order: -2; justify-content: flex-end; font-size: 0.9rem; }
        .tabel-riwayat td.r-nilai::before { display: none; }
        .tabel-riwayat td.r-tgl { order: -1; grid-column: 1 / -1; color: var(--text-muted); font-size: 0.72rem; margin-bottom: 0.2rem; }
    }
    .tipe-tx { font-weight: 700; font-size: 0.72rem; padding: 0.1rem 0.4rem; border-radius: 5px; }
    .tipe-tx.masuk { color: #16a34a; background: rgba(22, 163, 74, 0.12); }
    .tipe-tx.keluar { color: #dc2626; background: rgba(220, 38, 38, 0.12); }
    /* Posisi yang pernah dijual rugi (Loss-Adjusted AVG berbeda dari rata-rata biasa) */
    #assetTable tr.row-jual-rugi > td { background: rgba(245, 158, 11, 0.07); }
    #assetTable tr.row-jual-rugi > td:first-child { box-shadow: inset 3px 0 0 #f59e0b; }
    .badge-jual-rugi {
        display: inline-block; margin-top: 0.3rem; padding: 0.15rem 0.45rem;
        font-size: 0.68rem; font-weight: 700; letter-spacing: 0.01em;
        color: #b45309; background: rgba(245, 158, 11, 0.15);
        border: 1px solid rgba(245, 158, 11, 0.35); border-radius: 999px;
        white-space: nowrap;
    }
    .judul-baris { display: flex; align-items: center; gap: 0.5rem 1rem; flex-wrap: wrap; }
    .mode-tabel { display: inline-flex; gap: 0.25rem; }
    .stats-porto .lbl-pendek { display: none; }

    /* ---- Super Simple: bagian atas diringkas supaya tabel langsung terlihat ---- */
    body.porto-super .page-header { gap: 0.6rem; margin-bottom: 1rem; }
    body.porto-super .page-title p { display: none; }
    body.porto-super .page-title h1 { font-size: 1.35rem; }
    body.porto-super .header-actions { gap: 0.35rem !important; }
    body.porto-super .header-actions .badge { font-size: 0.65rem !important; padding: 0.2rem 0.45rem; }
    body.porto-super .stats-porto { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; gap: 0.5rem; margin-bottom: 1rem; }
    body.porto-super .stats-porto .glass-card { padding: 0.65rem 0.7rem; min-width: 0; }
    body.porto-super .stats-porto .card-title { margin-bottom: 0.3rem; font-size: 0.72rem; }
    body.porto-super .stats-porto .card-title svg,
    body.porto-super .stats-porto .card-title .badge,
    body.porto-super .stats-porto .lbl-panjang { display: none; }
    body.porto-super .stats-porto .lbl-pendek { display: inline; }
    body.porto-super .stats-porto .stat-value { font-size: 1rem !important; margin-bottom: 0.15rem; letter-spacing: 0; white-space: nowrap; }
    body.porto-super .stats-porto .stat-value .pnl-pct { display: block; font-size: 0.72rem !important; margin-left: 0 !important; }
    body.porto-super .stats-porto .stat-desc { font-size: 0.68rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mode-tabel .btn { padding: 0.35rem 0.85rem; font-size: 0.8rem; }
    .riwayat-kartu { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.5rem; margin: 0.75rem 0; }
    .riwayat-kartu .rk { border: 1px solid var(--border-color, rgba(255,255,255,0.08)); border-radius: 8px; padding: 0.5rem 0.7rem; }
    .riwayat-kartu .rk-label { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-muted); }
    .riwayat-kartu .rk-usd { font-family: monospace; font-weight: 700; font-size: 0.95rem; margin-top: 0.15rem; }
    .riwayat-kartu .rk-rp { font-family: monospace; font-size: 0.75rem; color: var(--text-muted); }
    .riwayat-kartu .rk.beli { border-left: 3px solid var(--color-success, #16a34a); }
    .riwayat-kartu .rk.jual { border-left: 3px solid var(--color-danger, #dc2626); }
    .riwayat-kartu .rk.depo { border-left: 3px solid var(--color-info, #0ea5e9); }
    #assetTable.mode-simple .kol-full { display: none !important; }
    #assetTable:not(.mode-super) .kol-super { display: none !important; }
    #assetTable.mode-super .kol-full,
    #assetTable.mode-super .kol-biasa { display: none !important; }
    /* Super Simple: 3 kolom ringkas, tiap sel 2 baris, muat di ponsel tanpa geser */
    #assetTable.mode-super th,
    #assetTable.mode-super td { padding: 0.6rem 0.4rem; vertical-align: middle; }
    #assetTable.mode-super th:first-child,
    #assetTable.mode-super td:first-child { padding-left: 0; }
    #assetTable.mode-super th:last-child,
    #assetTable.mode-super td:last-child { padding-right: 0; }
    #assetTable.mode-super th.kol-super { text-align: right; line-height: 1.3; }
    #assetTable.mode-super th .sub-th { opacity: 0.7; }
    #assetTable.mode-super td.kol-super { font-family: monospace; white-space: nowrap; text-align: right; font-size: 0.82rem; }
    #assetTable.mode-super td.kol-super .baris-2 { margin-top: 0.2rem; }
    #assetTable.mode-super td.kol-super .pnl-persen { white-space: nowrap; }
    #assetTable.mode-super { width: 100%; table-layout: auto; }
    @media (max-width: 400px) {
        #assetTable.mode-super td.kol-super { font-size: 0.74rem; white-space: normal; }
        #assetTable.mode-super td.kol-super .baris-1,
        #assetTable.mode-super td.kol-super .nilai-rp { white-space: nowrap; }
        #assetTable.mode-super td.kartu-judul { font-size: 0.9rem !important; }
    }
    #assetTable.mode-super td.kol-super > div:not(.text-success):not(.text-danger).baris-2 { color: var(--text-muted); }
    #assetTable.mode-super td.kartu-judul { font-size: 1rem !important; }
    .glass-card.mode-super .sort-mobile { display: none !important; }
    #assetTable:not(.tampil-semua) tr.aset-tersembunyi,
    #assetTable.tampil-semua tr.baris-semua-tersembunyi { display: none !important; }
    #assetTable.tampil-semua tr.aset-tersembunyi { opacity: 0.6; }
    @media (max-width: 768px) {
        /* Sumber (kolom terakhir) disembunyikan, jadi PNL (%) yang jadi baris terakhir kartu */
        #assetTable.mode-simple tr td:nth-last-child(2) { border-bottom: none; }
    }
</style>
<script>
    // ---- Riwayat transaksi per aset: klik baris tabel ----
    document.addEventListener("DOMContentLoaded", function() {
        const dialog = document.getElementById("dialogRiwayat");
        const dataEl = document.getElementById("dataRiwayat");
        if (!dialog || !dataEl) return;
        const data = JSON.parse(dataEl.textContent || "{}");
        const body = document.getElementById("riwayatBody");

        const usd = v => {
            const a = Math.abs(v);
            const d = a >= 1000 ? 2 : (a >= 1 ? 4 : 8);
            return "$" + a.toLocaleString("en-US", { minimumFractionDigits: Math.min(d, 2), maximumFractionDigits: d });
        };
        // Kurs USDT/IDR terkini, untuk melihat base modal dalam rupiah
        const kurs = {{ (float) ($usdt_idr_rate ?? 0) }};
        const qty = v => v.toLocaleString("en-US", { maximumFractionDigits: 8 });
        const esc = s => String(s).replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

        // Jarak harga sekarang terhadap harga acuan, dalam persen berwarna
        const jarak = (acuan, kini) => {
            if (!(acuan > 0) || !(kini > 0)) return "&mdash;";
            const p = (kini - acuan) / acuan * 100;
            return `<span class="${p >= 0 ? "text-success" : "text-danger"}">${p >= 0 ? "+" : ""}${p.toFixed(2)}%</span>`;
        };

        function buka(asset) {
            const info = data[asset] || { harga: 0, riwayat: [] };
            const rows = info.riwayat;
            const kini = info.harga;
            let beli = 0, jual = 0;
            body.innerHTML = rows.map(r => {
                const masuk = r.type === "BUY" || r.type === "DEPOSIT";
                if (r.type === "BUY") beli += r.value_usdt;
                if (r.type === "SELL") jual += r.value_usdt;
                const pnl = r.pnl_usdt === null ? "&mdash;"
                    : `<span class="${r.pnl_usdt >= 0 ? "text-success" : "text-danger"}">${r.pnl_usdt >= 0 ? "+" : "-"}${usd(r.pnl_usdt)}</span>`;
                const adjBeda = Math.abs(r.adj_avg_after - r.avg_after) > r.avg_after * 0.0001;
                return `<tr class="${r.pnl_usdt !== null && r.pnl_usdt < 0 ? "jual-rugi" : ""}">
                    <td class="r-tgl">${esc(r.time)}</td>
                    <td class="r-tipe"><span class="tipe-tx ${masuk ? "masuk" : "keluar"}">${esc(r.type)}</span></td>
                    <td class="ka" data-label="Jumlah">${qty(r.qty)}</td>
                    <td class="ka" data-label="Harga">${usd(r.price_usdt)}</td>
                    <td class="ka" data-label="Ke Harga Kini" style="font-weight:600">${jarak(r.price_usdt, kini)}</td>
                    <td class="ka r-nilai" data-label="Nilai ($)" style="font-weight:600">$${r.value_usdt.toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                    <td class="ka" data-label="P/L Jual">${pnl}</td>
                    <td class="ka" data-label="AVG Setelah">${r.amount_after > 0 ? usd(r.avg_after) : "&mdash;"}</td>
                    <td class="ka" data-label="Adj AVG" style="${adjBeda ? "color: var(--color-warning, #d97706); font-weight:600" : "color: var(--text-muted)"}">${r.amount_after > 0 ? usd(r.adj_avg_after) : "&mdash;"}</td>
                </tr>`;
            }).join("");

            const akhir = rows[rows.length - 1];
            const adjBeda = akhir && Math.abs(akhir.adj_avg_after - akhir.avg_after) > akhir.avg_after * 0.0001;
            document.getElementById("riwayatJudul").textContent = "Riwayat " + asset;
            const nBeli = rows.filter(r => r.type === "BUY").length;
            const nJual = rows.filter(r => r.type === "SELL").length;
            const depo = rows.filter(r => r.type === "DEPOSIT");
            const nilaiDepo = depo.reduce((s, r) => s + r.value_usdt, 0);
            const sisa = akhir ? akhir.amount_after : 0;
            const nilaiKini = sisa * kini;
            const modal = beli - jual;
            const rpPolos = v => kurs > 0 ? `≈ Rp ${Math.round(v * kurs).toLocaleString("id-ID")}` : "";
            const kartu = (kelas, label, v, ekstra = "") =>
                `<div class="rk ${kelas}"><div class="rk-label">${label}</div>
                    <div class="rk-usd">${v < 0 ? "-" : ""}${usd(v)}${ekstra}</div>
                    <div class="rk-rp">${v < 0 ? "-" : ""}${rpPolos(Math.abs(v))}</div></div>`;
            const pl = nilaiKini - modal;
            document.getElementById("riwayatKartu").innerHTML =
                kartu("beli", `Total Beli · ${nBeli}x`, beli)
                + kartu("jual", `Total Jual · ${nJual}x`, jual)
                + (depo.length ? kartu("depo", `Deposit · ${depo.length}x`, nilaiDepo) : "")
                + kartu("", "Modal Bersih (beli − jual)", modal)
                + (kini > 0 && sisa > 0 ? kartu("", `Nilai Kini · ${qty(sisa)}`, nilaiKini,
                    modal > 0 ? ` <span class="${pl >= 0 ? "text-success" : "text-danger"}" style="font-size:0.75rem">${pl >= 0 ? "+" : ""}${(pl / modal * 100).toFixed(2)}%</span>` : "") : "");
            document.getElementById("riwayatRingkas").innerHTML =
                `${rows.length} transaksi`
                + (kurs > 0 ? ` · kurs USDT Rp ${Math.round(kurs).toLocaleString("id-ID")}` : "")
                + (kini > 0 ? `<br>Harga kini <b>${usd(kini)}</b>`
                    + (akhir && akhir.amount_after > 0 ? ` · vs AVG ${jarak(akhir.avg_after, kini)}` : "")
                    + (adjBeda ? ` · vs Adj AVG ${jarak(akhir.adj_avg_after, kini)}` : "") : "");
            // Info "pernah jual rugi" hanya di popup (di tabel cukup warna baris)
            const elRugi = document.getElementById("riwayatJualRugi");
            elRugi.style.display = (info.rugi === null || info.rugi === undefined) ? "none" : "inline-block";
            elRugi.textContent = "Pernah jual rugi"
                + (info.rugi > 0 ? ` · -$${info.rugi.toFixed(2)}` : "")
                + " · kerugiannya dipindahkan ke sisa koin, jadi Adj AVG naik";
            dialog.showModal();
        }

        document.getElementById("assetTable").addEventListener("click", e => {
            const tr = e.target.closest("tr[data-riwayat]");
            if (tr) buka(tr.dataset.riwayat);
        });
        dialog.querySelector("[data-tutup-riwayat]").addEventListener("click", () => dialog.close());
        // Klik di luar kotak (backdrop) menutup popup
        dialog.addEventListener("click", e => { if (e.target === dialog) dialog.close(); });
    });

    // ---- Mode tampilan tabel: Simple / Full ----
    document.addEventListener("DOMContentLoaded", function() {
        const table = document.getElementById("assetTable");
        const buttons = [...document.querySelectorAll(".mode-tabel [data-mode]")];
        const KEY = "portfolioTableMode";
        let mode = null;
        try { mode = localStorage.getItem(KEY); } catch (e) {}
        if (!["super", "simple", "full"].includes(mode)) {
            mode = window.matchMedia("(max-width: 768px)").matches ? "simple" : "full";
        }

        function setMode(m) {
            mode = m;
            table.classList.toggle("mode-simple", m === "simple");
            table.classList.toggle("mode-super", m === "super");
            // Super Simple selalu tabel ringkas, tidak jadi kartu di ponsel
            table.classList.toggle("table-kartu", m !== "super");
            table.closest(".glass-card").classList.toggle("mode-super", m === "super");
            document.body.classList.toggle("porto-super", m === "super");
            buttons.forEach(b => {
                const aktif = b.dataset.mode === m;
                b.classList.toggle("btn-primary", aktif);
                b.classList.toggle("btn-secondary", !aktif);
                b.setAttribute("aria-pressed", aktif);
            });
        }

        buttons.forEach(b => b.addEventListener("click", () => {
            setMode(b.dataset.mode);
            try { localStorage.setItem(KEY, mode); } catch (e) {}
        }));
        setMode(mode);
    });

    // ---- Tampilkan/sembunyikan aset kecil & tanpa harga (bawaan: disembunyikan) ----
    document.addEventListener("DOMContentLoaded", function() {
        const btn = document.getElementById("toggleSemuaAset");
        if (!btn) return;
        const table = document.getElementById("assetTable");
        const status = document.querySelector(".info-tersembunyi .teks-status");
        const labelTampil = btn.textContent;
        btn.addEventListener("click", () => {
            const semua = table.classList.toggle("tampil-semua");
            btn.textContent = semua ? "Sembunyikan aset kecil" : labelTampil;
            if (status) status.textContent = semua ? "ditampilkan (redup)" : "disembunyikan";
        });
    });

    // ---- Sorting tabel aset (sisi klien) ----
    document.addEventListener("DOMContentLoaded", function() {
        const table = document.getElementById("assetTable");
        const tbody = table.querySelector("tbody");
        const headers = [...table.querySelectorAll("th.th-sort")];
        const keySelect = document.getElementById("sortKeySelect");
        const dirBtn = document.getElementById("sortDirBtn");
        const STORAGE_KEY = "portfolioAssetSort";

        // Hanya baris aset; baris "data kosong" tidak punya data-sort-*
        const rows = [...tbody.querySelectorAll("tr[data-sort-asset]")];
        rows.forEach((tr, i) => tr.dataset.urutanAsli = i);

        // Kolom Super Simple memakai kunci yang sama; cukup satu opsi per kunci
        headers.filter(th => !th.classList.contains("kol-super")).forEach(th => {
            keySelect.add(new Option(th.textContent.trim(), th.dataset.sortKey));
        });

        let state = { key: "", dir: "desc" };
        try {
            const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || "null");
            if (saved && headers.some(th => th.dataset.sortKey === saved.key)) state = saved;
        } catch (e) {}

        function apply() {
            const th = headers.find(h => h.dataset.sortKey === state.key);
            const isText = th && th.dataset.sortType === "text";
            const attr = "sort" + state.key.charAt(0).toUpperCase() + state.key.slice(1);
            const arah = state.dir === "asc" ? 1 : -1;

            const sorted = [...rows].sort((a, b) => {
                if (!th) return a.dataset.urutanAsli - b.dataset.urutanAsli;

                const va = a.dataset[attr] ?? "";
                const vb = b.dataset[attr] ?? "";
                // Nilai kosong (aset tak bisa dinilai) selalu di bawah, apa pun arahnya
                if (va === "" && vb === "") return 0;
                if (va === "") return 1;
                if (vb === "") return -1;

                return (isText
                    ? va.localeCompare(vb, "id", { sensitivity: "base" })
                    : parseFloat(va) - parseFloat(vb)) * arah;
            });
            sorted.forEach(tr => tbody.appendChild(tr));

            headers.forEach(h => {
                h.classList.remove("sort-asc", "sort-desc");
                if (th && h.dataset.sortKey === state.key) h.classList.add(state.dir === "asc" ? "sort-asc" : "sort-desc");
            });
            keySelect.value = state.key;
            dirBtn.textContent = state.dir === "asc" ? "↑" : "↓";
            dirBtn.disabled = !th;

            try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch (e) {}
        }

        headers.forEach(th => {
            th.addEventListener("click", () => {
                const key = th.dataset.sortKey;
                if (state.key === key) {
                    state.dir = state.dir === "asc" ? "desc" : "asc";
                } else {
                    // Teks mulai A→Z, angka mulai dari yang terbesar
                    state = { key, dir: th.dataset.sortType === "text" ? "asc" : "desc" };
                }
                apply();
            });
        });

        keySelect.addEventListener("change", () => {
            const th = headers.find(h => h.dataset.sortKey === keySelect.value);
            state = { key: keySelect.value, dir: th && th.dataset.sortType === "text" ? "asc" : "desc" };
            apply();
        });

        dirBtn.addEventListener("click", () => {
            state.dir = state.dir === "asc" ? "desc" : "asc";
            apply();
        });

        apply();
    });

    document.addEventListener("DOMContentLoaded", function() {
        let timeLeft = 120; // 2 minutes (120 seconds)
        const timerSpan = document.getElementById("countdownTimer");
        const badgeSpan = document.getElementById("countdownBadge");
        
        if (timerSpan && badgeSpan) {
            badgeSpan.style.display = "inline-flex";
            const interval = setInterval(() => {
                timeLeft--;
                timerSpan.textContent = timeLeft;
                if (timeLeft <= 0) {
                    clearInterval(interval);
                    window.location.reload();
                }
            }, 1000);
        }
    });
</script>
@endsection
