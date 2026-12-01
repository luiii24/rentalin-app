@extends('layouts.admin')

@section('title', 'Ringkasan Dashboard')
@section('page-title', 'Ringkasan Dashboard')

@section('content')
    @php
        $totalRevenue     = $stats['revenue'] ?? 0;
        $activeUnits      = $stats['rented'] ?? 0;
        $pendingCount     = $stats['pending'] ?? 0;
        $readyUnits       = $stats['available'] ?? 0;
        $maintenanceUnits = $stats['maintenance'] ?? 0;
        $totalFleet       = $stats['total_fleet'] ?? ($activeUnits + $readyUnits + $maintenanceUnits);

        $defaultDummyQris = 'data:image/svg+xml;utf8,' . rawurlencode('
            <svg xmlns="http://www.w3.org/2000/svg" width="320" height="320" viewBox="0 0 320 320">
                <rect width="320" height="320" rx="20" fill="#FFFFFF"/>
                <rect x="8" y="8" width="304" height="304" rx="16" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="2"/>
                <rect x="24" y="20" width="54" height="20" rx="5" fill="#FF385C"/>
                <text x="51" y="34" text-anchor="middle" font-family="sans-serif" font-size="11" font-weight="bold" fill="#FFFFFF">QRIS</text>
                <text x="296" y="34" text-anchor="end" font-family="sans-serif" font-size="9" font-weight="bold" fill="#64748B">GPN • BI STANDARD</text>
                <text x="160" y="60" text-anchor="middle" font-family="sans-serif" font-size="13" font-weight="bold" fill="#0F172A">RENTALIN SURABAYA</text>
                <text x="160" y="75" text-anchor="middle" font-family="monospace" font-size="9.5" fill="#64748B">NMID : ID20261127889901</text>
                <g transform="translate(75, 88)" fill="#0F172A">
                    <path d="M0 0h42v42H0V0zm6 6v30h30V6H6zm6 6h18v18H12V12z"/>
                    <path d="M128 0h42v42h-42V0zm6 6v30h30V6h-30zm6 6h18v18h-18V12z"/>
                    <path d="M0 128h42v42H0v-42zm6 6v30h30v-30H6zm6 6h18v18H12v-18z"/>
                    <rect x="52" y="4" width="8" height="8"/><rect x="68" y="4" width="16" height="8"/><rect x="96" y="4" width="8" height="16"/><rect x="112" y="12" width="8" height="8"/>
                    <rect x="52" y="20" width="8" height="16"/><rect x="76" y="24" width="12" height="8"/><rect x="108" y="28" width="12" height="8"/>
                    <rect x="8" y="52" width="16" height="8"/><rect x="32" y="52" width="8" height="16"/><rect x="52" y="52" width="12" height="8"/><rect x="104" y="52" width="16" height="8"/><rect x="132" y="52" width="8" height="16"/><rect x="152" y="52" width="14" height="8"/>
                    <rect x="4" y="72" width="8" height="16"/><rect x="20" y="76" width="16" height="8"/><rect x="48" y="72" width="12" height="12"/><rect x="112" y="72" width="12" height="12"/><rect x="136" y="76" width="16" height="8"/><rect x="160" y="72" width="8" height="16"/>
                    <rect x="8" y="96" width="12" height="8"/><rect x="28" y="96" width="16" height="8"/><rect x="52" y="96" width="8" height="16"/><rect x="108" y="96" width="8" height="16"/><rect x="128" y="96" width="16" height="8"/><rect x="154" y="96" width="12" height="8"/>
                    <rect x="52" y="124" width="16" height="8"/><rect x="76" y="120" width="8" height="16"/><rect x="96" y="124" width="16" height="8"/><rect x="124" y="124" width="24" height="24" fill="none" stroke="#0F172A" stroke-width="5"/><rect x="133" y="133" width="6" height="6"/><rect x="158" y="124" width="10" height="12"/>
                    <rect x="52" y="144" width="8" height="12"/><rect x="68" y="148" width="16" height="8"/><rect x="92" y="144" width="12" height="16"/><rect x="112" y="156" width="16" height="10"/><rect x="138" y="154" width="12" height="12"/><rect x="158" y="146" width="10" height="20"/>
                    <rect x="67" y="67" width="36" height="36" rx="8" fill="#F3C64F"/>
                    <text x="85" y="91" text-anchor="middle" font-family="sans-serif" font-size="18" font-weight="bold" fill="#1E1E1E">R</text>
                </g>
                <text x="160" y="280" text-anchor="middle" font-family="sans-serif" font-size="9" font-weight="bold" fill="#475569">SATU QRIS UNTUK SEMUA PEMBAYARAN</text>
                <text x="160" y="294" text-anchor="middle" font-family="sans-serif" font-size="8" fill="#94A3B8">GoPay • OVO • DANA • ShopeePay • Mobile Banking</text>
            </svg>
        ');
        $activeQrisSrc = !empty($storeQrisUrl) ? $storeQrisUrl : $defaultDummyQris;
    @endphp

    <!-- 4 KARTU STATISTIK UTAMA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5 mb-6">
        <div class="relative overflow-hidden rounded-2xl bg-brand-yellow text-[#1E1E1E] p-6 shadow-xs transition-transform duration-200 hover:-translate-y-0.5">
            <div class="relative z-10 pr-14">
                <div id="stat-total-revenue" class="text-2xl sm:text-[26px] font-extrabold tracking-tight leading-tight">
                    Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                </div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider mt-1.5 opacity-80">
                    Total Pendapatan
                </div>
                <div class="mt-4 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-black/10 text-[#1E1E1E] text-[11px] font-extrabold">
                    <i class="bi bi-check-circle-fill text-[10px]"></i>
                    <span>Pembayaran Lunas</span>
                </div>
            </div>
            <i class="bi bi-wallet2 absolute right-5 top-1/2 -translate-y-1/2 text-5xl sm:text-6xl text-[#1E1E1E]/15 pointer-events-none select-none"></i>
        </div>

        <div class="relative overflow-hidden rounded-2xl bg-brand-pink text-white p-6 shadow-xs transition-transform duration-200 hover:-translate-y-0.5">
            <div class="relative z-10 pr-14">
                <div id="stat-active-units" class="text-2xl sm:text-[26px] font-extrabold tracking-tight leading-tight">
                    {{ number_format($activeUnits, 0, ',', '.') }} Unit
                </div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider mt-1.5 text-white/90">
                    Sedang Disewa
                </div>
                <div class="mt-4 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/20 text-white text-[11px] font-extrabold">
                    <i class="bi bi-arrow-up-right text-[10px]"></i>
                    <span>Unit Berjalan</span>
                </div>
            </div>
            <i class="bi bi-car-front-fill absolute right-5 top-1/2 -translate-y-1/2 text-5xl sm:text-6xl text-white/20 pointer-events-none select-none"></i>
        </div>

        <div class="relative overflow-hidden rounded-2xl bg-[#1E1E1E] dark:bg-slate-800 dark:border dark:border-white/10 text-white p-6 shadow-xs transition-transform duration-200 hover:-translate-y-0.5">
            <div class="relative z-10 pr-14">
                <div id="stat-pending-count" class="text-2xl sm:text-[26px] font-extrabold tracking-tight leading-tight">
                    {{ number_format($pendingCount, 0, ',', '.') }} Pesanan
                </div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider mt-1.5 text-white/80">
                    Menunggu Konfirmasi
                </div>
                <div class="mt-4 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/15 text-brand-yellow text-[11px] font-extrabold">
                    <i class="bi bi-hourglass-split text-[10px]"></i>
                    <span>Cek Bukti QRIS</span>
                </div>
            </div>
            <i class="bi bi-qr-code-scan absolute right-5 top-1/2 -translate-y-1/2 text-5xl sm:text-6xl text-white/15 pointer-events-none select-none"></i>
        </div>

        <div class="relative overflow-hidden rounded-2xl bg-emerald-500 text-white p-6 shadow-xs transition-transform duration-200 hover:-translate-y-0.5">
            <div class="relative z-10 pr-14">
                <div id="stat-ready-units" class="text-2xl sm:text-[26px] font-extrabold tracking-tight leading-tight">
                    {{ number_format($readyUnits, 0, ',', '.') }} Unit
                </div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider mt-1.5 text-white/90">
                    Stok Unit Siap
                </div>
                <div class="mt-4 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/20 text-white text-[11px] font-extrabold">
                    <i class="bi bi-shield-check text-[10px]"></i>
                    <span>Armada Ready</span>
                </div>
            </div>
            <i class="bi bi-check-circle-fill absolute right-5 top-1/2 -translate-y-1/2 text-5xl sm:text-6xl text-white/20 pointer-events-none select-none"></i>
        </div>
    </div>

    <!-- BARIS TENGAH: RINGKASAN ARMADA & UPLOAD FOTO QRIS TOKO -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3 mb-5">
                    <div>
                        <h2 class="text-base font-extrabold text-brand-ink">Ringkasan Operasional &amp; Armada</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Rekap ketersediaan unit dan antrean verifikasi hari ini</p>
                    </div>
                    <span id="stat-total-fleet" class="px-3 py-1 rounded-full bg-brand-canvas text-[11px] font-extrabold text-brand-ink">
                        Total {{ $totalFleet }} Armada
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">
                    <div class="bg-brand-canvas rounded-2xl p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold text-gray-500">Siap Disewa</span>
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        </div>
                        <p id="summary-ready-units" class="text-xl font-extrabold text-brand-ink">{{ $readyUnits }} Unit</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">Kondisi bersih &amp; siap jalan</p>
                    </div>

                    <div class="bg-brand-canvas rounded-2xl p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold text-gray-500">Sedang Jalan</span>
                            <span class="w-2.5 h-2.5 rounded-full bg-brand-pink"></span>
                        </div>
                        <p id="summary-active-units" class="text-xl font-extrabold text-brand-ink">{{ $activeUnits }} Unit</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">Dalam masa sewa aktif</p>
                    </div>

                    <div class="bg-brand-canvas rounded-2xl p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold text-gray-500">Perawatan</span>
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        </div>
                        <p id="summary-maintenance-units" class="text-xl font-extrabold text-brand-ink">{{ $maintenanceUnits }} Unit</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">Servis rutin berkala</p>
                    </div>
                </div>
            </div>

            <div class="pt-3 flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.transactions') }}" data-admin-spa
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-brand-pink hover:bg-brand-pinkHover text-white text-xs font-extrabold transition">
                    <i class="bi bi-qr-code-scan"></i> Buka Scan QR &amp; Transaksi
                </a>

                <a href="{{ route('admin.vehicles.index') }}" data-admin-spa
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-brand-canvas hover:opacity-85 text-brand-ink text-xs font-extrabold transition">
                    <i class="bi bi-car-front"></i> Kelola Armada
                </a>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-3xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-extrabold text-brand-ink">Foto QRIS Pembayaran</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Gambar QRIS ini otomatis tampil di semua Nota Digital penyewa</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[10px] font-extrabold">
                        Aktif
                    </span>
                </div>

                <form id="store-qris-form" onsubmit="event.preventDefault()">
                    <input type="file" id="store-qris-input" name="qris_image" accept="image/*" class="hidden"
                           onchange="uploadStoreQrisApi(this)">
                </form>

                <div onclick="document.getElementById('store-qris-input').click()"
                     class="bg-brand-canvas hover:opacity-95 rounded-2xl p-4 flex flex-col items-center justify-center text-center cursor-pointer transition min-h-[195px]">
                    <div class="flex flex-col items-center gap-2">
                        <img id="store-qris-preview" src="{{ $activeQrisSrc }}" alt="QRIS Toko" class="w-40 h-40 object-contain rounded-2xl bg-white p-2 shadow-2xs border border-gray-200/70">
                        <span class="text-[11px] font-bold text-brand-pink">Klik gambar untuk mengganti foto QRIS</span>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between gap-2">
                <button type="button" onclick="document.getElementById('store-qris-input').click()"
                    class="flex-1 py-2.5 px-4 rounded-full bg-brand-yellow hover:opacity-90 active:scale-95 text-[#1E1E1E] text-xs font-extrabold transition cursor-pointer">
                    <i class="bi bi-upload mr-1"></i> Upload / Ganti QRIS
                </button>

                <div id="btn-reset-qris-wrap" class="{{ !empty($storeQrisUrl) ? '' : 'hidden' }}">
                    <button type="button" onclick="resetStoreQrisApi()"
                        class="py-2.5 px-3.5 rounded-full bg-brand-canvas hover:opacity-85 text-gray-500 text-xs font-extrabold transition cursor-pointer">
                        Reset Default
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- RINGKASAN AKTIVITAS TERBARU -->
    <div class="bg-white rounded-3xl p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-extrabold text-brand-ink">Aktivitas Penyewaan Terbaru</h2>
                <p class="text-xs text-gray-400 mt-0.5">Pantauan cepat pesanan masuk terbaru</p>
            </div>
            <a href="{{ route('admin.transactions') }}" data-admin-spa
               class="text-xs font-extrabold text-brand-pink hover:underline">
                Lihat Semua &amp; Scan QR →
            </a>
        </div>

        <div id="recent-rentals-list" class="space-y-2.5">
            @forelse(($recentRentals ?? []) as $idx => $item)
                @php
                    $isPaid    = ($item->payment?->payment_status === 'paid');
                    $rawMethod = (string) ($item->payment?->payment_method ?? '');
                    $hasProof  = !empty($item->payment?->proof_image)
                        || (str_contains($rawMethod, '|') && trim(explode('|', $rawMethod, 2)[1]) !== '');

                    $rentalItems = method_exists($item, 'items') ? $item->items : collect();
                    $totalItemUnits = $rentalItems->sum(fn ($row) => max(1, (int) ($row->qty ?? $row->quantity ?? 1)));
                    $firstItemName  = $rentalItems->first()?->vehicle?->name ?? ($item->vehicle->name ?? 'Unit');
                    $vehicleSummary = $totalItemUnits > 1
                        ? "{$firstItemName} (+" . ($totalItemUnits - 1) . " Unit Lainnya)"
                        : ($item->summary_vehicle_name ?? $firstItemName);
                @endphp
                <div class="bg-brand-canvas rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-extrabold text-brand-pink">{{ $item->booking_code }}</span>
                                @if($isPaid)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                        Lunas
                                    </span>
                                @elseif($hasProof)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-500/15 text-blue-600 dark:text-blue-400">
                                        Menunggu Konfirmasi
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-500/15 text-amber-600 dark:text-amber-400">
                                        Menunggu Pembayaran
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs font-bold text-brand-ink mt-0.5">
                                {{ $item->customer_name }} • {{ $vehicleSummary }} ({{ $item->duration_days }} Hari)
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between sm:justify-end gap-4">
                        <a href="{{ route('admin.transactions', ['code' => $item->booking_code]) }}" data-admin-spa
                           class="px-3.5 py-1.5 rounded-full bg-white text-brand-ink text-[11px] font-extrabold hover:opacity-85 transition">
                            Proses
                        </a>
                    </div>
                </div>
            @empty
                <p class="text-xs text-gray-400 text-center py-6">Memuat aktivitas penyewaan terbaru...</p>
            @endforelse
        </div>
    </div>

    <script>
        (function() {
            const DASH_CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || "{{ csrf_token() }}";
            const DEFAULT_DUMMY_QRIS = @json($defaultDummyQris);
            const TRANSACTIONS_BASE_URL = "{{ route('admin.transactions') }}";

            function escDash(str) {
                return String(str || '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[m]));
            }

            async function loadDashboardFromApi() {
                try {
                    const res = await fetch('/api/admin/dashboard', {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' },
                    });
                    const json = await res.json();
                    if (!res.ok) return;

                    const payload = json.data ?? json;
                    const stats = payload.stats || {};

                    const revenue     = Number(stats.revenue ?? stats.total_revenue ?? 0);
                    const activeUnits = Number(stats.rented ?? stats.active_units ?? stats.active_rentals ?? 0);
                    const pendingCnt  = Number(stats.pending ?? stats.waiting_confirmation ?? 0);
                    const readyUnits  = Number(stats.available ?? stats.available_units ?? 0);
                    const maintUnits  = Number(stats.maintenance ?? stats.maintenance_units ?? 0);
                    const totalFleet  = Number(stats.total_fleet ?? stats.total_units ?? (activeUnits + readyUnits + maintUnits));

                    const elRev = document.getElementById('stat-total-revenue');
                    const elAct = document.getElementById('stat-active-units');
                    const elPen = document.getElementById('stat-pending-count');
                    const elRdy = document.getElementById('stat-ready-units');
                    const elTot = document.getElementById('stat-total-fleet');
                    const sumRdy = document.getElementById('summary-ready-units');
                    const sumAct = document.getElementById('summary-active-units');
                    const sumMnt = document.getElementById('summary-maintenance-units');

                    if (elRev) elRev.innerText = 'Rp ' + revenue.toLocaleString('id-ID');
                    if (elAct) elAct.innerText = activeUnits.toLocaleString('id-ID') + ' Unit';
                    if (elPen) elPen.innerText = pendingCnt.toLocaleString('id-ID') + ' Pesanan';
                    if (elRdy) elRdy.innerText = readyUnits.toLocaleString('id-ID') + ' Unit';
                    if (elTot) elTot.innerText = `Total ${totalFleet} Armada`;
                    if (sumRdy) sumRdy.innerText = `${readyUnits} Unit`;
                    if (sumAct) sumAct.innerText = `${activeUnits} Unit`;
                    if (sumMnt) sumMnt.innerText = `${maintUnits} Unit`;

                    const qrisUrl = payload.store_qris_url ?? payload.storeQrisUrl ?? null;
                    const qrisImg = document.getElementById('store-qris-preview');
                    const resetWrap = document.getElementById('btn-reset-qris-wrap');
                    if (qrisImg) {
                        qrisImg.src = qrisUrl || DEFAULT_DUMMY_QRIS;
                    }
                    if (resetWrap) {
                        resetWrap.classList.toggle('hidden', !qrisUrl);
                    }

                    const recentList = payload.recent_rentals ?? payload.recent_transactions ?? [];
                    const container = document.getElementById('recent-rentals-list');
                    if (container) {
                        if (!Array.isArray(recentList) || recentList.length === 0) {
                            container.innerHTML = `<p class="text-xs text-gray-400 text-center py-6">Belum ada transaksi penyewaan masuk.</p>`;
                        } else {
                            container.innerHTML = recentList.map(item => {
                                const statusRaw = String(item.status || 'pending').toLowerCase();
                                const isPaid = (item.payment?.payment_status === 'paid') || ['active', 'completed', 'disewa', 'aktif', 'selesai'].includes(statusRaw);
                                const rawMethod = String(item.payment?.payment_method || '');
                                const hasProof = Boolean(
                                    item.payment_proof_url ||
                                    item.payment_proof ||
                                    item.payment?.proof_image ||
                                    item.payment?.proof_path ||
                                    (rawMethod.includes('|') && rawMethod.split('|')[1]?.trim())
                                );

                                let vehicleName = item.vehicle?.name || item.vehicle_name || 'Unit';
                                if (Array.isArray(item.items) && item.items.length > 0) {
                                    const firstItemName = item.items[0].vehicle_name || item.items[0].vehicle?.name || vehicleName;
                                    const totalItemUnits = item.items.reduce(
                                        (sum, row) => sum + Math.max(1, Number(row.qty ?? row.quantity ?? 1)),
                                        0
                                    );
                                    vehicleName = totalItemUnits > 1
                                        ? `${firstItemName} (+${totalItemUnits - 1} Unit Lainnya)`
                                        : firstItemName;
                                }

                                let badgeHtml = `
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-500/15 text-amber-600 dark:text-amber-400">
                                        Menunggu Pembayaran
                                    </span>`;
                                if (isPaid) {
                                    badgeHtml = `
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                            Lunas
                                        </span>`;
                                } else if (hasProof) {
                                    badgeHtml = `
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-500/15 text-blue-600 dark:text-blue-400">
                                            Menunggu Konfirmasi
                                        </span>`;
                                }

                                return `
                                    <div class="bg-brand-canvas rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="flex items-center gap-3">
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-mono text-xs font-extrabold text-brand-pink">${escDash(item.booking_code)}</span>
                                                    ${badgeHtml}
                                                </div>
                                                <p class="text-xs font-bold text-brand-ink mt-0.5">
                                                    ${escDash(item.customer_name)} • ${escDash(vehicleName)} (${item.duration_days || 1} Hari)
                                                </p>
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-between sm:justify-end gap-4">
                                            <a href="${TRANSACTIONS_BASE_URL}?code=${encodeURIComponent(item.booking_code)}" data-admin-spa
                                               class="px-3.5 py-1.5 rounded-full bg-white text-brand-ink text-[11px] font-extrabold hover:opacity-85 transition">
                                                Proses
                                            </a>
                                        </div>
                                    </div>
                                `;
                            }).join('');
                        }
                    }
                } catch (err) {
                }
            }

            window.uploadStoreQrisApi = async function(input) {
                if (!input.files || !input.files[0]) return;
                const formData = new FormData();
                formData.append('qris_image', input.files[0]);

                try {
                    const res = await fetch('/api/admin/qris/upload', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': DASH_CSRF,
                        },
                        body: formData,
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        window.RentalinPopup?.show({
                            type: 'failed',
                            title: 'Gagal Upload QRIS',
                            message: json.message || 'Gagal mengunggah gambar QRIS.',
                        });
                        return;
                    }

                    const payload = json.data ?? json;
                    const newUrl = payload.store_qris_url || URL.createObjectURL(input.files[0]);
                    document.getElementById('store-qris-preview').src = newUrl;
                    document.getElementById('btn-reset-qris-wrap')?.classList.remove('hidden');
                    input.value = '';

                    window.RentalinPopup?.show({
                        type: 'success',
                        title: 'QRIS Diperbarui',
                        message: json.message || 'Foto QRIS pembayaran toko berhasil disimpan.',
                    });
                } catch (err) {
                    window.RentalinPopup?.show({
                        type: 'failed',
                        title: 'Kesalahan Jaringan',
                        message: 'Tidak dapat terhubung ke server saat mengunggah QRIS.',
                    });
                }
            };

            window.resetStoreQrisApi = async function() {
                try {
                    const res = await fetch('/api/admin/qris/reset', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': DASH_CSRF,
                        },
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        window.RentalinPopup?.show({
                            type: 'failed',
                            title: 'Gagal Reset QRIS',
                            message: json.message || 'Gagal mereset QRIS ke default.',
                        });
                        return;
                    }

                    document.getElementById('store-qris-preview').src = DEFAULT_DUMMY_QRIS;
                    document.getElementById('btn-reset-qris-wrap')?.classList.add('hidden');

                    window.RentalinPopup?.show({
                        type: 'success',
                        title: 'QRIS Direset',
                        message: json.message || 'Foto QRIS dikembalikan ke QRIS default.',
                    });
                } catch (err) {
                    window.RentalinPopup?.show({
                        type: 'failed',
                        title: 'Kesalahan Jaringan',
                        message: 'Tidak dapat terhubung ke server.',
                    });
                }
            };

            loadDashboardFromApi();
        })();
    </script>
@endsection