<!DOCTYPE html>
<html lang="id" class="landing-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TaxCalc Unifikasi — Administrasi Pemotongan &amp; Rekapitulasi PPh Unifikasi</title>
    <meta name="description" content="Workspace perhitungan potongan PPh Unifikasi (PER-24/PJ/2021), pengelolaan tagihan vendor, rekapitulasi masa pajak, dan cetak slip bukti pemotongan.">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|jetbrains-mono:400,500,600" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-slate-900 antialiased selection:bg-blue-600 selection:text-white"
    x-data="landingPage()">

    {{-- Top Scroll Progress Bar --}}
    <div class="fixed top-0 left-0 right-0 z-50 h-[2px] bg-transparent pointer-events-none">
        <div class="h-full bg-blue-600 transition-[width] duration-75 ease-out" :style="`width: ${scrollProgress}%`"></div>
    </div>

    {{-- ================= HEADER / NAVIGATION ================= --}}
    <header class="sticky top-0 z-40 transition-all duration-300"
        :class="scrolled ? 'bg-white/92 backdrop-blur-md border-b border-slate-200/90 shadow-[0_1px_12px_rgba(15,23,42,0.04)]' : 'bg-[#F8FAFC]/80 backdrop-blur-sm border-b border-transparent'">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="h-16 flex items-center justify-between gap-6">
                {{-- Brand --}}
                <a href="#top" @click.prevent="scrollToSection('top')" class="flex items-center gap-3 shrink-0 group">
                    <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center shadow-sm shadow-blue-600/20 group-hover:bg-blue-700 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px] text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="5" y="3" width="14" height="18" rx="2" />
                            <rect x="8" y="6" width="8" height="4" rx="0.5" />
                            <circle cx="8.5" cy="14" r="0.6" fill="currentColor" stroke="none" />
                            <circle cx="12" cy="14" r="0.6" fill="currentColor" stroke="none" />
                            <circle cx="15.5" cy="14" r="0.6" fill="currentColor" stroke="none" />
                            <circle cx="8.5" cy="17" r="0.6" fill="currentColor" stroke="none" />
                            <circle cx="12" cy="17" r="0.6" fill="currentColor" stroke="none" />
                            <circle cx="15.5" cy="17" r="0.6" fill="currentColor" stroke="none" />
                        </svg>
                    </div>
                    <div class="leading-none">
                        <span class="font-bold text-slate-900 text-[15px] tracking-tight">TaxCalc <span class="text-blue-600">Unifikasi</span></span>
                        <span class="hidden sm:block text-[10px] font-mono uppercase tracking-widest text-slate-400 mt-0.5">PER-24/PJ/2021</span>
                    </div>
                </a>

                {{-- Desktop Nav with Active Scroll-Spy --}}
                <nav class="hidden md:flex items-center gap-1 text-[13.5px] font-medium">
                    <a href="#kapabilitas" @click.prevent="scrollToSection('kapabilitas')"
                        class="px-3.5 py-2 rounded-lg transition"
                        :class="activeSection === 'kapabilitas' ? 'text-slate-900 bg-slate-200/60 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70'">
                        Kapabilitas
                    </a>
                    <a href="#regulasi" @click.prevent="scrollToSection('regulasi')"
                        class="px-3.5 py-2 rounded-lg transition"
                        :class="activeSection === 'regulasi' ? 'text-slate-900 bg-slate-200/60 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70'">
                        Klaster PPh
                    </a>
                    <a href="#simulasi" @click.prevent="scrollToSection('simulasi')"
                        class="px-3.5 py-2 rounded-lg transition"
                        :class="activeSection === 'simulasi' ? 'text-slate-900 bg-slate-200/60 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70'">
                        Simulasi Tarif
                    </a>
                    <a href="#alur" @click.prevent="scrollToSection('alur')"
                        class="px-3.5 py-2 rounded-lg transition"
                        :class="activeSection === 'alur' ? 'text-slate-900 bg-slate-200/60 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70'">
                        Alur Kerja
                    </a>
                </nav>

                {{-- Actions --}}
                <div class="hidden md:flex items-center gap-2.5">
                    @auth
                        <a href="{{ route('login') }}" class="text-[13.5px] font-semibold text-slate-600 hover:text-slate-900 px-3.5 py-2 rounded-lg hover:bg-slate-100 transition">
                            Login
                        </a>
                        <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[13.5px] font-semibold px-4 py-2.5 transition">
                            Buka Dashboard
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="text-[13.5px] font-semibold text-slate-600 hover:text-slate-900 px-3.5 py-2 rounded-lg hover:bg-slate-100 transition">
                            Login
                        </a>
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-[13.5px] font-semibold px-4 py-2.5 shadow-sm shadow-blue-600/15 transition">
                            Masuk ke Aplikasi
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    @endauth
                </div>

                {{-- Mobile Menu Toggle --}}
                <button type="button" @click="mobileMenu = !mobileMenu" aria-label="Menu"
                    class="md:hidden p-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition">
                    <svg x-show="!mobileMenu" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg x-show="mobileMenu" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Mobile Dropdown --}}
        <div x-show="mobileMenu" x-cloak x-transition
            class="md:hidden bg-white border-t border-slate-200 px-5 py-4 space-y-1">
            <a href="#kapabilitas" @click.prevent="mobileMenu = false; scrollToSection('kapabilitas')" class="block px-3 py-2.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-50">Kapabilitas</a>
            <a href="#regulasi" @click.prevent="mobileMenu = false; scrollToSection('regulasi')" class="block px-3 py-2.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-50">Klaster PPh</a>
            <a href="#simulasi" @click.prevent="mobileMenu = false; scrollToSection('simulasi')" class="block px-3 py-2.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-50">Simulasi Tarif</a>
            <a href="#alur" @click.prevent="mobileMenu = false; scrollToSection('alur')" class="block px-3 py-2.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-50">Alur Kerja</a>
            <div class="pt-3 mt-2 border-t border-slate-100 flex flex-col gap-2">
                <a href="{{ route('login') }}"
                    class="block w-full text-center rounded-xl bg-blue-600 text-white text-sm font-semibold py-2.5">
                    Masuk ke Halaman Login
                </a>
                @auth
                    <a href="{{ url('/dashboard') }}"
                        class="block w-full text-center rounded-xl border border-slate-200 text-slate-700 text-sm font-semibold py-2.5">
                        Buka Dashboard
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- ================= HERO: EDITORIAL SPLIT + LIVE LEDGER SHEET ================= --}}
    <section id="top" class="relative overflow-hidden pt-12 pb-20 lg:pt-20 lg:pb-28 border-b border-slate-200/80">
        {{-- Hairline architectural grid background --}}
        <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgba(15,23,42,0.03)_1px,transparent_1px),linear-gradient(to_bottom,rgba(15,23,42,0.03)_1px,transparent_1px)] bg-[size:48px_48px]"></div>
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-[#F8FAFC] to-transparent"></div>

        <div class="relative max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">

                {{-- Editorial Left --}}
                <div class="lg:col-span-6" data-reveal>
                    <p class="font-mono text-xs uppercase tracking-[0.14em] text-blue-600 font-semibold mb-4">
                        Administrasi PPh Unifikasi &bull; PER-24/PJ/2021
                    </p>

                    <h1 class="text-3xl sm:text-[2.6rem] lg:text-[3.05rem] font-bold text-slate-950 tracking-[-0.03em] leading-[1.12]">
                        Potong, rekap, dan cetak bukti potong invoice vendor tanpa rumus berulang.
                    </h1>

                    <p class="mt-5 text-[15.5px] sm:text-base text-slate-600 leading-[1.7] max-w-xl">
                        Ketika tagihan vendor menumpuk menjelang tutup buku, tim finance dan pajak butuh kepastian angka. TaxCalc Unifikasi mencatat DPP, mengunci tarif Kode Objek Pajak, dan menghitung nominal transfer bersih dalam satu lembar kerja yang rapi.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3.5">
                        <a href="{{ route('login') }}"
                            class="inline-flex items-center gap-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-white text-sm font-semibold px-6 py-3.5 shadow-sm transition">
                            Masuk ke Halaman Login
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>

                        @auth
                            <a href="{{ url('/dashboard') }}"
                                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-5 py-3.5 transition">
                                Buka Dashboard
                            </a>
                        @endauth

                        <a href="#simulasi" @click.prevent="scrollToSection('simulasi')"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-300/90 bg-white hover:border-slate-400 text-slate-700 text-sm font-semibold px-5 py-3.5 transition">
                            Uji simulasi tarif
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                        </a>
                    </div>

                    {{-- Quiet specification bar (not boxy stats) --}}
                    <div class="mt-10 pt-6 border-t border-slate-200/90 flex flex-wrap items-center gap-x-8 gap-y-3 text-xs text-slate-500">
                        <div class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                            <span>Cakupan <strong class="text-slate-800 font-semibold">PPh 23, 4(2), 22, 15 &amp; 26</strong></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            <span>Rekap <strong class="text-slate-800 font-semibold">3 Dimensi Pelaporan</strong></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-700"></span>
                            <span>Format <strong class="text-slate-800 font-semibold">Slip Cetak A4</strong></span>
                        </div>
                    </div>
                </div>

                {{-- Right: Realistic Voucher / Ledger Preview --}}
                <div class="lg:col-span-6" data-reveal data-delay="1">
                    <div class="relative">
                        {{-- Back subtle sheet --}}
                        <div class="hidden sm:block absolute -inset-x-3 -bottom-3 top-6 rounded-2xl bg-slate-200/50 border border-slate-300/50"></div>

                        {{-- Main Ledger Card --}}
                        <div class="relative rounded-2xl bg-white border border-slate-200/90 shadow-[0_20px_50px_-15px_rgba(15,23,42,0.1)] overflow-hidden">
                            {{-- Top Bar --}}
                            <div class="px-6 py-4 bg-slate-950 text-white flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                                    <span class="font-mono text-xs text-slate-300 truncate">LEMBAR KERJA PEMOTONGAN &bull; MASA 08/2026</span>
                                </div>
                                <span class="font-mono text-[11px] text-blue-300 bg-blue-500/15 border border-blue-400/20 px-2.5 py-0.5 rounded-md shrink-0">
                                    Siap Rekonsiliasi
                                </span>
                            </div>

                            {{-- Ledger Rows --}}
                            <div class="p-6 space-y-5">
                                {{-- Selected Transaction Header --}}
                                <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
                                    <div>
                                        <p class="font-mono text-[11px] uppercase tracking-wider text-slate-400">Lawan Transaksi</p>
                                        <p class="text-base font-bold text-slate-900 mt-0.5">PT Mitra Solusi Digital</p>
                                        <p class="font-mono text-xs text-slate-500 mt-0.5">NPWP 02.418.920.1-012.000 &bull; KOP 24-104-04</p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="inline-block rounded-md bg-blue-50 border border-blue-100 text-blue-700 font-mono text-xs font-semibold px-2.5 py-1">
                                            PPh 23 &bull; 2,00%
                                        </span>
                                    </div>
                                </div>

                                {{-- Numeric Accounting Breakdown --}}
                                <div class="space-y-2.5 text-sm">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">Dasar Pengenaan Pajak (DPP)</span>
                                        <span class="font-mono font-semibold tabular-nums text-slate-900">Rp 45.000.000</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">PPh Pasal 23 Dipotong (Jasa IT &amp; Sistem)</span>
                                        <span class="font-mono font-semibold tabular-nums text-rose-600">- Rp 900.000</span>
                                    </div>
                                    <div class="pt-3 border-t border-dashed border-slate-200 flex items-center justify-between">
                                        <span class="font-semibold text-slate-900">Nominal Transfer Bersih ke Vendor</span>
                                        <span class="font-mono text-lg font-bold tabular-nums text-blue-600">Rp 44.100.000</span>
                                    </div>
                                </div>

                                {{-- Recent Masa Pajak Mini Table --}}
                                <div class="rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden">
                                    <div class="px-4 py-2.5 border-b border-slate-200/80 flex items-center justify-between text-[11px] font-mono uppercase tracking-wider text-slate-500">
                                        <span>Antrean Invoice Masa Agustus</span>
                                        <span>Potongan PPh</span>
                                    </div>
                                    <div class="divide-y divide-slate-200/70 text-xs">
                                        <div class="px-4 py-2.5 flex items-center justify-between">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="font-mono text-[11px] text-slate-400">24-104-01</span>
                                                <span class="font-medium text-slate-700 truncate">Konsultan Manajemen Q3</span>
                                            </div>
                                            <span class="font-mono font-semibold tabular-nums text-slate-900 shrink-0">Rp 1.200.000</span>
                                        </div>
                                        <div class="px-4 py-2.5 flex items-center justify-between">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="font-mono text-[11px] text-slate-400">28-403-02</span>
                                                <span class="font-medium text-slate-700 truncate">Sewa Gudang Distribusi</span>
                                            </div>
                                            <span class="font-mono font-semibold tabular-nums text-slate-900 shrink-0">Rp 6.000.000</span>
                                        </div>
                                        <div class="px-4 py-2.5 flex items-center justify-between">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="font-mono text-[11px] text-slate-400">22-100-01</span>
                                                <span class="font-medium text-slate-700 truncate">Pengadaan Perangkat Kantor</span>
                                            </div>
                                            <span class="font-mono font-semibold tabular-nums text-slate-900 shrink-0">Rp 450.000</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- ================= ASYMMETRIC BENTO: KAPABILITAS INTI ================= --}}
    <section id="kapabilitas" class="py-24 bg-[#F8FAFC]">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="max-w-2xl mb-14" data-reveal>
                <p class="font-mono text-xs uppercase tracking-[0.14em] text-blue-600 font-semibold">Kapabilitas Sistem</p>
                <h2 class="mt-2.5 text-2xl sm:text-4xl font-bold text-slate-950 tracking-[-0.025em] leading-tight">
                    Dibangun mengikuti pekerjaan nyata divisi pajak dan pembayaran vendor.
                </h2>
                <p class="mt-3.5 text-[15px] text-slate-600 leading-relaxed">
                    Tidak ada menu yang berlebih. Setiap modul di TaxCalc Unifikasi berfokus pada ketepatan angka potong pungut, kerapian arsip lawan transaksi, dan kesiapan pelaporan bulanan.
                </p>
            </div>

            {{-- Asymmetric 12-Col Bento --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                {{-- Bento 1 (7 cols): Kalkulator & Net Transfer --}}
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 p-7 sm:p-8 flex flex-col justify-between hover:border-slate-300 transition" data-reveal>
                    <div>
                        <div class="flex items-center justify-between gap-4">
                            <span class="font-mono text-xs text-slate-400">01 &bull; HITUNG TAGIHAN</span>
                            <span class="text-xs font-medium text-blue-600 bg-blue-50 px-2.5 py-1 rounded-md">Kalkulasi Otomatis</span>
                        </div>
                        <h3 class="mt-4 text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                            Satu input DPP menghasilkan angka potong dan nilai transfer sekaligus
                        </h3>
                        <p class="mt-2.5 text-sm text-slate-600 leading-relaxed max-w-xl">
                            Tim tidak perlu lagi memindahkan angka dari kalkulator ke lembar transfer bank. Begitu vendor dan Kode Objek Pajak dipilih, potongan PPh serta nilai bersih langsung terkunci di database.
                        </p>
                    </div>

                    {{-- Inline visual formula bar --}}
                    <div class="mt-8 pt-6 border-t border-slate-100 grid grid-cols-3 gap-3 text-xs">
                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
                            <p class="text-slate-400 font-mono text-[10px] uppercase">Nilai Tagihan</p>
                            <p class="mt-1 font-mono font-bold text-slate-900 text-sm sm:text-base tabular-nums">100%</p>
                            <p class="text-slate-500 mt-0.5">DPP Invoice</p>
                        </div>
                        <div class="rounded-xl bg-rose-50/60 border border-rose-200/60 p-3.5">
                            <p class="text-rose-500 font-mono text-[10px] uppercase">Potongan PPh</p>
                            <p class="mt-1 font-mono font-bold text-rose-700 text-sm sm:text-base tabular-nums">Tarif KOP</p>
                            <p class="text-rose-600/80 mt-0.5">Kewajiban Pajak</p>
                        </div>
                        <div class="rounded-xl bg-blue-50/70 border border-blue-200/70 p-3.5">
                            <p class="text-blue-600 font-mono text-[10px] uppercase">Dibayarkan</p>
                            <p class="mt-1 font-mono font-bold text-blue-700 text-sm sm:text-base tabular-nums">Net Bayar</p>
                            <p class="text-blue-700/80 mt-0.5">Transfer Vendor</p>
                        </div>
                    </div>
                </div>

                {{-- Bento 2 (5 cols, Dark Contrast Surface): Cetak Slip A4 --}}
                <div class="lg:col-span-5 bg-slate-950 text-white rounded-2xl p-7 sm:p-8 flex flex-col justify-between" data-reveal data-delay="1">
                    <div>
                        <span class="font-mono text-xs text-slate-400">02 &bull; BUKTI PEMOTONGAN</span>
                        <h3 class="mt-4 text-xl sm:text-2xl font-bold tracking-tight">
                            Slip pemotongan A4 rapi dan siap arsip
                        </h3>
                        <p class="mt-2.5 text-sm text-slate-400 leading-relaxed">
                            Setiap transaksi yang tersimpan dapat langsung dicetak menjadi lembar slip pemotongan PPh satu halaman penuh tanpa terpotong margin.
                        </p>
                    </div>

                    <div class="mt-8 rounded-xl bg-white/5 border border-white/10 p-4 space-y-2.5 font-mono text-xs">
                        <div class="flex items-center justify-between text-slate-400">
                            <span>FORMAT CETAK</span>
                            <span class="text-emerald-400">A4 PORTRAIT</span>
                        </div>
                        <div class="h-px bg-white/10"></div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-300">Identitas Pemotong &amp; NPWP</span>
                            <span class="text-slate-400">Tercantum</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-300">Kode Objek &amp; Dasar Hukum</span>
                            <span class="text-slate-400">Tercantum</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-300">Rincian DPP &amp; Net Transfer</span>
                            <span class="text-slate-400">Tercantum</span>
                        </div>
                    </div>
                </div>

                {{-- Bento 3 (5 cols, Interactive Mini Tab): Rekapitulasi 3 Dimensi --}}
                <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/90 p-7 sm:p-8 flex flex-col justify-between hover:border-slate-300 transition"
                    data-reveal
                    x-data="{ rekapTab: 'objek' }">
                    <div>
                        <span class="font-mono text-xs text-slate-400">03 &bull; REKAPITULASI</span>
                        <h3 class="mt-4 text-xl font-bold text-slate-900 tracking-tight">
                            Tiga sudut pandang rekap masa pajak
                        </h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Tinjau akumulasi pemotongan berdasarkan kebutuhan pemeriksaan tanpa mengekspor ulang ke file terpisah.
                        </p>

                        {{-- Interactive Tab Switcher --}}
                        <div class="mt-5 inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                            <button type="button" @click="rekapTab = 'objek'"
                                class="px-3 py-1.5 rounded-lg transition"
                                :class="rekapTab === 'objek' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                                Objek Pajak
                            </button>
                            <button type="button" @click="rekapTab = 'klaster'"
                                class="px-3 py-1.5 rounded-lg transition"
                                :class="rekapTab === 'klaster' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                                Klaster PPh
                            </button>
                            <button type="button" @click="rekapTab = 'vendor'"
                                class="px-3 py-1.5 rounded-lg transition"
                                :class="rekapTab === 'vendor' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                                Vendor
                            </button>
                        </div>
                    </div>

                    <div class="mt-5 rounded-xl border border-slate-200/80 bg-slate-50 p-4 text-xs space-y-2">
                        <template x-if="rekapTab === 'objek'">
                            <div class="space-y-2">
                                <div class="flex justify-between font-mono"><span class="text-slate-600">24-104-01 &bull; Jasa Manajemen</span><span class="font-semibold text-slate-900">Rp 2.400.000</span></div>
                                <div class="flex justify-between font-mono"><span class="text-slate-600">24-104-04 &bull; Jasa IT &amp; Server</span><span class="font-semibold text-slate-900">Rp 1.800.000</span></div>
                            </div>
                        </template>
                        <template x-if="rekapTab === 'klaster'">
                            <div class="space-y-2">
                                <div class="flex justify-between font-mono"><span class="text-slate-600">PPh Pasal 23 (12 transaksi)</span><span class="font-semibold text-slate-900">Rp 4.200.000</span></div>
                                <div class="flex justify-between font-mono"><span class="text-slate-600">PPh Pasal 4(2) Final (4 transaksi)</span><span class="font-semibold text-slate-900">Rp 6.000.000</span></div>
                            </div>
                        </template>
                        <template x-if="rekapTab === 'vendor'">
                            <div class="space-y-2">
                                <div class="flex justify-between font-mono"><span class="text-slate-600">PT Mitra Solusi Digital</span><span class="font-semibold text-slate-900">Rp 900.000</span></div>
                                <div class="flex justify-between font-mono"><span class="text-slate-600">CV Karya Logistik Mandiri</span><span class="font-semibold text-slate-900">Rp 1.500.000</span></div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Bento 4 (7 cols): Master Data & Ekspor --}}
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 p-7 sm:p-8 flex flex-col justify-between hover:border-slate-300 transition" data-reveal data-delay="1">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                        <div>
                            <span class="font-mono text-xs text-slate-400">04 &bull; MASTER DATA &amp; EKSPOR LAPORAN</span>
                            <h3 class="mt-4 text-xl font-bold text-slate-900 tracking-tight">
                                Profil pemotong, database vendor, dan tarif KOP yang bisa disesuaikan
                            </h3>
                            <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-xl">
                                Kelola identitas perusahaan pemotong pajak, simpan NPWP lawan transaksi agar tidak diinput berulang, dan sesuaikan tarif Kode Objek Pajak kapan pun aturan berubah—lalu ekspor rekapitulasi akhir masa.
                            </p>
                        </div>
                    </div>

                    <div class="mt-7 overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 font-mono text-[11px] uppercase text-slate-400">
                                    <th class="py-2 pr-4 font-medium">Kode KOP</th>
                                    <th class="py-2 pr-4 font-medium">Objek Pemotongan</th>
                                    <th class="py-2 pr-4 font-medium">Dasar Regulasi</th>
                                    <th class="py-2 text-right font-medium">Tarif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                <tr>
                                    <td class="py-2.5 pr-4 font-mono font-semibold text-slate-900">24-104-01</td>
                                    <td class="py-2.5 pr-4">Jasa Manajemen, Konsultasi &amp; Teknik</td>
                                    <td class="py-2.5 pr-4 text-slate-500">PMK-141/PMK.03/2015</td>
                                    <td class="py-2.5 text-right font-mono font-semibold text-blue-600">2.00%</td>
                                </tr>
                                <tr>
                                    <td class="py-2.5 pr-4 font-mono font-semibold text-slate-900">24-104-04</td>
                                    <td class="py-2.5 pr-4">Jasa IT, Software &amp; Maintenance Web</td>
                                    <td class="py-2.5 pr-4 text-slate-500">PMK-141/PMK.03/2015</td>
                                    <td class="py-2.5 text-right font-mono font-semibold text-blue-600">2.00%</td>
                                </tr>
                                <tr>
                                    <td class="py-2.5 pr-4 font-mono font-semibold text-slate-900">28-403-02</td>
                                    <td class="py-2.5 pr-4">Persewaan Tanah dan/atau Bangunan</td>
                                    <td class="py-2.5 pr-4 text-slate-500">UU PPh Pasal 4(2)</td>
                                    <td class="py-2.5 text-right font-mono font-semibold text-blue-600">10.00%</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- ================= KLASTER PPH: MASTER-DETAIL INTERAKTIF ================= --}}
    <section id="regulasi" class="py-24 bg-white border-y border-slate-200/90"
        x-data="{
            activeCluster: 0,
            clusters: [
                {
                    kode: 'PPh 23',
                    judul: 'PPh Pasal 23',
                    regulasi: 'UU PPh Pasal 23 / PMK-141/PMK.03/2015',
                    ringkasan: 'Pemotongan atas penghasilan berupa jasa teknik, jasa manajemen, jasa konsultasi, jasa IT, perawatan, keamanan, serta sewa harta selain tanah dan bangunan.',
                    contoh: [
                        { kop: '24-104-01', nama: 'Jasa Manajemen, Konsultasi & Teknik', tarif: '2,00%' },
                        { kop: '24-104-03', nama: 'Jasa Kebersihan (Cleaning) & Keamanan', tarif: '2,00%' },
                        { kop: '24-104-04', nama: 'Jasa IT, Software Dev & Maintenance Web', tarif: '2,00%' }
                    ]
                },
                {
                    kode: 'PPh 4(2)',
                    judul: 'PPh Pasal 4 ayat (2) Final',
                    regulasi: 'UU PPh Pasal 4 ayat (2) Final',
                    ringkasan: 'Pemotongan pajak bersifat final untuk transaksi persewaan tanah dan/atau bangunan, jasa pelaksanaan dan perencanaan konstruksi, serta objek final lainnya.',
                    contoh: [
                        { kop: '28-403-02', nama: 'Persewaan Tanah dan/atau Bangunan', tarif: '10,00%' },
                        { kop: '28-409-01', nama: 'Jasa Konstruksi (Pelaksana Kualifikasi Kecil)', tarif: '1,75%' },
                        { kop: '28-409-02', nama: 'Jasa Konstruksi (Pelaksana Menengah/Besar)', tarif: '2,65%' }
                    ]
                },
                {
                    kode: 'PPh 22',
                    judul: 'PPh Pasal 22',
                    regulasi: 'UU PPh Pasal 22 / PMK-34/PMK.010/2017',
                    ringkasan: 'Pemungutan pajak yang berkaitan dengan transaksi pembelian barang oleh badan/pemungut tertentu serta penyerahan barang pada sektor industri yang ditetapkan.',
                    contoh: [
                        { kop: '22-100-01', nama: 'Pembelian Barang oleh Pemungut Tertentu', tarif: '1,50%' },
                        { kop: '22-100-02', nama: 'Penjualan Hasil Produksi Sektor Tertentu', tarif: '0,25% - 0,45%' }
                    ]
                },
                {
                    kode: 'PPh 15',
                    judul: 'PPh Pasal 15',
                    regulasi: 'UU PPh Pasal 15 Norma Penghitungan Khusus',
                    ringkasan: 'Pemotongan menggunakan norma penghitungan khusus untuk perusahaan pelayaran dalam negeri, penerbangan, serta jasa maklon tertentu.',
                    contoh: [
                        { kop: '28-410-01', nama: 'Imbalan Jasa Pelayaran Dalam Negeri', tarif: '1,20%' },
                        { kop: '28-411-01', nama: 'Imbalan Jasa Penerbangan Dalam Negeri', tarif: '1,80%' }
                    ]
                },
                {
                    kode: 'PPh 26',
                    judul: 'PPh Pasal 26',
                    regulasi: 'UU PPh Pasal 26 / P3B (Tax Treaty)',
                    ringkasan: 'Pemotongan pajak atas penghasilan yang dibayarkan kepada Wajib Pajak Luar Negeri selain BUT, dengan dukungan penyesuaian tarif sesuai P3B (COD/DGT).',
                    contoh: [
                        { kop: '27-100-01', nama: 'Jasa / Imbalan Wajib Pajak Luar Negeri (Umum)', tarif: '20,00%' },
                        { kop: '27-100-02', nama: 'Penyesuaian Tarif P3B / Tax Treaty', tarif: 'Sesuai P3B' }
                    ]
                }
            ]
        }">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">

                {{-- Left Column: Section Intro + Cluster Selector --}}
                <div class="lg:col-span-5" data-reveal>
                    <p class="font-mono text-xs uppercase tracking-[0.14em] text-blue-600 font-semibold">Cakupan Regulasi</p>
                    <h2 class="mt-2.5 text-2xl sm:text-3xl font-bold text-slate-950 tracking-[-0.025em]">
                        Lima klaster PPh Unifikasi dalam satu struktur KOP
                    </h2>
                    <p class="mt-3 text-sm text-slate-600 leading-relaxed">
                        Pilih klaster di bawah ini untuk melihat dasar regulasi dan contoh Kode Objek Pajak yang sudah tersedia di dalam sistem.
                    </p>

                    <div class="mt-7 space-y-2">
                        <template x-for="(c, idx) in clusters" :key="c.kode">
                            <button type="button" @click="activeCluster = idx"
                                class="w-full text-left px-4 py-3.5 rounded-xl border transition flex items-center justify-between gap-4"
                                :class="activeCluster === idx
                                    ? 'bg-slate-950 text-white border-slate-950 shadow-sm'
                                    : 'bg-slate-50/70 text-slate-700 border-slate-200/80 hover:bg-slate-100/80 hover:border-slate-300'">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="font-mono text-xs px-2 py-0.5 rounded-md shrink-0"
                                        :class="activeCluster === idx ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                                        x-text="c.kode"></span>
                                    <span class="font-semibold text-sm truncate" x-text="c.judul"></span>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 transition-transform"
                                    :class="activeCluster === idx ? 'text-blue-400 translate-x-0.5' : 'text-slate-400'"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Right Column: Active Cluster Detail Ledger --}}
                <div class="lg:col-span-7" data-reveal data-delay="1">
                    <div class="rounded-2xl border border-slate-200 bg-[#F8FAFC] p-6 sm:p-8">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 border-b border-slate-200">
                            <div>
                                <span class="font-mono text-xs text-blue-600 font-semibold" x-text="clusters[activeCluster].kode"></span>
                                <h3 class="text-xl sm:text-2xl font-bold text-slate-950 mt-0.5" x-text="clusters[activeCluster].judul"></h3>
                            </div>
                            <span class="font-mono text-xs text-slate-600 bg-white border border-slate-200 rounded-lg px-3 py-1.5"
                                x-text="clusters[activeCluster].regulasi"></span>
                        </div>

                        <p class="mt-5 text-sm sm:text-[15px] text-slate-600 leading-relaxed" x-text="clusters[activeCluster].ringkasan"></p>

                        <div class="mt-6">
                            <p class="font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-3">Contoh Kode Objek Pajak Terdaftar</p>
                            <div class="rounded-xl bg-white border border-slate-200 divide-y divide-slate-100">
                                <template x-for="row in clusters[activeCluster].contoh" :key="row.kop">
                                    <div class="px-4 py-3.5 flex items-center justify-between gap-4 text-sm">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="font-mono text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-1 rounded-md shrink-0" x-text="row.kop"></span>
                                            <span class="text-slate-800 font-medium truncate" x-text="row.nama"></span>
                                        </div>
                                        <span class="font-mono font-bold text-blue-600 shrink-0 tabular-nums" x-text="row.tarif"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="mt-6 pt-5 border-t border-slate-200 flex items-center justify-between flex-wrap gap-3 text-xs text-slate-500">
                            <span>Tarif pada Master KOP dapat disesuaikan melalui menu Pengaturan jika terdapat pembaruan regulasi.</span>
                            <a href="{{ auth()->check() ? url('/pengaturan/master-kop') : route('login') }}" class="font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1">
                                Lihat Master KOP &rarr;
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- ================= SIMULASI TARIF INTERAKTIF ================= --}}
    <section id="simulasi" class="py-24 bg-[#F8FAFC]"
        x-data="{
            dpp: 25000000,
            selectedIdx: 0,
            presets: [10000000, 25000000, 75000000, 150000000],
            objekList: [
                { kode: '24-104-01', klaster: 'PPh 23', nama: 'Jasa Manajemen, Konsultasi & Teknik', tarif: 2.0 },
                { kode: '24-104-04', klaster: 'PPh 23', nama: 'Jasa IT, Software & Maintenance Web', tarif: 2.0 },
                { kode: '28-403-02', klaster: 'PPh 4(2)', nama: 'Persewaan Tanah dan/atau Bangunan', tarif: 10.0 },
                { kode: '28-409-01', klaster: 'PPh 4(2)', nama: 'Jasa Pelaksana Konstruksi (Kecil)', tarif: 1.75 },
                { kode: '22-100-01', klaster: 'PPh 22', nama: 'Pembelian Barang oleh Pemungut', tarif: 1.5 },
                { kode: '27-100-01', klaster: 'PPh 26', nama: 'Imbalan Jasa Wajib Pajak Luar Negeri', tarif: 20.0 }
            ],
            get selected() { return this.objekList[this.selectedIdx] || this.objekList[0]; },
            get pph() { return Math.round((Number(this.dpp) || 0) * (this.selected.tarif / 100)); },
            get net() { return Math.max(0, (Number(this.dpp) || 0) - this.pph); },
            rp(v) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(v || 0)); }
        }">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="rounded-3xl bg-white border border-slate-200/90 shadow-[0_20px_50px_-20px_rgba(15,23,42,0.08)] overflow-hidden" data-reveal>
                <div class="grid grid-cols-1 lg:grid-cols-12">

                    {{-- Left: Calculator Controls --}}
                    <div class="lg:col-span-7 p-7 sm:p-10 lg:p-12 border-b lg:border-b-0 lg:border-r border-slate-200/90">
                        <p class="font-mono text-xs uppercase tracking-[0.14em] text-blue-600 font-semibold">Simulasi Perhitungan</p>
                        <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-slate-950 tracking-[-0.025em]">
                            Uji kalkulasi potong pungut sebelum masuk ke sistem
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Pilih objek pajak dan masukkan nilai invoice untuk melihat rincian potongan PPh serta nilai transfer ke rekening vendor.
                        </p>

                        <div class="mt-8 space-y-6">
                            <div>
                                <label for="calc-kop" class="block font-mono text-[11px] uppercase tracking-wider text-slate-500 mb-2">
                                    Kode &amp; Nama Objek Pajak
                                </label>
                                <select id="calc-kop" x-model.number="selectedIdx"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">
                                    <template x-for="(item, idx) in objekList" :key="item.kode">
                                        <option :value="idx" x-text="`${item.kode} (${item.klaster}) — ${item.nama} [${item.tarif}%]`"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label for="calc-dpp" class="font-mono text-[11px] uppercase tracking-wider text-slate-500">
                                        Nilai Dasar Pengenaan Pajak (DPP)
                                    </label>
                                    <span class="font-mono text-xs text-slate-400" x-text="rp(dpp)"></span>
                                </div>
                                <input id="calc-dpp" type="number" min="0" step="500000" x-model.number="dpp"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-base font-mono font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">

                                {{-- Quick Amount Presets --}}
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <template x-for="preset in presets" :key="preset">
                                        <button type="button" @click="dpp = preset"
                                            class="font-mono text-xs px-3 py-1.5 rounded-lg border transition"
                                            :class="Number(dpp) === preset
                                                ? 'bg-slate-900 text-white border-slate-900'
                                                : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300'"
                                            x-text="'Rp ' + (preset / 1000000) + ' Jt'">
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Right: Official Voucher Summary --}}
                    <div class="lg:col-span-5 bg-slate-950 text-white p-7 sm:p-10 lg:p-12 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-xs font-mono text-slate-400 pb-4 border-b border-white/10">
                                <span>RINGKASAN VOUCHER</span>
                                <span class="text-blue-400" x-text="selected.klaster"></span>
                            </div>

                            <div class="mt-6 space-y-4 text-sm">
                                <div class="flex items-start justify-between gap-4">
                                    <span class="text-slate-400">Kode Objek Pajak</span>
                                    <span class="font-mono font-semibold text-right" x-text="selected.kode"></span>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <span class="text-slate-400">Tarif Berlaku</span>
                                    <span class="font-mono font-semibold text-right" x-text="selected.tarif + '%'"></span>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <span class="text-slate-400">Nilai Tagihan (DPP)</span>
                                    <span class="font-mono font-semibold tabular-nums text-right" x-text="rp(dpp)"></span>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <span class="text-slate-400">Potongan PPh</span>
                                    <span class="font-mono font-semibold tabular-nums text-rose-400 text-right" x-text="'- ' + rp(pph)"></span>
                                </div>
                            </div>

                            <div class="mt-7 pt-6 border-t border-white/15">
                                <p class="font-mono text-[11px] uppercase tracking-wider text-slate-400">Transfer Bersih ke Vendor</p>
                                <p class="mt-1.5 font-mono text-2xl sm:text-3xl font-bold tabular-nums text-white" x-text="rp(net)"></p>
                            </div>
                        </div>

                        <div class="mt-8 pt-6 border-t border-white/10 flex items-center justify-between gap-4">
                            <span class="text-xs text-slate-400">Simpan perhitungan resmi ke database?</span>
                            <a href="{{ auth()->check() ? url('/hitung-tagihan') : route('login') }}"
                                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold px-4 py-2.5 transition shrink-0">
                                Buka Kalkulator Penuh &rarr;
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    {{-- ================= ALUR KERJA: STICKY NARRATIVE FLOW ================= --}}
    <section id="alur" class="py-24 bg-white border-t border-slate-200/90">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">

                {{-- Sticky Left Narrative --}}
                <div class="lg:col-span-5 lg:sticky lg:top-28" data-reveal>
                    <p class="font-mono text-xs uppercase tracking-[0.14em] text-blue-600 font-semibold">Alur Operasional</p>
                    <h2 class="mt-2.5 text-2xl sm:text-3xl font-bold text-slate-950 tracking-[-0.025em] leading-tight">
                        Dari tagihan vendor masuk hingga arsip laporan bulanan.
                    </h2>
                    <p class="mt-3.5 text-[15px] text-slate-600 leading-relaxed">
                        Proses dibuat linear agar staf pajak maupun bagian keuangan bisa langsung bekerja tanpa pelatihan panjang.
                    </p>
                </div>

                {{-- Flowing Right Stages --}}
                <div class="lg:col-span-7 divide-y divide-slate-200 border-y border-slate-200">
                    <div class="py-8 flex gap-6 items-start" data-reveal>
                        <span class="font-mono text-sm font-bold text-blue-600 pt-1 shrink-0">01</span>
                        <div>
                            <h3 class="text-lg font-bold text-slate-950">Tetapkan profil pemotong dan daftar lawan transaksi</h3>
                            <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                                Masukkan identitas perusahaan pemotong pajak dan lengkapi data vendor beserta NPWP sekali di awal. Data ini akan dipakai otomatis di seluruh invoice dan slip cetak.
                            </p>
                        </div>
                    </div>

                    <div class="py-8 flex gap-6 items-start" data-reveal data-delay="1">
                        <span class="font-mono text-sm font-bold text-blue-600 pt-1 shrink-0">02</span>
                        <div>
                            <h3 class="text-lg font-bold text-slate-950">Catat tagihan dan kunci tarif Kode Objek Pajak</h3>
                            <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                                Saat invoice diterima, pilih vendor, tentukan KOP yang sesuai, lalu masukkan nilai DPP. Sistem menghitung potongan PPh Unifikasi serta nominal yang wajib ditransfer ke vendor.
                            </p>
                        </div>
                    </div>

                    <div class="py-8 flex gap-6 items-start" data-reveal data-delay="2">
                        <span class="font-mono text-sm font-bold text-blue-600 pt-1 shrink-0">03</span>
                        <div>
                            <h3 class="text-lg font-bold text-slate-950">Cetak slip bukti potong dan rekonsiliasi akhir masa</h3>
                            <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                                Periksa rekapitulasi per objek pajak, klaster PPh, maupun per vendor, cetak slip pemotongan untuk vendor, lalu ekspor laporan masa pajak sebagai arsip kepatuhan.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- ================= QUIET CLOSING BAND ================= --}}
    <section class="py-20 bg-slate-950 text-white">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col md:flex-row md:items-center justify-between gap-8" data-reveal>
            <div class="max-w-xl">
                <p class="font-mono text-xs uppercase tracking-[0.14em] text-blue-400">TaxCalc Unifikasi</p>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-[-0.02em]">
                    Rapikan perhitungan PPh Unifikasi mulai masa pajak bulan ini.
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold px-6 py-3.5 transition">
                    Masuk ke Halaman Login
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
                @auth
                    <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 hover:bg-white/10 text-white text-sm font-semibold px-5 py-3.5 transition">
                        Buka Dashboard
                    </a>
                @endauth
            </div>
        </div>
    </section>

    {{-- ================= FOOTER ================= --}}
    <footer class="bg-slate-950 border-t border-white/10 text-slate-400">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 py-7 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-semibold text-white">TaxCalc <span class="text-blue-500">Unifikasi</span></span>
                <span class="text-slate-600">&bull;</span>
                <span>Pemotongan &amp; Rekapitulasi e-Bupot PPh Unifikasi (PER-24/PJ/2021)</span>
            </div>
            <div class="flex items-center gap-5">
                <a href="#kapabilitas" @click.prevent="scrollToSection('kapabilitas')" class="hover:text-white transition">Kapabilitas</a>
                <a href="#regulasi" @click.prevent="scrollToSection('regulasi')" class="hover:text-white transition">Klaster PPh</a>
                <a href="#simulasi" @click.prevent="scrollToSection('simulasi')" class="hover:text-white transition">Simulasi</a>
                <a href="{{ route('login') }}" class="text-blue-400 hover:text-blue-300 font-medium transition">
                    Login
                </a>
            </div>
        </div>
    </footer>

    <script>
        window.landingPage = function landingPage() {
            return {
                mobileMenu: false,
                scrolled: false,
                scrollProgress: 0,
                activeSection: 'top',

                init() {
                    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    const revealTargets = document.querySelectorAll('[data-reveal]');

                    if (prefersReduced || !('IntersectionObserver' in window)) {
                        revealTargets.forEach((el) => el.classList.add('is-visible'));
                    } else {
                        const revealObserver = new IntersectionObserver((entries) => {
                            entries.forEach((entry) => {
                                if (entry.isIntersecting) {
                                    entry.target.classList.add('is-visible');
                                    revealObserver.unobserve(entry.target);
                                }
                            });
                        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

                        revealTargets.forEach((el) => revealObserver.observe(el));
                    }

                    const sections = ['top', 'kapabilitas', 'regulasi', 'simulasi', 'alur']
                        .map((id) => document.getElementById(id))
                        .filter(Boolean);

                    const onScroll = () => {
                        const y = window.scrollY || window.pageYOffset;
                        this.scrolled = y > 16;

                        const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
                        this.scrollProgress = Math.min(100, Math.max(0, (y / maxScroll) * 100));

                        const marker = y + 140;
                        let current = 'top';
                        for (const sec of sections) {
                            if (sec.offsetTop <= marker) {
                                current = sec.id;
                            }
                        }
                        this.activeSection = current;
                    };

                    window.addEventListener('scroll', onScroll, { passive: true });
                    onScroll();
                },

                scrollToSection(id) {
                    const target = document.getElementById(id);
                    if (!target) return;

                    const headerOffset = id === 'top' ? 0 : 72;
                    const startY = window.scrollY || window.pageYOffset;
                    const targetY = Math.max(0, target.getBoundingClientRect().top + startY - headerOffset);

                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        window.scrollTo(0, targetY);
                        return;
                    }

                    const distance = targetY - startY;
                    const duration = Math.min(820, Math.max(420, Math.abs(distance) * 0.45));
                    const startTime = performance.now();

                    const easeOutQuint = (t) => 1 - Math.pow(1 - t, 5);

                    const step = (now) => {
                        const elapsed = now - startTime;
                        const progress = Math.min(1, elapsed / duration);
                        window.scrollTo({ top: startY + distance * easeOutQuint(progress), behavior: 'instant' });
                        if (progress < 1) {
                            requestAnimationFrame(step);
                        }
                    };

                    requestAnimationFrame(step);
                }
            };
        };
    </script>
</body>
</html>
