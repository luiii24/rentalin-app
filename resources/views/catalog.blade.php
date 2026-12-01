@extends('layouts.app')

@section('title', 'Cari & Pilih Armada - Rentalin')

@section('content')
    <div class="relative overflow-x-clip">
        <!-- ================= LAYER BACKGROUND DEKORATIF ================= -->
        <div class="absolute inset-x-0 top-0 h-[26rem] pointer-events-none bg-gradient-to-b from-white/90 via-brand-yellowSoft/35 to-transparent dark:from-[#1B1D22]/75 dark:via-brand-yellow/5 dark:to-transparent"></div>
        <div class="absolute inset-x-0 top-0 h-[32rem] pointer-events-none opacity-75 dark:opacity-35 bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] dark:bg-[radial-gradient(#2e323d_1px,transparent_1px)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_85%_70%_at_50%_15%,#000_65%,transparent_100%)]"></div>
        <div class="absolute -top-24 -left-24 w-80 h-80 sm:w-[26rem] sm:h-[26rem] rounded-full bg-brand-yellow/20 dark:bg-brand-yellow/10 blur-3xl pointer-events-none"></div>
        <div class="absolute top-16 -right-24 w-80 h-80 sm:w-[26rem] sm:h-[26rem] rounded-full bg-brand-pink/15 dark:bg-brand-pink/10 blur-3xl pointer-events-none"></div>

        <svg class="absolute inset-x-0 top-12 w-full h-56 pointer-events-none text-brand-ink/[0.04] dark:text-white/[0.03]" viewBox="0 0 1440 220" fill="none" preserveAspectRatio="none">
            <path d="M-40 165C260 65 520 215 820 120C1080 38 1280 95 1480 45" stroke="currentColor" stroke-width="2" stroke-dasharray="8 8"/>
            <path d="M-40 190C280 95 540 235 840 145C1100 65 1300 120 1480 75" stroke="currentColor" stroke-width="1.5"/>
        </svg>

        <!-- ================= KONTEN UTAMA KATALOG ================= -->
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
            <div class="text-center mb-8">
                <h1 class="text-2xl sm:text-4xl font-extrabold text-brand-ink mb-2">Cari & Pilih Kendaraan</h1>
                <p class="text-gray-500 text-xs sm:text-sm">Ketik nama kendaraan, tambah ke keranjang untuk sewa beberapa unit sekaligus, atau klik Sewa langsung</p>
            </div>

            <!-- SINGLE PILL SEARCH BAR + CUSTOM POPOVER FILTER -->
            <div class="relative max-w-2xl mx-auto mb-10 sm:mb-12">
                <div class="flex items-center bg-brand-canvas border border-gray-200/80 focus-within:border-brand-pink rounded-full p-1.5 shadow-xs transition">
                    <div class="w-10 h-10 rounded-full bg-white text-brand-pink flex items-center justify-center flex-shrink-0 shadow-2xs">
                        <i class="bi bi-search text-sm"></i>
                    </div>

                    <input type="text" id="filter-query" oninput="applyVehicleFilters()"
                        value="{{ request('q') }}"
                        placeholder="Cari mobil, motor, matic, Avanza..."
                        class="flex-1 !bg-transparent border-none outline-none px-3.5 text-sm font-semibold text-brand-ink placeholder:font-normal placeholder:text-gray-400">

                    <button type="button" id="clear-query-btn" onclick="clearSearchQuery()" title="Hapus pencarian"
                        class="hidden w-8 h-8 rounded-full text-gray-400 hover:text-brand-ink flex items-center justify-center transition">
                        <i class="bi bi-x-circle-fill text-sm"></i>
                    </button>

                    <button type="button" id="toggle-filter-btn" onclick="toggleFilterPopover(event)" title="Filter Pencarian"
                        class="relative w-10 h-10 rounded-full hover:bg-white text-brand-ink flex items-center justify-center flex-shrink-0 transition">
                        <i class="bi bi-sliders2 text-base"></i>
                        <span id="active-filter-badge" class="hidden absolute -top-0.5 -right-0.5 w-4 h-4 rounded-full bg-brand-pink text-white text-[9px] font-extrabold flex items-center justify-center shadow-2xs">
                            0
                        </span>
                    </button>
                </div>

                <!-- PANEL POPOVER FILTER -->
                <div id="filter-popover" onclick="event.stopPropagation()" class="hidden absolute right-0 left-0 sm:left-auto sm:w-[340px] mt-2.5 bg-white rounded-3xl shadow-2xl border border-gray-100 p-5 z-30 transition-all duration-200 origin-top-right scale-95 opacity-0">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100">
                        <span class="font-extrabold text-xs uppercase tracking-wider text-brand-ink flex items-center gap-2">
                            <i class="bi bi-funnel text-brand-pink"></i> Filter Armada
                        </span>
                        <button type="button" onclick="resetAllFilters()" class="text-[11px] font-bold text-brand-pink hover:underline">
                            Reset Semua
                        </button>
                    </div>

                    <div class="space-y-4">
                        <x-datepicker
                            name="date"
                            id="filter-date"
                            label="Tanggal Butuh / Pengambilan"
                            :value="request('date', date('Y-m-d'))"
                            :min="date('Y-m-d')"
                            onchange="applyVehicleFilters"
                        />

                        <x-select
                            name="category"
                            id="filter-category"
                            label="Kategori"
                            :options="['all' => 'Semua Kategori']"
                            :selected="request('category', 'all')"
                            onchange="applyVehicleFilters"
                        />

                        <x-select
                            name="status"
                            id="filter-status"
                            label="Ketersediaan"
                            :options="['all' => 'Semua Unit', 'tersedia' => 'Hanya yang Tersedia']"
                            :selected="request('status', 'all')"
                            onchange="applyVehicleFilters"
                        />

                        <x-select
                            name="sort"
                            id="filter-sort"
                            label="Urutkan Tarif"
                            :options="[
                                'default' => 'Rekomendasi Default',
                                'price_asc' => 'Harga Terendah',
                                'price_desc' => 'Harga Tertinggi',
                            ]"
                            :selected="request('sort', 'default')"
                            onchange="applyVehicleFilters"
                        />
                    </div>

                    <button type="button" onclick="closeFilterPopover()" class="mt-5 w-full py-2.5 rounded-full bg-brand-pink hover:bg-brand-pinkHover text-white text-xs font-bold transition shadow-xs">
                        Terapkan Filter
                    </button>
                </div>

                <!-- Baris Info Kecil di Bawah Search Bar -->
                <div class="flex items-center justify-between px-4 mt-2.5 text-[11px] text-gray-400">
                    <span>Menampilkan <strong id="visible-count" class="text-brand-ink">0</strong> armada untuk <strong id="info-selected-date" class="text-brand-ink"></strong></span>
                    <span id="active-filter-summary" class="text-brand-pink font-semibold"></span>
                </div>
            </div>

            <!-- GRID KENDARAAN (DIISI OLEH REST API) -->
            <div id="vehicle-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 sm:gap-7">
                <div id="catalog-loading-state" class="col-span-full text-center py-14 bg-brand-canvas rounded-3xl">
                    <p class="text-gray-500 text-xs font-bold">Memuat daftar armada dari API...</p>
                </div>

                <div id="empty-filter-state" class="hidden col-span-full text-center py-14 bg-brand-canvas rounded-3xl px-4">
                    <div class="w-12 h-12 rounded-full bg-brand-pink/15 text-brand-pink inline-flex items-center justify-center text-xl mb-3">
                        <i class="bi bi-search"></i>
                    </div>
                    <h3 class="font-extrabold text-base text-brand-ink mb-1">Kendaraan tidak ditemukan</h3>
                    <p class="text-xs text-gray-500 mb-4">Coba ubah kata kunci pencarian atau pilih filter lain.</p>
                    <button type="button" onclick="resetAllFilters()" class="bg-brand-pink hover:bg-brand-pinkHover text-white text-xs font-bold px-5 py-2.5 rounded-full transition">
                        Tampilkan Semua Armada
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- TOAST NOTIFIKASI KERANJANG -->
    <div id="catalog-cart-toast" class="fixed bottom-24 right-5 z-50 hidden items-center gap-2.5 bg-[#111216] text-white text-xs font-bold px-4 py-3 rounded-2xl shadow-xl border border-white/10 transition-all duration-200">
        <span class="w-6 h-6 rounded-full bg-brand-pink text-white flex items-center justify-center flex-shrink-0">
            <i class="bi bi-cart-check-fill text-xs"></i>
        </span>
        <span id="catalog-cart-toast-text">Unit ditambahkan ke keranjang</span>
    </div>

    <!-- MODAL GALERI FOTO DETAIL -->
    <div id="galleryModal" class="fixed inset-0 bg-black/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-2xl overflow-hidden shadow-2xl border border-gray-100">
            <div class="p-4 sm:p-5 border-b border-gray-100 flex justify-between items-center">
                <div>
                    <h3 id="gal-title" class="font-extrabold text-base sm:text-lg text-brand-ink">Detail Kendaraan</h3>
                    <p id="gal-spec" class="text-xs text-gray-500">Spesifikasi</p>
                </div>
                <button type="button" onclick="closePublicModal('galleryModal')" class="w-9 h-9 rounded-full bg-brand-canvas hover:bg-gray-200 flex items-center justify-center text-gray-600 transition">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="p-4 sm:p-6">
                <div class="aspect-[16/10] bg-brand-canvas rounded-2xl overflow-hidden mb-4">
                    <img id="gal-main-img" src="" alt="Preview" class="w-full h-full object-cover">
                </div>
                <div id="gal-thumbs" class="flex gap-2.5 overflow-x-auto pb-2"></div>
            </div>
        </div>
    </div>

    <!-- MODAL FORM PEMESANAN LANGSUNG (1 UNIT - POST KE /api/bookings) -->
    <div id="bookingModal" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl border border-gray-100">
            <div class="p-5 sm:p-6 border-b border-gray-100 flex justify-between items-center sticky top-0 bg-white z-10">
                <h2 class="text-lg sm:text-xl font-extrabold text-brand-ink">Lengkapi Pesanan</h2>
                <button type="button" onclick="closePublicModal('bookingModal')" class="w-8 h-8 rounded-full bg-brand-canvas text-gray-500 hover:text-brand-ink flex items-center justify-center cursor-pointer">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            
            <form id="apiBookingForm" onsubmit="submitBookingApi(event)" class="p-5 sm:p-6">
                <input type="hidden" name="vehicle_id" id="b-vehicleId">

                <div id="booking-api-error" class="hidden mb-4 p-3.5 rounded-2xl bg-brand-pinkSoft text-brand-pink text-xs font-bold"></div>

                <div class="bg-brand-yellowSoft border border-brand-yellow/50 p-4 rounded-2xl mb-5 flex items-center justify-between gap-2">
                    <div>
                        <h4 id="b-vehicleName" class="font-bold text-sm sm:text-base text-brand-ink">Nama Kendaraan</h4>
                        <p id="b-vehicleSpec" class="text-xs text-gray-600">Spesifikasi</p>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <p id="b-vehiclePrice" class="text-xs sm:text-sm font-extrabold text-brand-ink">Rp 0 / hari</p>
                    </div>
                </div>

                <div class="space-y-4 mb-5">
                    <div>
                        <label class="block text-xs font-extrabold text-brand-ink mb-1.5">Nama Lengkap (Sesuai KTP)</label>
                        <input type="text" name="customer_name" required class="w-full border border-gray-200 rounded-2xl px-4 py-3 text-xs font-semibold focus:outline-none focus:border-brand-pink" placeholder="Contoh: Budi Santoso">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-brand-ink mb-1.5">Nomor WhatsApp</label>
                        <input type="tel" name="customer_phone" required class="w-full border border-gray-200 rounded-2xl px-4 py-3 text-xs font-semibold focus:outline-none focus:border-brand-pink" placeholder="0812xxxxxxxx">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-datepicker
                            name="pickup_date"
                            id="b-date"
                            label="Tgl Pengambilan"
                            :value="date('Y-m-d')"
                            :min="date('Y-m-d')"
                        />
                        <x-select
                            name="duration_days"
                            id="b-duration"
                            label="Durasi Sewa"
                            :options="[
                                '1' => '1 Hari',
                                '2' => '2 Hari',
                                '3' => '3 Hari',
                                '5' => '5 Hari',
                                '7' => '7 Hari',
                                'custom' => 'Custom Hari...',
                            ]"
                            selected="1"
                            onchange="handleBookingDurationChange"
                        />
                    </div>

                    <!-- INPUT DURASI CUSTOM (MUNCUL SAAT PILIH CUSTOM HARI) -->
                    <div id="b-custom-duration-wrap" class="hidden">
                        <label class="block text-xs font-extrabold text-brand-ink mb-1.5">Jumlah Hari Sewa (Custom)</label>
                        <div class="relative">
                            <input type="number" id="b-custom-duration-input" min="1" max="365" value="1"
                                oninput="updateEstimatedTotal()"
                                class="w-full border border-gray-200 rounded-2xl px-4 py-3 pr-14 text-xs font-extrabold focus:outline-none focus:border-brand-pink"
                                placeholder="Masukkan jumlah hari">
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">Hari</span>
                        </div>
                    </div>
                </div>

                <div class="bg-brand-canvas rounded-2xl p-4 mb-5 flex justify-between items-center">
                    <span class="text-xs font-semibold text-gray-600">Estimasi Total Bayar (QRIS):</span>
                    <span id="b-estimatedTotal" class="text-base sm:text-lg font-extrabold text-brand-ink">Rp 0</span>
                </div>

                <label class="flex items-start gap-3 mb-6 cursor-pointer">
                    <input type="checkbox" required class="mt-0.5 w-4 h-4 accent-brand-pink border-gray-300 rounded">
                    <span class="text-xs text-gray-500 leading-relaxed">
                        Saya bersedia menitipkan <strong>KTP Asli</strong> saat pengambilan unit dan menyelesaikan pembayaran QRIS pada nota digital.
                    </span>
                </label>

                <button type="submit" id="btn-submit-booking" class="w-full bg-brand-pink hover:bg-brand-pinkHover text-white rounded-full py-3.5 text-sm font-bold shadow-sm transition cursor-pointer">
                    Buat Nota Digital & QRIS
                </button>
            </form>
        </div>
    </div>

    <script>
        var catalogTodayStr = "{{ date('Y-m-d') }}";
        var catalogVehiclesCache = [];
        var catalogValidCategorySlugs = new Set(['all']);
        var catalogToastTimer = null;

        function escapeCatalogHtml(str) {
            return String(str || '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        function showCatalogCartToast(message) {
            const toast = document.getElementById('catalog-cart-toast');
            const textEl = document.getElementById('catalog-cart-toast-text');
            if (!toast || !textEl) return;

            textEl.innerText = message;
            toast.classList.remove('hidden');
            toast.classList.add('flex');

            if (catalogToastTimer) clearTimeout(catalogToastTimer);
            catalogToastTimer = setTimeout(() => {
                toast.classList.add('hidden');
                toast.classList.remove('flex');
            }, 2400);
        }

        function getStoredCartItems() {
            try {
                if (window.RentalinCart && typeof window.RentalinCart.getItems === 'function') {
                    return window.RentalinCart.getItems();
                }
                const raw = localStorage.getItem('rentalin_cart');
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        }

        function getCartCountForVehicle(v) {
            const items = getStoredCartItems();
            const unitIds = new Set(Array.isArray(v.available_unit_ids) ? v.available_unit_ids.map(Number) : [Number(v.id)]);
            const targetName = String(v.name || '').trim().toLowerCase();

            return items.reduce((sum, item) => {
                const itemId = Number(item.vehicle_id || item.id || 0);
                const itemName = String(item.name || '').trim().toLowerCase();
                if (unitIds.has(itemId) || (targetName && itemName === targetName)) {
                    return sum + (Number(item.qty || item.quantity || 1) || 1);
                }
                return sum;
            }, 0);
        }

        function syncCartButtonBadges() {
            catalogVehiclesCache.forEach((v, idx) => {
                const badge = document.getElementById(`cart-btn-badge-${idx}`);
                if (!badge) return;
                const count = getCartCountForVehicle(v);
                if (count > 0) {
                    badge.innerText = count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            });
        }

        function addVehicleToCartByIndex(idx, btnEl) {
            const v = catalogVehiclesCache[idx];
            if (!v) return;

            const maxStock = Number(v.available_stock || 0);
            if (maxStock < 1) return;

            const currentQtyInCart = getCartCountForVehicle(v);
            if (currentQtyInCart >= maxStock) {
                showCatalogCartToast(`Maksimal ${maxStock} unit ${v.name} tersedia di stok`);
                return;
            }

            const images = Array.isArray(v.image_urls) && v.image_urls.length > 0
                ? v.image_urls
                : ['https://placehold.co/600x450/f3f4f6/9ca3af?text=No+Image'];

            const unitIds = Array.isArray(v.available_unit_ids) && v.available_unit_ids.length > 0
                ? v.available_unit_ids.map(Number)
                : [Number(v.id)];
            const chosenUnitId = unitIds[Math.min(currentQtyInCart, unitIds.length - 1)] || Number(v.id);

            const payload = {
                vehicle_id: chosenUnitId,
                id: chosenUnitId,
                group_key: String(v.name || '').trim().toLowerCase(),
                available_unit_ids: unitIds,
                name: v.name,
                spec: v.clean_spec || v.spec || '',
                category_name: v.category?.name || 'Unit',
                price_per_day: Number(v.price_per_day || 0),
                image_url: images[0],
                available_stock: maxStock,
                qty: 1,
                quantity: 1,
            };

            if (window.RentalinCart && typeof window.RentalinCart.add === 'function') {
                window.RentalinCart.add(payload);
            } else if (typeof window.addToRentalCart === 'function') {
                window.addToRentalCart(payload);
            } else {
                const cart = getStoredCartItems();
                const existingIdx = cart.findIndex(item =>
                    String(item.name || '').trim().toLowerCase() === payload.group_key
                );

                if (existingIdx > -1) {
                    const nextQty = Math.min(maxStock, (Number(cart[existingIdx].qty || cart[existingIdx].quantity || 1) || 1) + 1);
                    cart[existingIdx].qty = nextQty;
                    cart[existingIdx].quantity = nextQty;
                    cart[existingIdx].available_stock = maxStock;
                    cart[existingIdx].available_unit_ids = unitIds;
                } else {
                    cart.push(payload);
                }

                localStorage.setItem('rentalin_cart', JSON.stringify(cart));
                window.dispatchEvent(new CustomEvent('rentalin:cart-updated', { detail: { items: cart } }));
                window.dispatchEvent(new Event('storage'));
            }

            syncCartButtonBadges();

            if (btnEl) {
                btnEl.classList.add('scale-110', 'bg-brand-pink', 'text-white');
                setTimeout(() => {
                    btnEl.classList.remove('scale-110', 'bg-brand-pink', 'text-white');
                }, 260);
            }

            showCatalogCartToast(`${v.name} (+1) masuk ke keranjang`);
        }

        function readRawControl(id, name) {
            const el = document.getElementById(id);
            const candidates = [
                el?.value,
                el?.dataset?.value,
                el?.querySelector(`input[name="${name}"], select[name="${name}"]`)?.value,
                el?.closest('.custom-select-group, .custom-datepicker-group')?.querySelector(`input[name="${name}"], select[name="${name}"]`)?.value,
                document.querySelector(`input[name="${name}"], select[name="${name}"]`)?.value
            ];
            for (const c of candidates) {
                if (typeof c === 'string' && c.trim() !== '' && c !== 'undefined' && c !== 'null') {
                    return c.trim();
                }
            }
            return '';
        }

        function writeRawControl(id, name, val) {
            const el = document.getElementById(id);
            if (el && 'value' in el) el.value = val;
            if (el) el.dataset.value = val;

            const groupInput = el?.closest('.custom-select-group, .custom-datepicker-group')?.querySelector(`input[name="${name}"], select[name="${name}"]`);
            if (groupInput) groupInput.value = val;

            const namedInput = document.querySelector(`#filter-popover input[name="${name}"], #filter-popover select[name="${name}"]`);
            if (namedInput) namedInput.value = val;
        }

        function getValidatedFilterState() {
            const rawDate = readRawControl('filter-date', 'date');
            const pickedDate = (/^\d{4}-\d{2}-\d{2}$/.test(rawDate) && rawDate >= catalogTodayStr)
                ? rawDate
                : catalogTodayStr;

            const rawCat = readRawControl('filter-category', 'category');
            const cat = catalogValidCategorySlugs.has(rawCat) ? rawCat : 'all';

            const rawStatus = readRawControl('filter-status', 'status');
            const status = ['all', 'tersedia', 'tidak'].includes(rawStatus) ? rawStatus : 'all';

            const rawSort = readRawControl('filter-sort', 'sort');
            const sort = ['default', 'price_asc', 'price_desc'].includes(rawSort) ? rawSort : 'default';

            return { pickedDate, cat, status, sort };
        }

        function toggleFilterPopover(e) {
            if (e) e.stopPropagation();
            const popover = document.getElementById('filter-popover');
            const isHidden = popover.classList.contains('hidden');

            if (isHidden) {
                popover.classList.remove('hidden');
                requestAnimationFrame(() => {
                    popover.classList.remove('scale-95', 'opacity-0');
                    popover.classList.add('scale-100', 'opacity-100');
                });
            } else {
                closeFilterPopover();
            }
        }

        function closeFilterPopover() {
            const popover = document.getElementById('filter-popover');
            if (!popover || popover.classList.contains('hidden')) return;
            window.RentalinUI?.closeAllDropdowns();
            window.RentalinUI?.closeAllDatePickers();
            popover.classList.remove('scale-100', 'opacity-100');
            popover.classList.add('scale-95', 'opacity-0');
            setTimeout(() => popover.classList.add('hidden'), 180);
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('#filter-popover') && !e.target.closest('#toggle-filter-btn')) {
                closeFilterPopover();
            }
        });

        function populateCategoryDropdownFromApi(categories) {
            const catEl = document.getElementById('filter-category');
            const list = Array.isArray(categories) ? categories : [];
            catalogValidCategorySlugs = new Set(['all', ...list.map(c => String(c.slug))]);

            if (!catEl) return;

            const urlCat = new URLSearchParams(window.location.search).get('category') || '';
            const currentVal = catalogValidCategorySlugs.has(urlCat) ? urlCat : 'all';
            const options = [{ slug: 'all', name: 'Semua Kategori' }, ...list];

            if (catEl.tagName === 'SELECT') {
                catEl.innerHTML = options.map(cat =>
                    `<option value="${escapeCatalogHtml(cat.slug)}">${escapeCatalogHtml(cat.name)}</option>`
                ).join('');
                catEl.value = currentVal;
                return;
            }

            const catGroup = catEl.closest('.custom-select-group') || catEl;
            const catMenu = catGroup.querySelector('.custom-select-menu');
            if (catMenu) {
                catMenu.innerHTML = options.map(cat => `
                    <button type="button"
                        data-value="${escapeCatalogHtml(cat.slug)}"
                        data-label="${escapeCatalogHtml(cat.name)}"
                        onclick="RentalinUI.selectOption(this, this.dataset.value, this.dataset.label)"
                        class="custom-option w-full px-4 py-2.5 text-left text-xs font-semibold text-brand-ink hover:bg-brand-pinkSoft/60 hover:text-brand-pink flex items-center justify-between transition cursor-pointer">
                        <span>${escapeCatalogHtml(cat.name)}</span>
                        <i class="bi bi-check2 text-sm text-brand-pink hidden"></i>
                    </button>
                `).join('');
            }

            window.RentalinUI?.setSelectValue('filter-category', currentVal);
            writeRawControl('filter-category', 'category', currentVal);
        }

        function renderCatalogCardsFromApi(vehicles) {
            const grid = document.getElementById('vehicle-grid');
            const loadingState = document.getElementById('catalog-loading-state');
            const emptyState = document.getElementById('empty-filter-state');

            if (loadingState) loadingState.remove();
            grid.querySelectorAll('.vehicle-card').forEach(el => el.remove());

            vehicles.forEach((v, index) => {
                const images = Array.isArray(v.image_urls) && v.image_urls.length > 0
                    ? v.image_urls
                    : ['https://placehold.co/600x450/f3f4f6/9ca3af?text=No+Image'];
                const coverImage = images[0];
                const isAvailable = v.status === 'tersedia' && Number(v.available_stock) > 0;
                const catName = v.category?.name || 'Unit';
                const catSlug = v.category?.slug || 'all';
                const specText = v.clean_spec || v.spec || '';
                const searchHaystack = `${v.name} ${specText} ${catName}`.toLowerCase();

                let badgeHtml = '';
                if (v.status === 'maintenance') {
                    badgeHtml = `<span class="bg-amber-500 text-white text-[10px] font-bold uppercase px-2.5 py-1 rounded-full shadow-xs">Maintenance</span>`;
                } else if (isAvailable) {
                    badgeHtml = `<span class="bg-brand-yellow text-[#1E1E1E] text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-full shadow-xs">Sisa ${v.available_stock} Unit</span>`;
                } else {
                    badgeHtml = `<span class="bg-gray-800 text-white text-[10px] font-bold uppercase px-2.5 py-1 rounded-full shadow-xs">Stok Habis</span>`;
                }

                const actionBtnHtml = isAvailable
                    ? `<div class="flex items-center gap-1.5 flex-shrink-0">
                            <button type="button"
                                onclick="addVehicleToCartByIndex(${index}, this)"
                                title="Tambah ke Keranjang Multi-Unit"
                                class="relative w-9 h-9 rounded-full bg-brand-pinkSoft hover:bg-brand-pink text-brand-pink hover:text-white flex items-center justify-center transition-all duration-200 cursor-pointer shadow-2xs">
                                <i class="bi bi-cart-plus-fill text-sm"></i>
                                <span id="cart-btn-badge-${index}"
                                    class="hidden absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-brand-ink text-white text-[9px] font-extrabold flex items-center justify-center shadow-2xs">
                                    0
                                </span>
                            </button>
                            <button type="button"
                                onclick="openBookingModalByIndex(${index})"
                                class="bg-brand-pink hover:bg-brand-pinkHover text-white px-4 py-2 rounded-full text-xs font-bold transition shadow-xs cursor-pointer">
                                Sewa
                            </button>
                       </div>`
                    : `<button type="button" disabled class="bg-gray-100 dark:bg-gray-800 text-gray-400 px-4 py-2 rounded-full text-xs font-semibold cursor-not-allowed">Habis</button>`;

                const card = document.createElement('div');
                card.className = 'vehicle-card group flex flex-col bg-white rounded-3xl border border-gray-100/80 p-3.5 shadow-2xs hover:shadow-md transition duration-300';
                card.dataset.order = index;
                card.dataset.price = v.price_per_day;
                card.dataset.search = searchHaystack;
                card.dataset.category = catSlug;
                card.dataset.status = isAvailable ? 'tersedia' : 'tidak';

                card.innerHTML = `
                    <div onclick="openGalleryModalByIndex(${index})"
                         class="relative overflow-hidden rounded-2xl bg-brand-canvas aspect-[4/3] mb-4 cursor-pointer">
                        <img src="${escapeCatalogHtml(coverImage)}" alt="${escapeCatalogHtml(v.name)}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500 ${!isAvailable ? 'grayscale opacity-75' : ''}">
                        <div class="absolute top-2.5 left-2.5 flex gap-1.5">${badgeHtml}</div>
                        <span class="absolute bottom-2.5 right-2.5 bg-white/95 backdrop-blur-xs text-brand-ink text-[10px] font-bold px-2.5 py-1 rounded-full shadow-xs flex items-center gap-1">
                            <i class="bi bi-images text-brand-pink"></i> ${images.length} Foto
                        </span>
                    </div>

                    <div class="px-1 flex-1 flex flex-col">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <h3 class="text-base font-bold text-brand-ink truncate">${escapeCatalogHtml(v.name)}</h3>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 bg-brand-canvas px-2.5 py-0.5 rounded-full flex-shrink-0">
                                ${escapeCatalogHtml(catName)}
                            </span>
                        </div>
                        <p class="text-gray-500 text-xs mb-4">${escapeCatalogHtml(specText)}</p>

                        <div class="flex items-center justify-between gap-2 mt-auto pt-3 border-t border-gray-100">
                            <div class="font-extrabold text-brand-ink text-sm">
                                Rp ${Number(v.price_per_day || 0).toLocaleString('id-ID')}
                                <span class="text-xs font-normal text-gray-400">/hari</span>
                            </div>
                            ${actionBtnHtml}
                        </div>
                    </div>
                `;

                grid.insertBefore(card, emptyState);
            });

            syncCartButtonBadges();
        }

        async function loadCatalogFromApi() {
            try {
                const res = await fetch('/api/vehicles', {
                    headers: { 'Accept': 'application/json' },
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Gagal memuat armada');
                }

                catalogVehiclesCache = Array.isArray(json.data?.vehicles) ? json.data.vehicles : [];
                populateCategoryDropdownFromApi(json.data?.categories || []);

                const params = new URLSearchParams(window.location.search);
                const initDate = (params.get('date') && params.get('date') >= catalogTodayStr) ? params.get('date') : catalogTodayStr;
                const initCat = catalogValidCategorySlugs.has(params.get('category')) ? params.get('category') : 'all';
                const initStatus = ['all', 'tersedia'].includes(params.get('status')) ? params.get('status') : 'all';
                const initSort = ['default', 'price_asc', 'price_desc'].includes(params.get('sort')) ? params.get('sort') : 'default';

                window.RentalinUI?.setDateValue('filter-date', initDate);
                window.RentalinUI?.setSelectValue('filter-category', initCat);
                window.RentalinUI?.setSelectValue('filter-status', initStatus);
                window.RentalinUI?.setSelectValue('filter-sort', initSort);

                writeRawControl('filter-date', 'date', initDate);
                writeRawControl('filter-category', 'category', initCat);
                writeRawControl('filter-status', 'status', initStatus);
                writeRawControl('filter-sort', 'sort', initSort);

                renderCatalogCardsFromApi(catalogVehiclesCache);
                applyVehicleFilters();
            } catch (err) {
                const loadingState = document.getElementById('catalog-loading-state');
                if (loadingState) {
                    loadingState.innerHTML = `<p class="text-brand-pink text-xs font-bold">Gagal memuat data armada dari API. Silakan muat ulang halaman.</p>`;
                }
            }
        }

        function applyVehicleFilters() {
            const queryInput = document.getElementById('filter-query');
            const query = (queryInput?.value || '').trim().toLowerCase();
            const { pickedDate, cat, status, sort } = getValidatedFilterState();

            document.getElementById('clear-query-btn')?.classList.toggle('hidden', query === '');

            const d = new Date(pickedDate + 'T00:00:00');
            const monthShort = window.RentalinUI?.monthShort || ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            if (!isNaN(d)) {
                document.getElementById('info-selected-date').innerText =
                    `${d.getDate()} ${monthShort[d.getMonth()]} ${d.getFullYear()}`;
            }

            let activeFilterCount = 0;
            if (pickedDate !== catalogTodayStr) activeFilterCount++;
            if (cat !== 'all') activeFilterCount++;
            if (status !== 'all') activeFilterCount++;
            if (sort !== 'default') activeFilterCount++;

            const badge = document.getElementById('active-filter-badge');
            if (badge) {
                badge.innerText = activeFilterCount;
                badge.classList.toggle('hidden', activeFilterCount === 0);
            }

            const summaryEl = document.getElementById('active-filter-summary');
            if (summaryEl) {
                summaryEl.innerText = activeFilterCount > 0 ? `${activeFilterCount} filter aktif` : '';
            }

            const grid = document.getElementById('vehicle-grid');
            const cards = Array.from(document.querySelectorAll('.vehicle-card'));

            cards.sort((a, b) => {
                if (sort === 'price_asc') return parseInt(a.dataset.price) - parseInt(b.dataset.price);
                if (sort === 'price_desc') return parseInt(b.dataset.price) - parseInt(a.dataset.price);
                return parseInt(a.dataset.order) - parseInt(b.dataset.order);
            });

            let visibleCount = 0;
            cards.forEach(card => {
                grid.appendChild(card);
                const matchQuery = query === '' || card.dataset.search.includes(query);
                const matchCat = cat === 'all' || card.dataset.category === cat;
                const matchStatus = status === 'all' || card.dataset.status === status;
                const isVisible = matchQuery && matchCat && matchStatus;

                card.classList.toggle('hidden', !isVisible);
                if (isVisible) visibleCount++;
            });

            const emptyState = document.getElementById('empty-filter-state');
            if (emptyState) {
                grid.appendChild(emptyState);
                emptyState.classList.toggle('hidden', visibleCount > 0);
            }

            const countEl = document.getElementById('visible-count');
            if (countEl) countEl.innerText = visibleCount;

            const url = new URL(window.location);
            query ? url.searchParams.set('q', queryInput.value.trim()) : url.searchParams.delete('q');
            pickedDate !== catalogTodayStr ? url.searchParams.set('date', pickedDate) : url.searchParams.delete('date');
            cat !== 'all' ? url.searchParams.set('category', cat) : url.searchParams.delete('category');
            status !== 'all' ? url.searchParams.set('status', status) : url.searchParams.delete('status');
            sort !== 'default' ? url.searchParams.set('sort', sort) : url.searchParams.delete('sort');
            window.history.replaceState({}, '', url);
        }

        function clearSearchQuery() {
            document.getElementById('filter-query').value = '';
            applyVehicleFilters();
        }

        function resetAllFilters() {
            document.getElementById('filter-query').value = '';
            window.RentalinUI?.setDateValue('filter-date', catalogTodayStr);
            window.RentalinUI?.setSelectValue('filter-category', 'all');
            window.RentalinUI?.setSelectValue('filter-status', 'all');
            window.RentalinUI?.setSelectValue('filter-sort', 'default');

            writeRawControl('filter-date', 'date', catalogTodayStr);
            writeRawControl('filter-category', 'category', 'all');
            writeRawControl('filter-status', 'status', 'all');
            writeRawControl('filter-sort', 'sort', 'default');

            applyVehicleFilters();
        }

        function openGalleryModalByIndex(idx) {
            const v = catalogVehiclesCache[idx];
            if (!v) return;
            const images = Array.isArray(v.image_urls) && v.image_urls.length > 0
                ? v.image_urls
                : ['https://placehold.co/600x450/f3f4f6/9ca3af?text=No+Image'];

            document.getElementById('gal-title').innerText = v.name;
            document.getElementById('gal-spec').innerText = v.clean_spec || v.spec || '';
            const mainImg = document.getElementById('gal-main-img');
            const thumbs = document.getElementById('gal-thumbs');

            mainImg.src = images[0];
            thumbs.innerHTML = '';

            images.forEach((src, i) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `w-20 h-14 rounded-xl overflow-hidden flex-shrink-0 border-2 ${i === 0 ? 'border-brand-pink' : 'border-transparent opacity-70 hover:opacity-100'}`;
                btn.innerHTML = `<img src="${escapeCatalogHtml(src)}" class="w-full h-full object-cover">`;
                btn.onclick = () => {
                    mainImg.src = src;
                    thumbs.querySelectorAll('button').forEach(b => b.className = 'w-20 h-14 rounded-xl overflow-hidden flex-shrink-0 border-2 border-transparent opacity-70 hover:opacity-100');
                    btn.className = 'w-20 h-14 rounded-xl overflow-hidden flex-shrink-0 border-2 border-brand-pink';
                };
                thumbs.appendChild(btn);
            });

            openPublicModal('galleryModal');
        }

        var activeDailyPrice = 0;

        function getBookingSelectedDurationDays() {
            const rawVal = readRawControl('b-duration', 'duration_days') || '1';
            if (rawVal === 'custom') {
                const customInput = document.getElementById('b-custom-duration-input');
                return Math.max(1, parseInt(customInput?.value || '1', 10) || 1);
            }
            return Math.max(1, parseInt(rawVal, 10) || 1);
        }

        function handleBookingDurationChange(val) {
            const customWrap = document.getElementById('b-custom-duration-wrap');
            const customInput = document.getElementById('b-custom-duration-input');
            if (val === 'custom') {
                customWrap?.classList.remove('hidden');
                if (customInput) {
                    if (!customInput.value || parseInt(customInput.value, 10) < 1) {
                        customInput.value = '1';
                    }
                    customInput.focus();
                }
            } else {
                customWrap?.classList.add('hidden');
            }
            updateEstimatedTotal();
        }

        function openBookingModalByIndex(idx) {
            const v = catalogVehiclesCache[idx];
            if (!v) return;

            const chosenVehicleId = Array.isArray(v.available_unit_ids) && v.available_unit_ids.length > 0
                ? v.available_unit_ids[0]
                : v.id;

            activeDailyPrice = Number(v.price_per_day || 0);
            document.getElementById('booking-api-error').classList.add('hidden');
            document.getElementById('b-vehicleId').value = chosenVehicleId;
            document.getElementById('b-vehicleName').innerText = v.name;
            document.getElementById('b-vehicleSpec').innerText = v.clean_spec || v.spec || '';
            document.getElementById('b-vehiclePrice').innerText = 'Rp ' + activeDailyPrice.toLocaleString('id-ID') + ' / hari';

            window.RentalinUI?.setSelectValue('b-duration', '1');
            document.getElementById('b-custom-duration-wrap')?.classList.add('hidden');
            const customInput = document.getElementById('b-custom-duration-input');
            if (customInput) customInput.value = '1';

            const { pickedDate } = getValidatedFilterState();
            if (pickedDate) {
                window.RentalinUI?.setDateValue('b-date', pickedDate);
                writeRawControl('b-date', 'pickup_date', pickedDate);
            }

            updateEstimatedTotal();
            openPublicModal('bookingModal');
        }

        function updateEstimatedTotal() {
            const days = getBookingSelectedDurationDays();
            const total = activeDailyPrice * days;
            document.getElementById('b-estimatedTotal').innerText = 'Rp ' + total.toLocaleString('id-ID');
        }

        async function submitBookingApi(e) {
            e.preventDefault();
            const form = document.getElementById('apiBookingForm');
            const errBox = document.getElementById('booking-api-error');
            const btn = document.getElementById('btn-submit-booking');
            const formData = new FormData(form);
            formData.set('duration_days', String(getBookingSelectedDurationDays()));

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || "{{ csrf_token() }}";

            errBox.classList.add('hidden');
            btn.disabled = true;
            btn.innerText = 'Memproses Nota...';

            try {
                const res = await fetch('/api/bookings', {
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
                    const firstErr = json.errors ? Object.values(json.errors)[0]?.[0] : null;
                    errBox.innerText = firstErr || json.message || 'Gagal membuat pesanan.';
                    errBox.classList.remove('hidden');
                    return;
                }

                window.location.href = json.redirect_url || `/nota/${encodeURIComponent(json.booking_code)}`;
            } catch (err) {
                errBox.innerText = 'Koneksi ke server API gagal. Silakan coba lagi.';
                errBox.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                btn.innerText = 'Buat Nota Digital & QRIS';
            }
        }

        window.addEventListener('rentalin:cart-updated', syncCartButtonBadges);
        window.addEventListener('storage', syncCartButtonBadges);

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', loadCatalogFromApi);
        } else {
            setTimeout(loadCatalogFromApi, 0);
        }
    </script>
@endsection