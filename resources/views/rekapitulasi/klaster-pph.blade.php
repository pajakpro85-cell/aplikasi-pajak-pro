<x-app-layout>

    <div class="h-screen w-full flex overflow-hidden bg-slate-50">

        <x-sidebar active="rekapitulasi" />

        <div class="flex-1 h-screen flex flex-col min-w-0">

            {{-- ---- TOP BAR (statis) ---- --}}
            <header class="shrink-0 bg-white border-b border-slate-200 px-8 py-4">
                <div class="flex items-center gap-2 text-sm">
                    <span class="inline-flex items-center rounded-full bg-blue-50 text-blue-700 font-medium px-3 py-1 text-xs">
                        PPh Unifikasi (PER-24/PJ/2021)
                    </span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500">Pph 23</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500">Pph 4(2)</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500">Pph 22</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500">Pph 15</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500">Pph 26</span>
                </div>
            </header>

            {{-- ---- MAIN CONTENT (scroll vertikal saja) ---- --}}
            <main class="flex-1 overflow-y-auto overflow-x-hidden px-8 py-6"
                  x-data="rekapKlasterPphPage(@js($invoices))">

                {{-- Page heading --}}
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-slate-900">Rekapitulasi Tagihan &amp; Pajak Invoice</h1>
                    <p class="text-sm text-slate-500 mt-1">Ringkasan konsolidasi nilai tagihan (DPP), potongan PPh Unifikasi &amp; pembayaran bersih &bull; Tahun <span class="font-semibold text-slate-700" x-text="tahunSelected"></span></p>
                </div>

                {{-- ================= TAB NAVIGASI (reusable) ================= --}}
                <x-rekap-tabs active="klaster-pph" />

                {{-- ================= TABEL: REKAPITULASI PER KLASTER JENIS PPH ================= --}}
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden mb-10">
                    <div class="flex items-center justify-between px-6 py-5 border-b border-slate-100">
                        <h2 class="font-bold text-slate-900" x-text="`Rekapitulasi per Klaster Jenis PPh (${periodeLabel})`"></h2>
                        <span class="text-xs text-slate-400">Perhitungan Invoice Klien</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm min-w-[960px]">
                            <thead style="background-color:#F8FAFC;">
                                <tr class="text-left text-xs font-bold tracking-wide text-slate-500 border-b border-slate-100">
                                    <th class="px-6 py-3 whitespace-nowrap">JENIS PAJAK</th>
                                    <th class="px-6 py-3 whitespace-nowrap">DASAR REGULASI</th>
                                    <th class="px-6 py-3 whitespace-nowrap text-center">JUMLAH TAGIHAN</th>
                                    <th class="px-6 py-3 whitespace-nowrap text-right">NILAI POKOK (DPP)</th>
                                    <th class="px-6 py-3 whitespace-nowrap text-right">POTONGAN PPH</th>
                                    <th class="px-6 py-3 whitespace-nowrap text-right">TRANSFER BERSIH</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="row in klasterRows" :key="row.code">
                                    <tr class="hover:bg-slate-50/60 transition">
                                        <td class="px-6 py-4 font-semibold text-slate-800 whitespace-nowrap" x-text="row.jenis"></td>
                                        <td class="px-6 py-4 text-slate-500 whitespace-nowrap" x-text="row.regulasi"></td>
                                        <td class="px-6 py-4 text-center font-mono text-slate-700" x-text="row.jumlah"></td>
                                        <td class="px-6 py-4 text-right font-mono text-slate-700 whitespace-nowrap" x-text="row.dpp"></td>
                                        <td class="px-6 py-4 text-right font-mono text-red-500 whitespace-nowrap" x-text="row.potongan"></td>
                                        <td class="px-6 py-4 text-right font-mono text-emerald-600 font-semibold whitespace-nowrap" x-text="row.bersih"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
        </div>
    </div>

</x-app-layout>