@extends('layouts.admin')

@section('title', 'Transaksi & Scan QR')
@section('page-title', 'Transaksi & Scan QR')

@section('content')
    @php
        $rentalCollection = isset($rentals) ? collect($rentals) : collect();
        $normalizedRentals = $rentalCollection->map(function ($r) {
            $statusRaw   = strtolower($r->status ?? 'pending');
            $isCompleted = $statusRaw === 'completed';
            $isPickedUp  = in_array($statusRaw, ['active', 'completed', 'disewa', 'aktif', 'selesai']);
            $isPaid      = ($r->payment?->payment_status === 'paid') || $isPickedUp;
            $rawMethod   = (string) ($r->payment?->payment_method ?? '');
            $isRejected  = !$isPaid && (
                str_starts_with($rawMethod, 'QRIS_REJECTED') ||
                ($r->payment?->payment_status === 'expired') ||
                $statusRaw === 'cancelled'
            );

            $proofRaw = $r->payment_proof ?? null;
            $proofUrl = null;
            if (!empty($proofRaw)) {
                $proofUrl = (str_starts_with($proofRaw, 'http') || str_starts_with($proofRaw, 'data:'))
                    ? $proofRaw
                    : asset('storage/' . $proofRaw);
            }

            return [
                'id'              => $r->id ?? 0,
                'booking_code'    => $r->booking_code ?? 'RNTL-DEMO01',
                'customer_name'   => $r->customer_name ?? 'Pelanggan',
                'customer_phone'  => $r->customer_phone ?? '-',
                'vehicle_name'    => $r->vehicle?->name ?? 'Unit Armada',
                'license_plate'   => $r->vehicle?->license_plate ?? '',
                'pickup_date'     => isset($r->pickup_date) ? \Carbon\Carbon::parse($r->pickup_date)->format('Y-m-d H:i:s') : date('Y-m-d H:i:s'),
                'duration_days'   => (int) ($r->duration_days ?? 1),
                'total_amount'    => (int) ($r->total_price ?? 0),
                'payment_proof'   => $proofUrl,
                'is_paid'         => $isPaid,
                'is_rejected'     => $isRejected,
                'is_picked_up'    => $isPickedUp,
                'is_completed'    => $isCompleted,
                'collateral_type' => $r->collateral_type ?? null,
            ];
        })->values();

        $initialCode = !empty($selectedCode)
            ? $selectedCode
            : ($normalizedRentals[0]['booking_code'] ?? '');
    @endphp

    <!-- PANEL SCAN & CEK TRANSAKSI -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-7">
        <!-- KIRI: SCAN QR / CARI KODE BOOKING -->
        <div class="lg:col-span-5 bg-white rounded-3xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-extrabold text-brand-ink">Scan QR Nota Digital</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Pindai QR nota pelanggan atau ketik kode booking</p>
                    </div>
                    <div class="w-10 h-10 rounded-2xl bg-brand-yellowSoft text-brand-ink flex items-center justify-center text-base flex-shrink-0">
                        <i class="bi bi-qr-code"></i>
                    </div>
                </div>

                <button type="button" onclick="toggleCameraPreview()"
                    class="w-full py-3 px-4 rounded-full bg-brand-yellow hover:opacity-90 active:scale-95 text-[#1E1E1E] text-xs font-extrabold flex items-center justify-center gap-2 transition-all cursor-pointer mb-4">
                    <i class="bi bi-camera-video-fill"></i> <span id="cam-btn-label">Buka Kamera Scan</span>
                </button>

                <div id="qr-camera-box" class="hidden bg-brand-canvas rounded-2xl p-4 mb-4 text-center">
                    <div id="qr-reader-viewport" class="w-full overflow-hidden rounded-xl bg-black mb-2"></div>
                    <p class="text-[11px] text-gray-500">Arahkan QR / Barcode Nota Digital pelanggan ke kamera</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-brand-ink mb-2">Atau Masukkan Kode Booking</label>
                <form onsubmit="lookupBookingFromInput(event)" class="flex items-center gap-2">
                    <input type="text" id="scan-code-input" value="{{ $initialCode }}"
                        placeholder="RNTL-XXXXXX"
                        class="flex-1 rounded-full px-4 py-3 font-mono text-xs font-extrabold uppercase">
                    <button type="submit"
                        class="px-5 py-3 rounded-full bg-brand-pink hover:bg-brand-pinkHover active:scale-95 text-white text-xs font-extrabold transition-all cursor-pointer">
                        Cek
                    </button>
                </form>
            </div>
        </div>

        <!-- KANAN: DETAIL TRANSAKSI & TOMBOL KONFIRMASI -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400">Kode Transaksi</p>
                        <h3 id="detail-booking-code" class="font-mono text-xl font-extrabold text-brand-pink mt-0.5">
                            {{ $initialCode ?: '-' }}
                        </h3>
                    </div>

                    <div class="flex items-center gap-2">
                        <span id="detail-status-badge"
                            class="px-3 py-1 rounded-full text-[11px] font-extrabold uppercase bg-amber-500/15 text-amber-600 dark:text-amber-400">
                            Menunggu Pembayaran
                        </span>
                        <a id="detail-invoice-link"
                           href="{{ $initialCode ? route('admin.invoice', $initialCode) : '#' }}"
                           target="_blank"
                           title="Buka Nota Digital"
                           class="w-8 h-8 rounded-full bg-brand-canvas hover:opacity-85 text-brand-ink flex items-center justify-center transition">
                            <i class="bi bi-box-arrow-up-right text-xs"></i>
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                    <div class="bg-brand-canvas rounded-2xl p-3.5">
                        <p class="text-[11px] font-semibold text-gray-400">Penyewa</p>
                        <p id="detail-customer-name" class="text-sm font-extrabold text-brand-ink mt-0.5">-</p>
                        <p id="detail-customer-phone" class="text-xs text-gray-500 mt-0.5">-</p>
                    </div>

                    <div class="bg-brand-canvas rounded-2xl p-3.5">
                        <p class="text-[11px] font-semibold text-gray-400">Unit Armada</p>
                        <p id="detail-vehicle-name" class="text-sm font-extrabold text-brand-ink mt-0.5">-</p>
                        <p id="detail-schedule-info" class="text-xs text-gray-500 mt-0.5">-</p>
                    </div>
                </div>
            </div>

            <!-- BARIS BAWAH: TOTAL TAGIHAN (KIRI) & STATUS SEJAJAR + TOMBOL SELESAIKAN DI BAWAHNYA (KANAN) -->
            <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="flex-shrink-0">
                    <p class="text-[11px] font-semibold text-gray-400">Total Tagihan</p>
                    <p id="detail-total-amount" class="text-xl sm:text-2xl font-extrabold text-brand-ink whitespace-nowrap leading-tight mt-0.5">Rp 0</p>
                    <p id="detail-collateral-info" class="hidden text-[11px] font-bold text-emerald-600 dark:text-emerald-400 mt-1 whitespace-nowrap"></p>
                </div>

                <div class="w-full sm:w-auto sm:ml-auto flex flex-col gap-2">
                    <!-- BARIS ATAS (SEJAJAR): PEMBAYARAN & DIAMBIL -->
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" id="btn-confirm-payment" onclick="openConfirmPaymentModal()"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-brand-pink hover:bg-brand-pinkHover active:scale-95 text-white text-xs font-extrabold whitespace-nowrap transition-all cursor-pointer">
                            <i id="icon-confirm-payment" class="bi bi-check2-circle"></i>
                            <span id="label-confirm-payment">Konfirmasi Bayar</span>
                        </button>

                        <button type="button" id="btn-confirm-pickup" onclick="openConfirmPickupModal()" disabled
                            title="Konfirmasi pembayaran terlebih dahulu"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-gray-200 dark:bg-white/10 text-gray-400 text-xs font-extrabold whitespace-nowrap cursor-not-allowed transition-all">
                            <i id="icon-confirm-pickup" class="bi bi-lock-fill"></i>
                            <span id="label-confirm-pickup">Konfirmasi Ambil</span>
                        </button>
                    </div>

                    <!-- BARIS BAWAH (TUMPUK SEJAJAR): SELESAIKAN & KEMBALI -->
                    <button type="button" id="btn-confirm-return" onclick="submitConfirmReturn()"
                        class="hidden w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white text-xs font-extrabold whitespace-nowrap transition-all cursor-pointer">
                        <i class="bi bi-arrow-return-left"></i>
                        <span>Selesaikan &amp; Kembali</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- HEADER, GLOBAL SEARCH BAR & FILTER -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 mb-4">
        <div>
            <h2 class="text-sm sm:text-base font-extrabold text-brand-ink">Daftar Transaksi Penyewaan</h2>
            <p class="text-xs text-gray-400">
                Menampilkan <strong id="tx-visible-count" class="text-brand-ink">{{ count($normalizedRentals) }}</strong> dari <strong id="tx-total-count" class="text-brand-ink">{{ count($normalizedRentals) }}</strong> transaksi
            </p>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <button type="button" id="btn-refresh-transactions" onclick="refreshTransactionsData()"
                    title="Muat Ulang Data Transaksi"
                    class="w-10 h-10 rounded-full bg-white hover:bg-brand-canvas/80 active:scale-90 text-brand-ink border border-gray-200/80 dark:border-white/10 shadow-2xs flex items-center justify-center transition-all duration-150 cursor-pointer flex-shrink-0">
                    <i id="icon-refresh-transactions" class="bi bi-arrow-clockwise text-base transition-transform duration-500"></i>
                </button>

                <div class="flex-1 sm:flex-initial">
                    <x-search-bar
                        id="tx-search-input"
                        placeholder="Cari kode, penyewa, unit, plat..."
                        oninput="filterTransactionsTable"
                        widthClass="w-full sm:w-72"
                    />
                </div>

            <div class="flex items-center gap-2.5">
                <div class="w-44">
                    <x-datepicker name="filter_date" id="tx-filter-date" :value="request('date', date('Y-m-d'))" />
                </div>
                <div class="w-44">
                    <x-select
                        name="filter_status"
                        id="tx-filter-status"
                        :options="[
                            'all' => 'Semua Status',
                            'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
                            'menunggu_pembayaran' => 'Menunggu Pembayaran',
                            'siap_diambil' => 'Lunas / Siap Diambil',
                            'disewa' => 'Sedang Disewa',
                            'selesai' => 'Selesai',
                            'ditolak' => 'Pembayaran Ditolak',
                        ]"
                        selected="all"
                        onchange="filterTransactionsTable"
                    />
                </div>
            </div>
        </div>
    </div>

    <x-table id="transactions-table" :headers="[
        ['label' => 'Kode Booking', 'sortable' => true],
        ['label' => 'Penyewa', 'sortable' => true],
        ['label' => 'Armada', 'sortable' => true],
        ['label' => 'Jadwal & Durasi', 'sortable' => true],
        ['label' => 'Total Bayar', 'sortable' => true],
        ['label' => 'Status', 'sortable' => true],
        ['label' => 'Aksi', 'sortable' => false, 'align' => 'right'],
    ]">
        @foreach($normalizedRentals as $item)
           @php
                $rowState = $item['is_completed']
                    ? 'selesai'
                    : ($item['is_picked_up']
                        ? 'disewa'
                        : ($item['is_paid']
                            ? 'siap_diambil'
                            : (!empty($item['is_rejected'])
                                ? 'ditolak'
                                : (!empty($item['payment_proof']) ? 'menunggu_konfirmasi' : 'menunggu_pembayaran'))));
                $searchHaystack = strtolower(
                    $item['booking_code'] . ' ' .
                    $item['customer_name'] . ' ' .
                    $item['customer_phone'] . ' ' .
                    $item['vehicle_name'] . ' ' .
                    $item['license_plate']
                );
            @endphp
            <tr data-code="{{ $item['booking_code'] }}"
                data-state="{{ $rowState }}"
                data-search="{{ $searchHaystack }}"
                onclick="selectTransactionByCode('{{ $item['booking_code'] }}')"
                class="rental-row cursor-pointer hover:bg-brand-canvas/40 transition">
                <td class="py-3.5 pl-5 pr-2" onclick="event.stopPropagation()">
                    <input type="checkbox" class="w-4 h-4 rounded bg-brand-canvas accent-brand-pink cursor-pointer">
                </td>
                <td class="py-3.5 px-4 font-mono font-extrabold text-brand-pink" data-sort="{{ $item['booking_code'] }}">
                    {{ $item['booking_code'] }}
                </td>
                <td class="py-3.5 px-4" data-sort="{{ $item['customer_name'] }}">
                    <p class="font-bold text-brand-ink">{{ $item['customer_name'] }}</p>
                    <p class="text-[11px] text-gray-400" data-format-phone="{{ $item['customer_phone'] }}">{{ $item['customer_phone'] }}</p>
                </td>
                <td class="py-3.5 px-4" data-sort="{{ $item['vehicle_name'] }}">
                    <p class="font-bold text-brand-ink">{{ $item['vehicle_name'] }}</p>
                    @if(!empty($item['license_plate']))
                        <x-badge variant="plate" class="mt-1 !text-[10px] !py-0.5 !px-2">{{ $item['license_plate'] }}</x-badge>
                    @endif
                </td>
                <td class="py-3.5 px-4 text-xs text-gray-500" data-sort="{{ $item['pickup_date'] }}">
                    <p class="font-semibold text-brand-ink" data-format-date="{{ $item['pickup_date'] }}" data-date-mode="short">
                        {{ $item['pickup_date'] }}
                    </p>
                    <p class="text-[11px] text-gray-400">{{ $item['duration_days'] }} Hari</p>
                </td>
                <td class="py-3.5 px-4 font-extrabold text-brand-ink" data-sort="{{ $item['total_amount'] }}" data-format-rupiah="{{ $item['total_amount'] }}">
                    Rp {{ number_format($item['total_amount'], 0, ',', '.') }}
                </td>
                <td class="py-3.5 px-4" data-sort="{{ $rowState }}">
                    @if($rowState === 'selesai')
                        <x-badge variant="neutral" :dot="true" class="row-status-badge">Selesai</x-badge>
                    @elseif($rowState === 'disewa')
                        <x-badge variant="success" :dot="true" class="row-status-badge">Sedang Disewa</x-badge>
                    @elseif($rowState === 'siap_diambil')
                        <x-badge variant="success" :dot="true" class="row-status-badge">Siap Diambil</x-badge>
                    @elseif($rowState === 'ditolak')
                        <x-badge variant="danger" :dot="true" class="row-status-badge">Pembayaran Ditolak</x-badge>
                    @elseif($rowState === 'menunggu_konfirmasi')
                        <x-badge variant="info" :dot="true" class="row-status-badge">Menunggu Konfirmasi</x-badge>
                    @else
                        <x-badge variant="warning" :dot="true" class="row-status-badge">Menunggu Pembayaran</x-badge>
                    @endif
                </td>
                <td class="py-3.5 px-4 text-right" onclick="event.stopPropagation()">
                    <button type="button" onclick="selectTransactionByCode('{{ $item['booking_code'] }}')"
                        class="px-3.5 py-1.5 rounded-full bg-brand-canvas hover:opacity-85 text-brand-ink text-[11px] font-extrabold transition cursor-pointer">
                        Pilih
                    </button>
                </td>
            </tr>
        @endforeach
        <tr id="tx-empty-row" data-empty-row="true" class="{{ count($normalizedRentals) === 0 ? '' : 'hidden' }}">
            <td colspan="8" class="py-10 text-center text-xs text-gray-400">
                Memuat data transaksi...
            </td>
        </tr>
    </x-table>

    <!-- POP-UP 1: VERIFIKASI PEMBAYARAN -->
    <div id="confirmPaymentModal" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-md max-h-[90vh] overflow-y-auto p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-2xl bg-brand-pinkSoft text-brand-pink flex items-center justify-center text-base">
                        <i class="bi bi-shield-check"></i>
                    </span>
                    <div>
                        <h3 class="text-base font-extrabold text-brand-ink">Verifikasi Pembayaran</h3>
                        <p class="text-[11px] text-gray-400">Periksa bukti bayar &amp; pastikan dana sudah masuk</p>
                    </div>
                </div>
                <button type="button" onclick="RentalinUI.closeModal('confirmPaymentModal')"
                    class="w-8 h-8 rounded-full bg-brand-canvas text-gray-500 hover:text-brand-ink flex items-center justify-center transition cursor-pointer">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <div class="bg-brand-canvas rounded-2xl p-4 mb-4 space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-gray-500">Kode Booking</span>
                    <span id="pay-modal-code" class="font-mono font-extrabold text-brand-pink">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Penyewa</span>
                    <span id="pay-modal-customer" class="font-bold text-brand-ink">-</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-500">Status Pembayaran</span>
                    <span id="pay-modal-status-pill" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-blue-500/15 text-blue-600 dark:text-blue-400">
                        Menunggu Konfirmasi
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Nominal Pembayaran</span>
                    <span id="pay-modal-amount" class="font-extrabold text-brand-ink">Rp 0</span>
                </div>
            </div>

            <div class="bg-brand-canvas rounded-2xl p-3.5 mb-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-extrabold text-brand-ink">Bukti Pembayaran Terunggah</span>
                    <button type="button" id="pay-modal-zoom-btn" onclick="openProofLightbox()"
                        class="text-[11px] font-extrabold text-brand-pink hover:underline cursor-pointer">
                        Perbesar Foto
                    </button>
                </div>

                <div id="pay-modal-proof-wrap" class="bg-white rounded-xl p-2 flex items-center justify-center">
                    <img id="pay-modal-proof-img" src="" alt="Bukti Pembayaran" onclick="openProofLightbox()"
                         class="max-h-52 w-auto rounded-lg object-contain cursor-zoom-in">
                </div>

                <div id="pay-modal-no-proof" class="hidden bg-white rounded-xl p-4 text-center">
                    <p class="text-xs font-bold text-amber-600 dark:text-amber-400">Status Masih Menunggu Pembayaran</p>
                    <p class="text-[11px] text-gray-500 mt-1">Penyewa belum mengunggah foto bukti pembayaran.</p>
                </div>
            </div>

            <label id="legal-payment-label" class="flex items-start gap-3 bg-brand-canvas rounded-2xl p-3.5 mb-5 cursor-pointer select-none">
                <input type="checkbox" id="legal-payment-checkbox" onchange="toggleLegalPaymentButton()"
                    class="mt-0.5 w-4 h-4 rounded accent-brand-pink cursor-pointer flex-shrink-0">
                <span class="text-[11px] text-gray-600 leading-relaxed">
                    Saya menyatakan bahwa <strong>pembayaran telah diterima dan dilakukan secara sah</strong> sesuai aturan dan ketentuan transaksi yang berlaku di Rentalin.
                </span>
            </label>

            <div class="flex items-center gap-2">
                <button type="button" onclick="RentalinUI.closeModal('confirmPaymentModal')"
                    class="py-3 px-4 rounded-full bg-brand-canvas hover:opacity-85 text-brand-ink text-xs font-extrabold transition cursor-pointer">
                    Batal
                </button>
                <button type="button" id="btn-reject-legal-payment" onclick="submitRejectPayment()"
                    class="flex-1 py-3 px-3 rounded-full bg-brand-pinkSoft hover:bg-brand-pink text-brand-pink hover:text-white text-xs font-extrabold transition cursor-pointer">
                    Tolak Bukti
                </button>
                <button type="button" id="btn-submit-legal-payment" onclick="submitConfirmPayment()" disabled
                    class="flex-[1.5] py-3 px-4 rounded-full bg-gray-200 dark:bg-white/10 text-gray-400 text-xs font-extrabold cursor-not-allowed transition-all">
                    Konfirmasi Sah
                </button>
            </div>
        </div>
    </div>

    <div id="proofLightboxModal" onclick="RentalinUI.closeModal('proofLightboxModal')" class="fixed inset-0 bg-black/80 backdrop-blur-xs z-[70] hidden flex items-center justify-center p-4 cursor-zoom-out">
        <img id="proof-lightbox-img" src="" alt="Bukti Pembayaran Penuh" class="max-w-full max-h-[88vh] rounded-2xl shadow-2xl object-contain bg-white">
    </div>

    <!-- POP-UP 2: KONFIRMASI PENGAMBILAN & UPLOAD JAMINAN -->
    <div id="confirmPickupModal" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-md max-h-[90vh] overflow-y-auto p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-2xl bg-brand-yellowSoft text-brand-ink flex items-center justify-center text-base">
                        <i class="bi bi-person-vcard-fill"></i>
                    </span>
                    <div>
                        <h3 class="text-base font-extrabold text-brand-ink">Konfirmasi Pengambilan Unit</h3>
                        <p class="text-[11px] text-gray-400">Unggah foto identitas / dokumen jaminan penyewa</p>
                    </div>
                </div>
                <button type="button" onclick="RentalinUI.closeModal('confirmPickupModal')"
                    class="w-8 h-8 rounded-full bg-brand-canvas text-gray-500 hover:text-brand-ink flex items-center justify-center transition cursor-pointer">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <form id="confirmPickupForm" onsubmit="submitConfirmPickup(event)" class="space-y-4">
                <div class="bg-brand-canvas rounded-2xl p-3.5 text-xs flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-bold uppercase text-gray-400">Penyerahan Unit</p>
                        <p id="pickup-modal-vehicle" class="font-extrabold text-brand-ink mt-0.5">-</p>
                    </div>
                    <span id="pickup-modal-code" class="font-mono font-extrabold text-brand-pink">-</span>
                </div>

                <div>
                    <x-select
                        name="collateral_type"
                        id="pickup-collateral-type"
                        label="Jenis Bukti Jaminan"
                        :options="[
                            'KTP Asli' => 'KTP Asli',
                            'SIM A / SIM C' => 'SIM A / SIM C',
                            'STNK & Motor Jaminan' => 'STNK & Motor Jaminan',
                            'Paspor / Identitas Lain' => 'Paspor / Identitas Lain',
                        ]"
                        selected="KTP Asli"
                    />
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-brand-ink mb-1.5">
                        Upload File Bukti Jaminan (KTP / SIM / Dokumen)
                    </label>
                    <input type="file" id="collateral-file-input" name="collateral_file" accept="image/*,.pdf" required class="hidden" onchange="previewCollateralFile(this)">

                    <div onclick="document.getElementById('collateral-file-input').click()"
                         class="bg-brand-canvas hover:opacity-95 rounded-2xl p-5 text-center cursor-pointer transition">
                        <div id="collateral-placeholder" class="flex flex-col items-center justify-center">
                            <div class="w-10 h-10 rounded-2xl bg-white text-brand-pink flex items-center justify-center text-base mb-2">
                                <i class="bi bi-cloud-arrow-up-fill"></i>
                            </div>
                            <p class="text-xs font-bold text-brand-ink">Klik untuk unggah foto jaminan</p>
                            <p class="text-[10px] text-gray-400 mt-0.5">Foto KTP, SIM, atau serah terima kunci</p>
                        </div>

                        <div id="collateral-preview-wrap" class="hidden flex-col items-center gap-2">
                            <img id="collateral-preview-img" src="" alt="Preview Jaminan" class="max-h-40 rounded-xl object-contain bg-white">
                            <span id="collateral-file-name" class="text-[11px] font-bold text-brand-pink"></span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 pt-1">
                    <button type="button" onclick="RentalinUI.closeModal('confirmPickupModal')"
                        class="flex-1 py-3 rounded-full bg-brand-canvas hover:opacity-85 text-brand-ink text-xs font-extrabold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btn-submit-pickup"
                        class="flex-[2] py-3 rounded-full bg-brand-pink hover:bg-brand-pinkHover active:scale-95 text-white text-xs font-extrabold transition-all cursor-pointer">
                        Konfirmasi Unit Diambil
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        var TX_STORAGE_BASE = "{{ asset('storage') }}";

        function escTxHtml(str) {
            return String(str || '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        function normalizeApiRental(r) {
            const statusRaw   = String(r.status || 'pending').toLowerCase();
            const isCompleted = Boolean(r.is_completed) || statusRaw === 'completed';
            const isPickedUp  = Boolean(r.is_picked_up) || ['active', 'completed', 'disewa', 'aktif', 'selesai'].includes(statusRaw);
            const isPaid      = Boolean(r.is_paid) || (r.payment?.payment_status === 'paid') || isPickedUp;
            const rawMethod   = String(r.payment?.payment_method || '');
            const isRejected  = !isPaid && (
                Boolean(r.is_rejected) ||
                rawMethod.startsWith('QRIS_REJECTED') ||
                r.payment?.payment_status === 'expired' ||
                statusRaw === 'cancelled'
            );

            let proofUrl = r.payment_proof_url || r.payment_proof || null;
            if (proofUrl && !String(proofUrl).startsWith('http') && !String(proofUrl).startsWith('data:')) {
                proofUrl = `${TX_STORAGE_BASE}/${proofUrl}`;
            }

            return {
                id:              r.id ?? 0,
                booking_code:    r.booking_code ?? 'RNTL-DEMO01',
                customer_name:   r.customer_name ?? 'Pelanggan',
                customer_phone:  r.customer_phone ?? '-',
                vehicle_name:    r.vehicle?.name ?? r.vehicle_name ?? 'Unit Armada',
                license_plate:   r.vehicle?.license_plate ?? r.license_plate ?? '',
                pickup_date:     r.pickup_date ?? '',
                duration_days:   Number(r.duration_days ?? 1),
                total_amount:    Number(r.total_price ?? r.total_amount ?? 0),
                payment_proof:   proofUrl,
                is_paid:         isPaid,
                is_rejected:     isRejected,
                is_picked_up:    isPickedUp,
                is_completed:    isCompleted,
                collateral_type: r.collateral_type ?? null,
            };
        }

        (function() {
            const TX_CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || "{{ csrf_token() }}";
            window.TX_CSRF = TX_CSRF;
            window.dashboardRentals = @json($normalizedRentals);

            const requestedCode = String(@json($initialCode) || '').toUpperCase();
            const preselected = window.dashboardRentals.find(r => r.booking_code.toUpperCase() === requestedCode);
            window.selectedRental = preselected || window.dashboardRentals[0] || null;
            window.html5QrScanner = null;
        })();

        function notifyPopup(type, title, message) {
            if (window.RentalinPopup) {
                window.RentalinPopup.show({
                    type: type,
                    title: title,
                    message: message,
                    duration: 4000,
                });
            }
        }

        function getRentalState(rental) {
            if (rental.is_completed) return 'selesai';
            if (rental.is_picked_up) return 'disewa';
            if (rental.is_paid) return 'siap_diambil';
            if (rental.is_rejected) return 'ditolak';
            if (rental.payment_proof) return 'menunggu_konfirmasi';
            return 'menunggu_pembayaran';
        }

        function buildStatusBadgeHtml(state) {
            if (state === 'selesai') {
                return `<span class="row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-gray-200/80 dark:bg-white/10 text-gray-600 dark:text-gray-300"><span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Selesai</span>`;
            }
            if (state === 'disewa') {
                return `<span class="row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-emerald-500/15 text-emerald-600 dark:text-emerald-400"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Sedang Disewa</span>`;
            }
            if (state === 'siap_diambil') {
                return `<span class="row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-emerald-500/15 text-emerald-600 dark:text-emerald-400"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Siap Diambil</span>`;
            }
            if (state === 'ditolak') {
                return `<span class="row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-red-500/15 text-red-600 dark:text-red-400"><span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Pembayaran Ditolak</span>`;
            }
            if (state === 'menunggu_konfirmasi') {
                return `<span class="row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-blue-500/15 text-blue-600 dark:text-blue-400"><span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Menunggu Konfirmasi</span>`;
            }
            return `<span class="row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-amber-500/15 text-amber-600 dark:text-amber-400"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Menunggu Pembayaran</span>`;
        }

        function renderTransactionsTableFromCache() {
            const tbody = document.querySelector('#transactions-table tbody');
            const emptyRow = document.getElementById('tx-empty-row');
            if (!tbody) return;

            tbody.querySelectorAll('tr.rental-row').forEach(r => r.remove());

            const totalEl = document.getElementById('tx-total-count');
            if (totalEl) totalEl.innerText = window.dashboardRentals.length;

            if (emptyRow) {
                const td = emptyRow.querySelector('td');
                if (td) td.innerText = 'Tidak ada transaksi yang cocok dengan pencarian atau filter status.';
            }

            window.dashboardRentals.forEach(item => {
                const rowState = getRentalState(item);
                const searchHaystack = `${item.booking_code} ${item.customer_name} ${item.customer_phone} ${item.vehicle_name} ${item.license_plate}`.toLowerCase();
                const plateHtml = item.license_plate
                    ? `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md font-mono text-[10px] font-extrabold bg-brand-canvas border border-gray-200/80 text-brand-ink mt-1">${escTxHtml(item.license_plate)}</span>`
                    : '';

                const tr = document.createElement('tr');
                tr.dataset.code = item.booking_code;
                tr.dataset.state = rowState;
                tr.dataset.search = searchHaystack;
                tr.className = 'rental-row cursor-pointer hover:bg-brand-canvas/40 transition';
                tr.onclick = () => selectTransactionByCode(item.booking_code);

                tr.innerHTML = `
                    <td class="py-3.5 pl-5 pr-2" onclick="event.stopPropagation()">
                        <input type="checkbox" class="w-4 h-4 rounded bg-brand-canvas accent-brand-pink cursor-pointer">
                    </td>
                    <td class="py-3.5 px-4 font-mono font-extrabold text-brand-pink" data-sort="${escTxHtml(item.booking_code)}">
                        ${escTxHtml(item.booking_code)}
                    </td>
                    <td class="py-3.5 px-4" data-sort="${escTxHtml(item.customer_name)}">
                        <p class="font-bold text-brand-ink">${escTxHtml(item.customer_name)}</p>
                        <p class="text-[11px] text-gray-400">${escTxHtml(RentalinUI.formatPhone(item.customer_phone))}</p>
                    </td>
                    <td class="py-3.5 px-4" data-sort="${escTxHtml(item.vehicle_name)}">
                        <p class="font-bold text-brand-ink">${escTxHtml(item.vehicle_name)}</p>
                        ${plateHtml}
                    </td>
                    <td class="py-3.5 px-4 text-xs text-gray-500" data-sort="${escTxHtml(item.pickup_date)}">
                        <p class="font-semibold text-brand-ink">${escTxHtml(RentalinUI.formatDate(item.pickup_date, 'short'))}</p>
                        <p class="text-[11px] text-gray-400">${item.duration_days} Hari</p>
                    </td>
                    <td class="py-3.5 px-4 font-extrabold text-brand-ink" data-sort="${item.total_amount}">
                        ${escTxHtml(RentalinUI.formatRupiah(item.total_amount))}
                    </td>
                    <td class="py-3.5 px-4" data-sort="${rowState}">
                        ${buildStatusBadgeHtml(rowState)}
                    </td>
                    <td class="py-3.5 px-4 text-right" onclick="event.stopPropagation()">
                        <button type="button" onclick="selectTransactionByCode('${escTxHtml(item.booking_code)}')"
                            class="px-3.5 py-1.5 rounded-full bg-brand-canvas hover:opacity-85 text-brand-ink text-[11px] font-extrabold transition cursor-pointer">
                            Pilih
                        </button>
                    </td>
                `;

                if (emptyRow) {
                    tbody.insertBefore(tr, emptyRow);
                } else {
                    tbody.appendChild(tr);
                }
            });

            filterTransactionsTable();
        }

        let refreshSpinAngle = 0;

        async function refreshTransactionsData() {
            const btn  = document.getElementById('btn-refresh-transactions');
            const icon = document.getElementById('icon-refresh-transactions');
            if (!btn || btn.dataset.loading === '1') return;

            btn.dataset.loading = '1';
            btn.classList.add('scale-90', 'opacity-80');
            refreshSpinAngle += 360;
            if (icon) {
                icon.style.transform = `rotate(${refreshSpinAngle}deg)`;
            }

            try {
                await loadTransactionsFromApi(true);
            } finally {
                setTimeout(() => {
                    btn.classList.remove('scale-90', 'opacity-80');
                    btn.dataset.loading = '0';
                }, 250);
            }
        }

        async function loadTransactionsFromApi(preserveCurrentSelection = false) {
            try {
                const res = await fetch('/api/admin/transactions', {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                });
                const json = await res.json();
                if (!res.ok) return;

                const payload = json.data ?? json;
                const rawList = payload.transactions ?? payload.rentals ?? (Array.isArray(payload) ? payload : []);
                window.dashboardRentals = rawList.map(normalizeApiRental);

                const activeCode = preserveCurrentSelection && window.selectedRental?.booking_code
                    ? String(window.selectedRental.booking_code).toUpperCase()
                    : String(document.getElementById('scan-code-input')?.value || '').trim().toUpperCase();

                const preselected = window.dashboardRentals.find(r => r.booking_code.toUpperCase() === activeCode);
                window.selectedRental = preselected || window.dashboardRentals[0] || null;

                renderTransactionsTableFromCache();
                renderSelectedRentalPanel();
            } catch (err) {
                const emptyRow = document.getElementById('tx-empty-row');
                if (emptyRow && window.dashboardRentals.length === 0) {
                    emptyRow.classList.remove('hidden');
                    const td = emptyRow.querySelector('td');
                    if (td) td.innerText = 'Gagal memuat transaksi dari server.';
                }
            }
        }

        function renderSelectedRentalPanel() {
            const rental = window.selectedRental;
            if (!rental) return;
            const state = getRentalState(rental);

            document.getElementById('scan-code-input').value = rental.booking_code;
            document.getElementById('detail-booking-code').innerText = rental.booking_code;
            document.getElementById('detail-customer-name').innerText = rental.customer_name;
            document.getElementById('detail-customer-phone').innerText = RentalinUI.formatPhone(rental.customer_phone);
            document.getElementById('detail-vehicle-name').innerText = rental.vehicle_name + (rental.license_plate ? ` (${rental.license_plate})` : '');
            document.getElementById('detail-schedule-info').innerText = `${RentalinUI.formatDate(rental.pickup_date, 'datetime')} (${rental.duration_days} Hari)`;
            document.getElementById('detail-total-amount').innerText = RentalinUI.formatRupiah(rental.total_amount);
            document.getElementById('detail-invoice-link').href = `/portal/invoice/${encodeURIComponent(rental.booking_code)}`;

            const statusBadge = document.getElementById('detail-status-badge');
            const btnPay      = document.getElementById('btn-confirm-payment');
            const iconPay     = document.getElementById('icon-confirm-payment');
            const labelPay    = document.getElementById('label-confirm-payment');
            const btnPickup   = document.getElementById('btn-confirm-pickup');
            const iconPickup  = document.getElementById('icon-confirm-pickup');
            const labelPickup = document.getElementById('label-confirm-pickup');
            const btnReturn   = document.getElementById('btn-confirm-return');
            const colInfo     = document.getElementById('detail-collateral-info');

            if (rental.collateral_type) {
                colInfo.innerText = `Jaminan tersimpan!`;
                colInfo.classList.remove('hidden');
            } else {
                colInfo.classList.add('hidden');
            }

            // 1. ATUR TOMBOL KONFIRMASI PEMBAYARAN
            if (rental.is_paid) {
                btnPay.disabled = true;
                btnPay.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-xs font-extrabold whitespace-nowrap cursor-default';
                iconPay.className = 'bi bi-check-circle-fill';
                labelPay.innerText = 'Pembayaran';
            } else if (rental.is_rejected) {
                btnPay.disabled = true;
                btnPay.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-red-500/15 text-red-600 dark:text-red-400 text-xs font-extrabold whitespace-nowrap cursor-not-allowed';
                iconPay.className = 'bi bi-x-circle-fill';
                labelPay.innerText = 'Ditolak';
            } else if (!rental.payment_proof) {
                btnPay.disabled = true;
                btnPay.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-gray-200 dark:bg-white/10 text-gray-400 text-xs font-extrabold whitespace-nowrap cursor-not-allowed transition-all';
                iconPay.className = 'bi bi-lock-fill';
                labelPay.innerText = 'Konfirmasi Bayar';
            } else {
                btnPay.disabled = false;
                btnPay.removeAttribute('disabled');
                btnPay.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-brand-pink hover:bg-brand-pinkHover active:scale-95 text-white text-xs font-extrabold whitespace-nowrap transition-all cursor-pointer';
                iconPay.className = 'bi bi-check2-circle';
                labelPay.innerText = 'Konfirmasi Bayar';
            }

            // 2. ATUR TOMBOL KONFIRMASI PENGAMBILAN UNIT
            if (!rental.is_paid) {
                btnPickup.disabled = true;
                btnPickup.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-gray-200 dark:bg-white/10 text-gray-400 text-xs font-extrabold whitespace-nowrap cursor-not-allowed transition-all';
                iconPickup.className = 'bi bi-lock-fill';
                labelPickup.innerText = 'Konfirmasi Ambil';
            } else if (rental.is_picked_up) {
                btnPickup.disabled = true;
                btnPickup.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-xs font-extrabold whitespace-nowrap cursor-default';
                iconPickup.className = 'bi bi-check-circle-fill';
                labelPickup.innerText = 'Diambil';
            } else {
                btnPickup.disabled = false;
                btnPickup.removeAttribute('disabled');
                btnPickup.removeAttribute('title');
                btnPickup.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-brand-yellow hover:opacity-90 active:scale-95 text-[#1E1E1E] text-xs font-extrabold whitespace-nowrap transition-all cursor-pointer';
                iconPickup.className = 'bi bi-key-fill';
                labelPickup.innerText = 'Konfirmasi Ambil';
            }

            // 3. ATUR TOMBOL PENGEMBALIAN UNIT
            if (btnReturn) {
                if (rental.is_picked_up && !rental.is_completed) {
                    btnReturn.classList.remove('hidden');
                } else {
                    btnReturn.classList.add('hidden');
                }
            }

            // 4. ATUR BADGE STATUS UTAMA
            if (state === 'selesai') {
                statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-extrabold uppercase bg-gray-200/80 dark:bg-white/10 text-gray-600 dark:text-gray-300';
                statusBadge.innerText = 'Sewa Selesai';
            } else if (state === 'disewa') {
                statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-extrabold uppercase bg-emerald-500/15 text-emerald-600 dark:text-emerald-400';
                statusBadge.innerText = 'Sedang Disewa';
            } else if (state === 'siap_diambil') {
                statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-extrabold uppercase bg-emerald-500/15 text-emerald-600 dark:text-emerald-400';
                statusBadge.innerText = 'Siap Diambil';
            } else if (state === 'ditolak') {
                statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-extrabold uppercase bg-red-500/15 text-red-600 dark:text-red-400';
                statusBadge.innerText = 'Pembayaran Ditolak';
            } else if (state === 'menunggu_konfirmasi') {
                statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-extrabold uppercase bg-blue-500/15 text-blue-600 dark:text-blue-400';
                statusBadge.innerText = 'Menunggu Konfirmasi';
            } else {
                statusBadge.className = 'px-3 py-1 rounded-full text-[11px] font-extrabold uppercase bg-amber-500/15 text-amber-600 dark:text-amber-400';
                statusBadge.innerText = 'Menunggu Pembayaran';
            }

            syncTableRowUI(rental);
            filterTransactionsTable();
        }

        function syncTableRowUI(rental) {
            const row = document.querySelector(`.rental-row[data-code="${rental.booking_code}"]`);
            if (!row) return;
            const badge = row.querySelector('.row-status-badge');
            const state = getRentalState(rental);
            row.dataset.state = state;

            if (badge) {
                if (state === 'selesai') {
                    badge.className = 'row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-gray-200/80 dark:bg-white/10 text-gray-600 dark:text-gray-300';
                    badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Selesai';
                } else if (state === 'disewa') {
                    badge.className = 'row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-emerald-500/15 text-emerald-600 dark:text-emerald-400';
                    badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Sedang Disewa';
                } else if (state === 'siap_diambil') {
                    badge.className = 'row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-emerald-500/15 text-emerald-600 dark:text-emerald-400';
                    badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Siap Diambil';
                } else if (state === 'ditolak') {
                    badge.className = 'row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-red-500/15 text-red-600 dark:text-red-400';
                    badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Pembayaran Ditolak';
                } else if (state === 'menunggu_konfirmasi') {
                    badge.className = 'row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-blue-500/15 text-blue-600 dark:text-blue-400';
                    badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Menunggu Konfirmasi';
                } else {
                    badge.className = 'row-status-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap bg-amber-500/15 text-amber-600 dark:text-amber-400';
                    badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Menunggu Pembayaran';
                }
            }
        }

        function selectTransactionByCode(code) {
            const clean = String(code || '').trim().toUpperCase();
            const found = window.dashboardRentals.find(r => r.booking_code.toUpperCase() === clean);
            if (!found) {
                notifyPopup('failed', 'Kode Tidak Ditemukan', `Kode booking "${clean}" tidak ditemukan di daftar transaksi.`);
                return;
            }
            window.selectedRental = found;
            renderSelectedRentalPanel();
        }

        function lookupBookingFromInput(e) {
            e.preventDefault();
            selectTransactionByCode(document.getElementById('scan-code-input').value);
        }

        function openConfirmPaymentModal() {
            const rental = window.selectedRental;
            if (!rental || rental.is_paid || !rental.payment_proof) return;

            document.getElementById('pay-modal-code').innerText = rental.booking_code;
            document.getElementById('pay-modal-customer').innerText = rental.customer_name;
            document.getElementById('pay-modal-amount').innerText = RentalinUI.formatRupiah(rental.total_amount);

            const statusPill = document.getElementById('pay-modal-status-pill');
            const proofWrap  = document.getElementById('pay-modal-proof-wrap');
            const proofImg   = document.getElementById('pay-modal-proof-img');
            const noProof    = document.getElementById('pay-modal-no-proof');
            const zoomBtn    = document.getElementById('pay-modal-zoom-btn');
            const cb         = document.getElementById('legal-payment-checkbox');

            cb.checked = false;

            if (rental.payment_proof) {
                statusPill.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-blue-500/15 text-blue-600 dark:text-blue-400';
                statusPill.innerText = 'Menunggu Konfirmasi';
                proofImg.src = rental.payment_proof;
                proofWrap.classList.remove('hidden');
                noProof.classList.add('hidden');
                zoomBtn.classList.remove('hidden');
                cb.disabled = false;
            } else {
                statusPill.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-500/15 text-amber-600 dark:text-amber-400';
                statusPill.innerText = 'Menunggu Pembayaran';
                proofWrap.classList.add('hidden');
                noProof.classList.remove('hidden');
                zoomBtn.classList.add('hidden');
                cb.disabled = true;
            }

            toggleLegalPaymentButton();
            RentalinUI.openModal('confirmPaymentModal');
        }

        function openProofLightbox() {
            if (!window.selectedRental || !window.selectedRental.payment_proof) return;
            document.getElementById('proof-lightbox-img').src = window.selectedRental.payment_proof;
            RentalinUI.openModal('proofLightboxModal');
        }

        function toggleLegalPaymentButton() {
            const cb = document.getElementById('legal-payment-checkbox');
            const canConfirm = Boolean(window.selectedRental && window.selectedRental.payment_proof && !cb.disabled && cb.checked);
            const btn = document.getElementById('btn-submit-legal-payment');
            btn.disabled = !canConfirm;
            btn.className = canConfirm
                ? 'flex-[2] py-3 rounded-full bg-brand-pink hover:bg-brand-pinkHover active:scale-95 text-white text-xs font-extrabold transition-all cursor-pointer'
                : 'flex-[2] py-3 rounded-full bg-gray-200 dark:bg-white/10 text-gray-400 text-xs font-extrabold cursor-not-allowed transition-all';
        }

        async function submitConfirmPayment() {
            const cb = document.getElementById('legal-payment-checkbox');
            const rental = window.selectedRental;
            if (!rental || !rental.payment_proof || !cb.checked) return;

            const btn = document.getElementById('btn-submit-legal-payment');
            btn.disabled = true;
            btn.innerText = 'Menyimpan...';

            try {
                const res = await fetch(`/api/admin/transactions/${encodeURIComponent(rental.booking_code)}/confirm-payment`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': window.TX_CSRF,
                    },
                });
                const data = await res.json();
                if (!res.ok) {
                    notifyPopup('failed', 'Konfirmasi Gagal', data.message || 'Gagal mengonfirmasi pembayaran.');
                    btn.disabled = false;
                    btn.innerText = 'Ya, Konfirmasi Sah';
                    return;
                }

                rental.is_paid = true;
                RentalinUI.closeModal('confirmPaymentModal');
                renderSelectedRentalPanel();
                notifyPopup('success', 'Pembayaran Terkonfirmasi', `Pembayaran untuk nota ${rental.booking_code} telah dinyatakan sah.`);
            } catch (err) {
                notifyPopup('failed', 'Kesalahan Jaringan', 'Terjadi kesalahan jaringan saat memproses pembayaran.');
            } finally {
                btn.innerText = 'Ya, Konfirmasi Sah';
            }
        }

        async function submitRejectPayment() {
            const rental = window.selectedRental;
            if (!rental || rental.is_paid || rental.is_rejected || !rental.payment_proof) return;

            const btn = document.getElementById('btn-reject-legal-payment');
            if (btn) {
                btn.disabled = true;
                btn.innerText = 'Menolak...';
            }

            try {
                const res = await fetch(`/api/admin/transactions/${encodeURIComponent(rental.booking_code)}/reject-payment`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': window.TX_CSRF,
                    },
                });
                const data = await res.json();
                if (!res.ok) {
                    notifyPopup('failed', 'Gagal Menolak', data.message || 'Gagal menolak bukti pembayaran.');
                    return;
                }

                rental.is_rejected = true;
                rental.is_paid = false;
                RentalinUI.closeModal('confirmPaymentModal');
                renderSelectedRentalPanel();
                notifyPopup('success', 'Bukti Pembayaran Ditolak', data.message || `Bukti pembayaran nota ${rental.booking_code} ditolak.`);
            } catch (err) {
                notifyPopup('failed', 'Kesalahan Jaringan', 'Terjadi kesalahan jaringan saat menolak bukti pembayaran.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerText = 'Tolak Bukti';
                }
            }
        }

        function openConfirmPickupModal() {
            const rental = window.selectedRental;
            if (!rental || !rental.is_paid || rental.is_picked_up) return;
            document.getElementById('pickup-modal-code').innerText = rental.booking_code;
            document.getElementById('pickup-modal-vehicle').innerText = rental.vehicle_name;
            document.getElementById('confirmPickupForm').reset();
            document.getElementById('collateral-placeholder').classList.remove('hidden');
            document.getElementById('collateral-placeholder').classList.add('flex');
            document.getElementById('collateral-preview-wrap').classList.add('hidden');
            RentalinUI.openModal('confirmPickupModal');
        }

        function previewCollateralFile(input) {
            if (!input.files || !input.files[0]) return;
            const file = input.files[0];
            document.getElementById('collateral-placeholder').classList.add('hidden');
            const wrap = document.getElementById('collateral-preview-wrap');
            wrap.classList.remove('hidden');
            wrap.classList.add('flex');
            const img = document.getElementById('collateral-preview-img');
            if (file.type.startsWith('image/')) {
                img.src = URL.createObjectURL(file);
                img.classList.remove('hidden');
            } else {
                img.classList.add('hidden');
            }
            document.getElementById('collateral-file-name').innerText = file.name;
        }

        async function submitConfirmPickup(e) {
            e.preventDefault();
            const rental = window.selectedRental;
            if (!rental || !rental.is_paid) return;

            const form = document.getElementById('confirmPickupForm');
            const submitBtn = document.getElementById('btn-submit-pickup');
            const formData = new FormData(form);

            submitBtn.disabled = true;
            submitBtn.innerText = 'Mengunggah...';

            try {
                const res = await fetch(`/api/admin/transactions/${encodeURIComponent(rental.booking_code)}/confirm-pickup`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': window.TX_CSRF,
                    },
                    body: formData,
                });
                const data = await res.json();
                if (!res.ok) {
                    notifyPopup('failed', 'Gagal Konfirmasi', data.message || 'Gagal mengonfirmasi pengambilan unit.');
                    return;
                }

                const payload = data.data ?? data;
                rental.is_picked_up = true;
                rental.collateral_type = payload.collateral_type || formData.get('collateral_type') || 'KTP Asli';
                RentalinUI.closeModal('confirmPickupModal');
                renderSelectedRentalPanel();
                notifyPopup('success', 'Unit Berhasil Diambil', `Unit ${rental.vehicle_name} resmi diserahkan kepada ${rental.customer_name}.`);
            } catch (err) {
                notifyPopup('failed', 'Kesalahan Jaringan', 'Terjadi kesalahan jaringan saat mengunggah bukti jaminan.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Konfirmasi Unit Diambil';
            }
        }

        function submitConfirmReturn() {
            const rental = window.selectedRental;
            if (!rental || !rental.is_picked_up || rental.is_completed) return;

            window.RentalinPopup?.confirm({
                type: 'warning',
                title: 'Selesaikan Penyewaan?',
                message: `Selesaikan sewa ${rental.booking_code} dan kembalikan unit ${rental.vehicle_name} ke stok tersedia?`,
                cancelText: 'Batal',
                confirmText: 'Ya, Selesaikan',
                confirmVariant: 'success',
                onConfirm: async () => {
                    const btnReturn = document.getElementById('btn-confirm-return');
                    if (btnReturn) btnReturn.disabled = true;

                    try {
                        const res = await fetch(`/api/admin/transactions/${encodeURIComponent(rental.booking_code)}/confirm-return`, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': window.TX_CSRF,
                            },
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            notifyPopup('failed', 'Gagal Menyelesaikan', data.message || 'Gagal menyelesaikan pengembalian unit.');
                            return;
                        }

                        rental.is_completed = true;
                        renderSelectedRentalPanel();
                        notifyPopup('success', 'Sewa Selesai', `Unit ${rental.vehicle_name} telah dikembalikan dan kembali siap disewa.`);
                    } catch (err) {
                        notifyPopup('failed', 'Kesalahan Jaringan', 'Terjadi kesalahan jaringan saat menyelesaikan transaksi.');
                    } finally {
                        if (btnReturn) btnReturn.disabled = false;
                    }
                },
            });
        }

        function filterTransactionsTable(statusOverride) {
            const statusVal = typeof statusOverride === 'string'
                ? statusOverride
                : (document.getElementById('tx-filter-status')?.value || 'all');

            RentalinUI.filterItems({
                inputId: 'tx-search-input',
                clearBtnId: 'tx-search-input-clear',
                itemSelector: '#transactions-table tbody tr.rental-row',
                countId: 'tx-visible-count',
                emptyId: 'tx-empty-row',
                extraPredicate: (row) => statusVal === 'all' || row.dataset.state === statusVal,
            });
        }

        function ensureHtml5QrcodeLoaded() {
            if (typeof window.Html5Qrcode !== 'undefined') {
                return Promise.resolve();
            }
            return new Promise((resolve, reject) => {
                const existing = document.querySelector('script[data-html5-qrcode]');
                if (existing) {
                    existing.addEventListener('load', resolve, { once: true });
                    existing.addEventListener('error', reject, { once: true });
                    return;
                }
                const script = document.createElement('script');
                script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
                script.setAttribute('data-html5-qrcode', '1');
                script.onload = resolve;
                script.onerror = reject;
                document.head.appendChild(script);
            });
        }

        async function toggleCameraPreview() {
            const box = document.getElementById('qr-camera-box');
            const label = document.getElementById('cam-btn-label');

            if (!box.classList.contains('hidden')) {
                box.classList.add('hidden');
                label.innerText = 'Buka Kamera Scan';
                if (window.html5QrScanner) {
                    try { await window.html5QrScanner.stop(); } catch (e) {}
                    window.html5QrScanner = null;
                }
                return;
            }

            if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                notifyPopup('failed', 'Koneksi Tidak Aman (HTTPS)', 'Browser hanya mengizinkan akses kamera melalui HTTPS atau http://127.0.0.1 / localhost.');
                return;
            }

            box.classList.remove('hidden');
            label.innerText = 'Memuat Kamera...';

            try {
                await ensureHtml5QrcodeLoaded();

                // Memicu pop-up izin kamera browser & mengambil daftar kamera aktif
                const cameras = await Html5Qrcode.getCameras();
                if (!cameras || cameras.length === 0) {
                    throw new Error('Tidak ada perangkat kamera yang terdeteksi.');
                }

                const backCam = cameras.find(c => /back|rear|environment/i.test(c.label));
                const chosenCameraId = backCam ? backCam.id : cameras[0].id;

                label.innerText = 'Tutup Kamera Scan';
                window.html5QrScanner = new Html5Qrcode('qr-reader-viewport');
                await window.html5QrScanner.start(
                    chosenCameraId,
                    { fps: 10, qrbox: { width: 220, height: 140 } },
                    (decodedText) => {
                        const match = String(decodedText).match(/RNTL-[A-Z0-9]+/i);
                        const code = match ? match[0].toUpperCase() : decodedText.trim().toUpperCase();
                        selectTransactionByCode(code);
                        toggleCameraPreview();
                    }
                );
            } catch (err) {
                box.classList.add('hidden');
                label.innerText = 'Buka Kamera Scan';
                const errName = err?.name || '';
                const detailMsg = errName === 'NotAllowedError'
                    ? 'Izin kamera ditolak. Klik ikon gembok di address bar browser lalu ubah Camera menjadi Allow.'
                    : (errName === 'NotReadableError'
                        ? 'Kamera sedang digunakan oleh aplikasi lain.'
                        : (err?.message || 'Kamera tidak tersedia atau gagal diakses.'));
                notifyPopup('failed', 'Gagal Membuka Kamera', detailMsg);
            }
        }

        renderSelectedRentalPanel();
        loadTransactionsFromApi();
    </script>
@endsection