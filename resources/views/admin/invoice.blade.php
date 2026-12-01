<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Nota Digital {{ $code ?? 'RNTL-DEMO01' }} - Rentalin</title>
    @include('partials.theme-engine')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        @media print {
            body { background: #FFFFFF !important; }
            .no-print { display: none !important; }
            .ticket-card { box-shadow: none !important; max-width: 100% !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="bg-brand-canvas text-brand-ink font-sans antialiased min-h-screen py-6 sm:py-10 px-4">
    @php
        $bookingCode = $code ?? 'RNTL-DEMO01';
    @endphp

    <!-- BAR AKSI ATAS -->
    <div class="no-print max-w-xl mx-auto flex items-center justify-between gap-3 mb-5">
        <a href="{{ Route::has('home') ? route('home') : url('/') }}"
           class="inline-flex items-center gap-2 bg-white hover:opacity-90 text-brand-ink text-xs font-extrabold px-4 py-2.5 rounded-full shadow-2xs transition">
            <i class="bi bi-arrow-left"></i> Kembali ke Beranda
        </a>

        <button type="button" onclick="window.print()"
            class="inline-flex items-center gap-2 bg-[#111216] hover:opacity-90 text-white text-xs font-extrabold px-4 py-2.5 rounded-full shadow-2xs transition cursor-pointer">
            <i class="bi bi-file-earmark-pdf-fill"></i> Simpan PDF
        </button>
    </div>

    <!-- KARTU NOTA DIGITAL -->
    <div class="ticket-card max-w-xl mx-auto bg-white rounded-3xl p-6 sm:p-8 shadow-sm">
        <!-- HEADER BRAND -->
        <div class="text-center">
            <div class="inline-flex items-center justify-center gap-2 text-brand-ink font-extrabold text-xl tracking-tight">
                <span class="material-symbols-rounded !text-[20px]">bath_public_large</span>
                <span>RENTALIN</span>
            </div>
            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-gray-400 mt-1">
                DIGITAL RENTAL E-TICKET
            </p>

            <!-- BADGE STATUS PEMBAYARAN -->
            <div class="mt-4">
                <span id="invoice-status-badge"
                    class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-amber-500/15 text-amber-600 dark:text-amber-400">
                    <i id="invoice-status-icon" class="bi bi-clock-fill"></i>
                    <span id="invoice-status-text">MEMUAT DATA NOTA...</span>
                </span>
            </div>
        </div>

        <!-- PERINGATAN WAJIB UPLOAD BUKTI PEMBAYARAN -->
        <div id="proof-reminder-banner"
             class="no-print hidden mt-5 bg-amber-500/15 rounded-2xl p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-2.5">
                <i class="bi bi-exclamation-triangle-fill text-amber-600 dark:text-amber-400 text-base mt-0.5 flex-shrink-0"></i>
                <div class="text-xs leading-relaxed">
                    <p class="font-extrabold text-amber-800 dark:text-amber-300">
                        Wajib Upload Bukti Pembayaran
                    </p>
                    <p class="text-[11px] text-amber-700/90 dark:text-amber-200/80 mt-0.5">
                        Setelah melakukan pembayaran QRIS, gulir ke bagian paling bawah nota ini untuk mengunggah bukti pembayaran agar pesanan dapat dikonfirmasi.
                    </p>
                </div>
            </div>

            <button type="button" onclick="scrollToUploadProof()"
                class="self-start sm:self-center flex-shrink-0 inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 active:scale-95 text-white text-[11px] font-extrabold px-3.5 py-2 rounded-full transition cursor-pointer">
                <span>Upload Bukti</span>
                <i class="bi bi-arrow-down"></i>
            </button>
        </div>

        <!-- GARIS POTONG TIKET -->
        <div class="my-6 border-t-2 border-dashed !border-gray-200 dark:!border-white/10 keep-border"></div>

        <!-- KODE BOOKING -->
        <div class="text-center mb-5">
            <p class="text-[11px] font-semibold text-gray-400">Kode Booking Anda</p>
            <h1 id="inv-booking-code" class="font-mono text-2xl sm:text-3xl font-extrabold tracking-[0.18em] text-brand-ink mt-1">
                {{ $bookingCode }}
            </h1>
        </div>

        <!-- SUSUNAN ATAS - BAWAH: 1. BARCODE KONFIRMASI (ATAS), 2. QRIS PEMBAYARAN (BAWAH) -->
        <div class="space-y-4 mb-6">
            <div class="bg-brand-canvas rounded-2xl p-4 sm:p-5 flex flex-col items-center text-center">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400 mb-2.5">
                    Barcode Konfirmasi Pengambilan
                </span>
                <div class="bg-white rounded-2xl px-5 py-3.5 w-full max-w-sm flex items-center justify-center">
                    <svg id="booking-barcode-svg" class="w-full max-w-[240px] h-20" viewBox="0 0 200 70" xmlns="http://www.w3.org/2000/svg"></svg>
                </div>
                <p class="text-[11px] text-gray-500 mt-2.5">
                    Tunjukkan barcode ini &amp; KTP asli saat pengambilan unit
                </p>
            </div>

            <div class="bg-brand-canvas rounded-2xl p-5 sm:p-6 flex flex-col items-center text-center">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-brand-pink mb-3">
                    QRIS Pembayaran
                </span>
                <div id="qris-display-container" class="bg-white rounded-2xl p-3 sm:p-4 flex items-center justify-center shadow-2xs">
                    <div id="qris-qrcode-box" class="w-60 h-60 sm:w-72 sm:h-72 flex items-center justify-center"></div>
                </div>
                <p class="text-xs text-gray-500 mt-3.5">
                    Scan QRIS di atas untuk membayar <strong id="inv-qris-amount" class="text-brand-ink">Rp 0</strong>
                </p>
            </div>
        </div>

        <!-- RINCIAN PENYEWAAN & DAFTAR KENDARAAN -->
        <div class="bg-brand-canvas rounded-2xl p-4 sm:p-5 space-y-4">
            <div>
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400 mb-3">
                    Rincian Penyewaan
                </p>

                <div class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-gray-500 font-medium">Penyewa</span>
                        <span id="inv-customer-name" class="font-extrabold text-brand-ink text-right">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-gray-500 font-medium">No. WhatsApp</span>
                        <span id="inv-customer-phone" class="font-bold text-brand-ink text-right">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-gray-500 font-medium">Tgl Ambil</span>
                        <span id="inv-pickup-date" class="font-bold text-brand-ink text-right">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-gray-500 font-medium">Durasi Sewa</span>
                        <span id="inv-duration-days" class="font-bold text-brand-ink text-right">-</span>
                    </div>
                </div>
            </div>

            <!-- DAFTAR UNIT KENDARAAN DISEWA -->
            <div class="pt-3 border-t border-dashed !border-gray-300/70 dark:!border-white/10 keep-border">
                <div class="flex items-center justify-between mb-2.5">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                        Daftar Kendaraan Disewa
                    </span>
                    <span id="inv-unit-count-badge"
                        class="text-[10px] font-extrabold bg-brand-pinkSoft text-brand-pink px-2.5 py-0.5 rounded-full">
                        1 Unit
                    </span>
                </div>

                <div id="inv-vehicle-items-list" class="space-y-2">
                    <div class="bg-white rounded-xl p-3 text-xs text-gray-400 text-center">
                        Memuat rincian kendaraan...
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-dashed !border-gray-300/70 dark:!border-white/10 keep-border flex items-center justify-between">
                <span class="text-xs font-extrabold text-brand-ink">Total Tagihan</span>
                <span id="inv-total-amount" class="text-base sm:text-lg font-extrabold text-brand-ink">
                    Rp 0
                </span>
            </div>
        </div>

        <!-- FORM UPLOAD BUKTI PEMBAYARAN (POST KE /api/bookings/{code}/payment-proof) -->
        <div id="upload-bukti-section" class="no-print mt-5 bg-brand-canvas rounded-2xl p-4 sm:p-5 transition-all">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-xs font-extrabold text-brand-ink">Upload Bukti Pembayaran</h2>
                    <p id="proof-helper-subtitle" class="text-[11px] text-gray-500">
                        Unggah screenshot / foto struk pembayaran QRIS Anda
                    </p>
                </div>
                <span id="proof-uploaded-tag"
                    class="hidden bg-blue-500/15 text-blue-600 dark:text-blue-400 text-[10px] font-extrabold px-2.5 py-1 rounded-full">
                    Menunggu Konfirmasi
                </span>
            </div>

            <form id="paymentProofForm" onsubmit="handlePaymentProofSubmit(event)" class="space-y-3">
                <input type="file" id="payment-proof-input" name="payment_proof" accept="image/*" required
                    class="hidden" onchange="previewPaymentProof(this)">

                <div id="proof-dropzone"
                     onclick="triggerProofPicker()"
                     class="bg-white rounded-2xl p-4 text-center transition hover:opacity-95 cursor-pointer">
                    <div id="proof-placeholder" class="flex flex-col items-center justify-center py-2">
                        <div class="w-10 h-10 rounded-2xl bg-brand-pinkSoft text-brand-pink flex items-center justify-center text-base mb-2">
                            <i class="bi bi-receipt-cutoff"></i>
                        </div>
                        <p class="text-xs font-bold text-brand-ink">Klik untuk pilih foto bukti bayar</p>
                        <p class="text-[10px] text-gray-400 mt-0.5">Format JPG, PNG, atau WEBP (Maks. 5MB)</p>
                    </div>

                    <div id="proof-preview-wrap" class="hidden flex-col items-center gap-2">
                       <img id="proof-preview-img" src="" alt="Bukti Pembayaran"
                            onerror="if(this.getAttribute('src')) this.classList.add('hidden');"
                            class="max-h-52 rounded-xl object-contain bg-brand-canvas">
                        <span id="proof-file-name" class="text-[11px] font-bold text-gray-500"></span>
                    </div>
                </div>

                <button type="submit" id="btn-submit-proof"
                    class="w-full py-3 rounded-full text-xs font-extrabold transition-all bg-brand-pink hover:bg-brand-pinkHover active:scale-95 text-white cursor-pointer">
                    Kirim Bukti Pembayaran
                </button>
            </form>
        </div>
    </div>

    <!-- POP-UP KONFIRMASI SAAT NOTA MASIH MENUNGGU PEMBAYARAN -->
    <div id="invoiceNoticeModal" class="no-print hidden fixed inset-0 bg-black/60 backdrop-blur-xs z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-sm p-6 text-center shadow-2xl">
            <div class="w-12 h-12 rounded-2xl bg-brand-pinkSoft text-brand-pink flex items-center justify-center text-xl mx-auto mb-3.5">
                <i class="bi bi-info-circle-fill"></i>
            </div>

            <h3 class="text-base font-extrabold text-brand-ink">Informasi Penting</h3>

            <div class="bg-brand-canvas rounded-2xl p-4 my-4 text-xs text-gray-600 leading-relaxed space-y-2.5 text-left">
                <p class="flex items-start gap-2.5">
                    <i class="bi bi-receipt-cutoff text-brand-pink mt-0.5 flex-shrink-0"></i>
                    <span>Harap <strong>konfirmasi pembayaran</strong> dengan mengunggah bukti bayar pada tombol di bagian paling bawah halaman ini.</span>
                </p>
                <p class="flex items-start gap-2.5">
                    <i class="bi bi-bookmark-check-fill text-brand-pink mt-0.5 flex-shrink-0"></i>
                    <span>Harap <strong>simpan nota ini</strong> menggunakan fitur tombol <strong>Simpan PDF</strong> yang tersedia di bagian atas halaman sebagai bukti pengambilan unit kendaraan.</span>
                </p>
            </div>

            <button type="button" onclick="closeInvoiceNoticeModal()"
                class="w-full py-3 rounded-full bg-brand-pink hover:bg-brand-pinkHover active:scale-95 text-white text-xs font-extrabold transition-all cursor-pointer">
                Ya
            </button>
        </div>
    </div>

    <script>
        let invoiceBookingCode = @json($bookingCode);
        let invoiceTotalAmount = 0;
        let isProofLocked      = false;

        function escapeInvoiceHtml(str) {
            return String(str || '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        function closeInvoiceNoticeModal() {
            const modal = document.getElementById('invoiceNoticeModal');
            if (modal) modal.classList.add('hidden');
        }

        function scrollToUploadProof() {
            const target = document.getElementById('upload-bukti-section');
            if (!target) return;
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            target.classList.add('ring-2', 'ring-brand-pink');
            setTimeout(() => target.classList.remove('ring-2', 'ring-brand-pink'), 1800);
        }

        function renderBarcodeSvg(code) {
            const svg = document.getElementById('booking-barcode-svg');
            if (!svg) return;
            let x = 6;
            const bars = [];
            for (let i = 0; i < code.length; i++) {
                const charCode = code.charCodeAt(i);
                for (let bit = 0; bit < 5; bit++) {
                    const isWide = ((charCode >> bit) & 1) === 1;
                    const w = isWide ? 3.2 : 1.6;
                    if ((i + bit) % 2 === 0 || isWide) {
                        bars.push(`<rect x="${x}" y="4" width="${w}" height="62" fill="#111216" rx="0.5"/>`);
                    }
                    x += w + 1.8;
                    if (x > 192) break;
                }
                if (x > 192) break;
            }
            svg.innerHTML = bars.join('');
        }

        function renderQrisDisplay(storeQrisUrl, totalAmount, code) {
            const container = document.getElementById('qris-display-container');
            if (!container) return;

            if (storeQrisUrl) {
                container.innerHTML = `<img src="${storeQrisUrl}" alt="QRIS Pembayaran Rentalin" class="w-64 sm:w-80 max-w-full h-auto rounded-xl object-contain">`;
                return;
            }

            container.innerHTML = `<div id="qris-qrcode-box" class="w-60 h-60 sm:w-72 sm:h-72 flex items-center justify-center"></div>`;
            const qrContainer = document.getElementById('qris-qrcode-box');
            if (qrContainer && typeof QRCode !== 'undefined') {
                const qrisPayload = `00020101021226580014ID.CO.QRIS.WWW0215ID10202600000015204551153033605406${totalAmount}5802ID5908RENTALIN6008SURABAYA62150111${code}6304ABCD`;
                new QRCode(qrContainer, {
                    text: qrisPayload,
                    width: 200,
                    height: 200,
                    colorDark: '#111216',
                    colorLight: '#FFFFFF',
                    correctLevel: QRCode.CorrectLevel.H
                });
            }
        }

        function formatIndoDate(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(String(dateStr).replace(' ', 'T'));
            if (isNaN(d)) return dateStr;
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`;
        }

        function renderInvoiceVehicleItems(items, fallbackRental) {
            const listEl = document.getElementById('inv-vehicle-items-list');
            const badgeEl = document.getElementById('inv-unit-count-badge');
            if (!listEl) return;

            let normalized = Array.isArray(items) && items.length > 0 ? items : [];
            if (normalized.length === 0 && fallbackRental?.vehicle) {
                const v = fallbackRental.vehicle;
                const dur = Number(fallbackRental.duration_days || 1) || 1;
                const price = Number(v.price_per_day || 0);
                normalized = [{
                    vehicle_name: v.name || 'Unit Armada',
                    license_plate: v.license_plate || '',
                    category_name: v.category?.name || 'Unit',
                    price_per_day: price,
                    duration_days: dur,
                    subtotal: Number(fallbackRental.total_price || (price * dur)),
                }];
            }

            const totalUnits = normalized.reduce((acc, it) => acc + (Number(it.quantity || 1) || 1), 0);
            if (badgeEl) {
                badgeEl.innerText = `${totalUnits} Unit`;
            }

            if (normalized.length === 0) {
                listEl.innerHTML = `<div class="bg-white rounded-xl p-3 text-xs text-gray-400 text-center">Data unit tidak tersedia</div>`;
                return;
            }

            listEl.innerHTML = normalized.map((item, idx) => {
                const name = escapeInvoiceHtml(item.vehicle_name || 'Unit Armada');
                const plate = item.license_plate ? escapeInvoiceHtml(item.license_plate) : '';
                const category = item.category_name ? escapeInvoiceHtml(item.category_name) : '';
                const dur = Number(item.duration_days || fallbackRental?.duration_days || 1) || 1;
                const dailyPrice = Number(item.price_per_day || 0);
                const subtotal = Number(item.subtotal || (dailyPrice * dur));

                return `
                    <div class="bg-white rounded-xl p-3 flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-brand-canvas text-[10px] font-extrabold text-brand-ink">
                                    ${idx + 1}
                                </span>
                                <p class="text-xs font-extrabold text-brand-ink truncate">${name}</p>
                            </div>
                            <div class="flex items-center gap-1.5 flex-wrap mt-1">
                                ${plate ? `<span class="font-mono text-[10px] font-bold bg-brand-canvas text-brand-ink px-2 py-0.5 rounded-md">${plate}</span>` : ''}
                                ${category ? `<span class="text-[10px] font-semibold text-gray-400">${category}</span>` : ''}
                            </div>
                            <p class="text-[11px] text-gray-500 mt-1">
                                Rp ${dailyPrice.toLocaleString('id-ID')} &times; ${dur} hari
                            </p>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="text-xs font-extrabold text-brand-ink">
                                Rp ${subtotal.toLocaleString('id-ID')}
                            </span>
                        </div>
                    </div>
                `;
            }).join('');
        }

        async function loadInvoiceFromApi() {
            renderBarcodeSvg(invoiceBookingCode);

            try {
                const res = await fetch(`/api/bookings/${encodeURIComponent(invoiceBookingCode)}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const json = await res.json();

                if (!res.ok || !json.success) {
                    document.getElementById('invoice-status-text').innerText = 'NOTA TIDAK DITEMUKAN';
                    return;
                }

                const rental   = json.data.rental;
                const items    = json.data.items || [];
                const proofUrl = json.data.payment_proof_url;
                const qrisUrl  = json.data.store_qris_url;

                invoiceBookingCode = rental.booking_code;
                invoiceTotalAmount = Number(rental.total_price || 0);

                document.getElementById('inv-booking-code').innerText = invoiceBookingCode;
                document.getElementById('inv-customer-name').innerText = rental.customer_name || '-';
                document.getElementById('inv-customer-phone').innerText = rental.customer_phone || '-';
                document.getElementById('inv-pickup-date').innerText = formatIndoDate(rental.pickup_date);
                document.getElementById('inv-duration-days').innerText = `${rental.duration_days || 1} Hari`;

                renderInvoiceVehicleItems(items, rental);

                const formattedRp = 'Rp ' + invoiceTotalAmount.toLocaleString('id-ID');
                document.getElementById('inv-total-amount').innerText = formattedRp;
                document.getElementById('inv-qris-amount').innerText = formattedRp;

                renderBarcodeSvg(invoiceBookingCode);
                renderQrisDisplay(qrisUrl, invoiceTotalAmount, invoiceBookingCode);

                const statusRaw  = String(rental.status || 'pending').toLowerCase();
                const payStatus  = String(rental.payment?.payment_status || 'unpaid').toLowerCase();
                const rawMethod  = String(rental.payment?.payment_method || '');
                const isPaid     = payStatus === 'paid' || ['active', 'completed', 'disewa', 'selesai'].includes(statusRaw);
                const isRejected = !isPaid && (
                    Boolean(json.data.is_payment_rejected) ||
                    rawMethod.startsWith('QRIS_REJECTED') ||
                    statusRaw === 'cancelled' ||
                    payStatus === 'expired'
                );
                const isWaiting  = !isPaid && !isRejected && Boolean(proofUrl);

                const badge = document.getElementById('invoice-status-badge');
                const icon  = document.getElementById('invoice-status-icon');
                const text  = document.getElementById('invoice-status-text');

                if (isPaid) {
                    badge.className = 'inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-emerald-500/15 text-emerald-600 dark:text-emerald-400';
                    icon.className  = 'bi bi-check-circle-fill';
                    text.innerText  = 'STATUS: LUNAS (QRIS)';
                    applyLockedProofUI(proofUrl, 'Pembayaran sudah lunas dan terverifikasi', true);
                } else if (isRejected) {
                    badge.className = 'inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-red-500/15 text-red-600 dark:text-red-400';
                    icon.className  = 'bi bi-x-circle-fill';
                    text.innerText  = 'STATUS: PEMBAYARAN DITOLAK';

                    const qrisBox = document.getElementById('qris-display-container')?.closest('.bg-brand-canvas');
                    if (qrisBox) qrisBox.classList.add('hidden');

                    applyLockedProofUI(proofUrl, 'Bukti pembayaran ini telah ditolak oleh admin', false, true);

                    const tag = document.getElementById('proof-uploaded-tag');
                    if (tag) {
                        tag.className = 'bg-red-500/15 text-red-600 dark:text-red-400 text-[10px] font-extrabold px-2.5 py-1 rounded-full';
                        tag.innerText = 'Ditolak';
                    }
                    const subtitle = document.getElementById('proof-helper-subtitle');
                    if (subtitle) {
                        subtitle.innerText = 'Transaksi ini telah ditolak dan dibatalkan. Silakan buat pesanan baru dari katalog.';
                        subtitle.classList.add('text-red-600', 'font-semibold');
                    }
                    const btn = document.getElementById('btn-submit-proof');
                    if (btn) {
                        btn.disabled = true;
                        btn.className = 'w-full py-3 rounded-full bg-red-500/15 text-red-600 dark:text-red-400 text-xs font-extrabold cursor-not-allowed';
                        btn.innerText = 'Pembayaran Ditolak — Nota Tidak Berlaku';
                    }
                } else if (isWaiting) {
                    badge.className = 'inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-blue-500/15 text-blue-600 dark:text-blue-400';
                    icon.className  = 'bi bi-hourglass-split';
                    text.innerText  = 'STATUS: MENUNGGU KONFIRMASI';
                    applyLockedProofUI(proofUrl, 'Bukti pembayaran telah diunggah', false);
                } else {
                    badge.className = 'inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-amber-500/15 text-amber-600 dark:text-amber-400';
                    icon.className  = 'bi bi-clock-fill';
                    text.innerText  = 'STATUS: MENUNGGU PEMBAYARAN QRIS';
                    document.getElementById('proof-reminder-banner')?.classList.remove('hidden');
                    document.getElementById('invoiceNoticeModal')?.classList.remove('hidden');
                }
            } catch (err) {
                document.getElementById('invoice-status-text').innerText = 'GAGAL TERHUBUNG KE API';
            }
        }

        function triggerProofPicker() {
            if (isProofLocked) return;
            document.getElementById('payment-proof-input')?.click();
        }

        function previewPaymentProof(input) {
            if (isProofLocked || !input.files || !input.files[0]) return;
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function(evt) {
                document.getElementById('proof-placeholder').classList.add('hidden');
                document.getElementById('proof-placeholder').classList.remove('flex');

                const wrap = document.getElementById('proof-preview-wrap');
                wrap.classList.remove('hidden');
                wrap.classList.add('flex');

                const previewImg = document.getElementById('proof-preview-img');
                previewImg.classList.remove('hidden');
                previewImg.src = evt.target.result;
                document.getElementById('proof-file-name').innerText = `${file.name} (Klik untuk ganti sebelum dikirim)`;
            };
            reader.readAsDataURL(file);
        }

        function applyLockedProofUI(imageUrl, captionText, isPaid = false, isRejected = false) {
            isProofLocked = true;

            document.getElementById('proof-reminder-banner')?.classList.add('hidden');

            const input       = document.getElementById('payment-proof-input');
            const dropzone    = document.getElementById('proof-dropzone');
            const placeholder = document.getElementById('proof-placeholder');
            const wrap        = document.getElementById('proof-preview-wrap');
            const previewImg  = document.getElementById('proof-preview-img');
            const fileNameEl  = document.getElementById('proof-file-name');
            const btn         = document.getElementById('btn-submit-proof');
            const tag         = document.getElementById('proof-uploaded-tag');
            const subtitle    = document.getElementById('proof-helper-subtitle');

            if (input) input.disabled = true;
            if (dropzone) {
                dropzone.classList.remove('hover:opacity-95', 'cursor-pointer');
                dropzone.classList.add('cursor-not-allowed', 'opacity-80');
            }

            if (imageUrl && wrap && previewImg) {
                placeholder?.classList.add('hidden');
                placeholder?.classList.remove('flex');
                previewImg.classList.remove('hidden');
                previewImg.src = imageUrl;
                wrap.classList.remove('hidden');
                wrap.classList.add('flex');
                if (fileNameEl) fileNameEl.innerText = captionText || 'Bukti pembayaran telah diunggah';
            } else if (isPaid && dropzone) {
                dropzone.innerHTML = `
                    <div class="flex flex-col items-center justify-center py-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-base mb-2">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <p class="text-xs font-bold text-brand-ink">Pembayaran Telah Lunas</p>
                        <p class="text-[10px] text-gray-400 mt-0.5">Unggah bukti pembayaran tidak diperlukan lagi</p>
                    </div>
                `;
            }

            if (subtitle) {
                subtitle.innerText = isPaid
                    ? 'Pembayaran sudah lunas dan terverifikasi'
                    : (isRejected ? 'Transaksi ini telah ditolak dan dibatalkan. Silakan buat pesanan baru dari katalog.' : 'Bukti pembayaran sudah diunggah dan terkunci');
            }

            if (tag) {
                tag.classList.remove('hidden');
                tag.className = isPaid
                    ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[10px] font-extrabold px-2.5 py-1 rounded-full'
                    : (isRejected
                        ? 'bg-red-500/15 text-red-600 dark:text-red-400 text-[10px] font-extrabold px-2.5 py-1 rounded-full'
                        : 'bg-blue-500/15 text-blue-600 dark:text-blue-400 text-[10px] font-extrabold px-2.5 py-1 rounded-full');
                tag.innerText = isPaid ? 'Lunas' : (isRejected ? 'Ditolak' : 'Menunggu Konfirmasi');
            }

            if (btn) {
                btn.disabled = true;
                btn.className = isRejected
                    ? 'w-full py-3 rounded-full bg-red-500/15 text-red-600 dark:text-red-400 text-xs font-extrabold cursor-not-allowed transition-all'
                    : 'w-full py-3 rounded-full bg-gray-200 dark:bg-white/10 text-gray-400 text-xs font-extrabold cursor-not-allowed transition-all';
                btn.innerText = isPaid
                    ? 'Pembayaran Sudah Lunas'
                    : (isRejected ? 'Pembayaran Ditolak — Nota Tidak Berlaku' : 'Bukti Pembayaran Sudah Diupload');
            }

            const badge = document.getElementById('invoice-status-badge');
            const icon  = document.getElementById('invoice-status-icon');
            const text  = document.getElementById('invoice-status-text');
            if (!isPaid && !isRejected && badge && icon && text) {
                badge.className = 'inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-blue-500/15 text-blue-600 dark:text-blue-400';
                icon.className  = 'bi bi-hourglass-split';
                text.innerText  = 'STATUS: MENUNGGU KONFIRMASI';
            }
        }

        async function handlePaymentProofSubmit(e) {
            e.preventDefault();
            if (isProofLocked) return;

            const fileInput = document.getElementById('payment-proof-input');
            if (!fileInput || !fileInput.files || !fileInput.files[0]) return;

            const btn = document.getElementById('btn-submit-proof');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || "{{ csrf_token() }}";
            const formData = new FormData();
            formData.append('payment_proof', fileInput.files[0]);

            btn.disabled = true;
            btn.innerText = 'Mengunggah Bukti...';

            try {
                const res = await fetch(`/api/bookings/${encodeURIComponent(invoiceBookingCode)}/payment-proof`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: formData,
                });
                const json = await res.json();

                if (!res.ok || !json.success) {
                    alert(json.message || 'Gagal mengunggah bukti pembayaran.');
                    btn.disabled = false;
                    btn.innerText = 'Kirim Bukti Pembayaran';
                    return;
                }

                applyLockedProofUI(json.payment_proof_url, 'Bukti pembayaran telah diunggah', false);
            } catch (err) {
                alert('Koneksi ke server API gagal saat mengunggah bukti.');
                btn.disabled = false;
                btn.innerText = 'Kirim Bukti Pembayaran';
            }
        }

        document.addEventListener('DOMContentLoaded', loadInvoiceFromApi);
    </script>
</body>
</html>