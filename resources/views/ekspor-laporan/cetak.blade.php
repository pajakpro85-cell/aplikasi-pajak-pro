<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekapitulasi Perhitungan Pajak Invoice - {{ $masaJudul ?? 'Laporan' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            margin: 10mm;
        }

        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 0;
        }

        .sheet {
            width: 100%;
            max-width: 277mm;
            margin: 16px auto;
            background: #ffffff;
            padding: 20px 24px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
        }

        table.report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }

        table.report-table thead th {
            background: #f8fafc;
            color: #1e293b;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.03em;
            padding: 7px 6px;
            border-top: 1.5px solid #334155;
            border-bottom: 1.5px solid #334155;
            border-left: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            vertical-align: bottom;
        }

        table.report-table tbody td {
            padding: 6px 6px;
            border-bottom: 1px solid #e2e8f0;
            border-left: 1px solid #f1f5f9;
            border-right: 1px solid #f1f5f9;
            vertical-align: top;
            line-height: 1.3;
        }

        table.report-table tbody tr:nth-child(even) td {
            background: #fcfcfd;
        }

        table.report-table tfoot td {
            padding: 7px 6px;
            font-weight: 700;
            background: #f1f5f9;
            border-top: 1.5px solid #334155;
            border-bottom: 1.5px solid #334155;
            font-size: 10.5px;
        }

        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .center {
            text-align: center;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
            }
            .sheet {
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                box-shadow: none !important;
                border: none !important;
            }
        }
    </style>
</head>
<body onload="setTimeout(() => window.print(), 250)">

    {{-- Toolbar atas (tidak ikut tercetak) --}}
    <div class="no-print max-w-[277mm] mx-auto pt-4 px-2 flex items-center justify-between">
        <a href="{{ url('/ekspor-laporan') }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">
            &larr; Kembali ke Ekspor Laporan
        </a>
        <button type="button" onclick="window.print()"
            class="rounded-md bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3.5 py-2">
            Cetak / Simpan PDF (Landscape)
        </button>
    </div>

    @php
        $totalDpp = 0;
        $totalPpn = 0;
        $totalPotongan = 0;
        $totalBersih = 0;

        foreach ($invoices as $item) {
            $totalDpp += (float) ($item['dppRaw'] ?? 0);
            $totalPpn += (float) ($item['ppnRaw'] ?? 0);
            $totalPotongan += (float) ($item['potonganRaw'] ?? 0);
            $totalBersih += (float) ($item['bersihRaw'] ?? 0);
        }
    @endphp

    <div class="sheet">
        {{-- Header Dokumen --}}
        <div class="flex items-start justify-between gap-6 pb-3 border-b border-slate-300">
            <div>
                <p class="text-[9.5px] font-bold tracking-wider uppercase text-slate-500">
                    LEMBAR REKAPITULASI PEMBAYARAN &amp; POTONGAN PAJAK INVOICE
                </p>
                <h1 class="text-base font-extrabold text-slate-900 mt-0.5">
                    {{ $buyer['name'] ?? 'PT NUSANTARA SINERGI PRATAMA' }}
                </h1>
                <p class="text-[10px] text-slate-600 mt-0.5">
                    <span class="font-semibold">NPWP / NITKU:</span> {{ $buyer['npwp'] ?? '-' }}
                    &bull; <span>{{ $buyer['alamat'] ?? '' }}</span>
                </p>
            </div>
            <div class="text-right shrink-0">
                <p class="text-[10px] text-slate-500">Masa / Tahun</p>
                <p class="text-xs font-bold text-slate-900">{{ $masaJudul ?? '-' }}</p>
                <p class="text-[10px] text-slate-500 mt-1">Tanggal Cetak: <span class="font-medium text-slate-700">{{ $tanggalCetak ?? date('d F Y') }}</span></p>
            </div>
        </div>

        {{-- Subjudul Daftar --}}
        <div class="mt-3 mb-2 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-800">
                Daftar Pembayaran Tagihan Klien &amp; Potongan PPh Unifikasi (PPh 23, 4(2), 22, 15, 26)
            </h2>
            <span class="text-[10px] text-slate-500">Total: {{ count($invoices) }} Invoice</span>
        </div>

        {{-- Tabel Data --}}
        <table class="report-table">
            <thead>
                <tr>
                    <th class="center" style="width: 32px;">No</th>
                    <th style="width: 115px;">No. Invoice</th>
                    <th style="width: 145px;">Klien / Vendor</th>
                    <th style="width: 115px;">NPWP / NIK / TIN</th>
                    <th style="width: 125px;">Jenis PPh / KOP</th>
                    <th class="num" style="width: 95px;">DPP Tagihan (IDR)</th>
                    <th class="num" style="width: 85px;">PPN (IDR)</th>
                    <th class="center" style="width: 50px;">Tarif</th>
                    <th class="num" style="width: 90px;">Potongan PPh (IDR)</th>
                    <th class="num" style="width: 100px;">Bersih Ditransfer (IDR)</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($invoices as $index => $row)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td class="font-mono text-[10px] font-semibold text-blue-700">{{ $row['noInvoice'] ?? '-' }}</td>
                <td>
                    <div class="font-semibold text-slate-900">{{ $row['klien'] ?? '-' }}</div>
                </td>
                <td class="font-mono text-[10px] text-slate-700">{{ $row['npwp'] ?? '-' }}</td>
                <td>
                    <div class="font-semibold text-blue-800">{{ $row['jenisPphDisplay'] ?? '-' }}</div>
                    <div class="text-[9.5px] text-slate-500 font-mono">{{ $row['kopCode'] ?? '-' }}</div>
                </td>
                <td class="num">{{ number_format((float) ($row['dppRaw'] ?? 0), 0, ',', '.') }}</td>
                <td class="num">{{ number_format((float) ($row['ppnRaw'] ?? 0), 0, ',', '.') }}</td>
                <td class="center font-medium">{{ $row['tarifDisplay'] ?? '0%' }}</td>
                <td class="num font-semibold text-red-700">{{ number_format((float) ($row['potonganRaw'] ?? 0), 0, ',', '.') }}</td>
                <td class="num font-bold text-blue-700">{{ number_format((float) ($row['bersihRaw'] ?? 0), 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="center py-6 text-slate-400">
                    Tidak ada data tagihan pada periode yang dipilih.
                </td>
            </tr>
        @endforelse
            </tbody>
            @if (count($invoices) > 0)
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-right">TOTAL ({{ count($invoices) }} Tagihan Invoice)</td>
                        <td class="num">{{ number_format($totalDpp, 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($totalPpn, 0, ',', '.') }}</td>
                        <td class="center">-</td>
                        <td class="num text-red-700">{{ number_format($totalPotongan, 0, ',', '.') }}</td>
                        <td class="num font-bold text-blue-700">{{ number_format($totalBersih, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        {{-- Footer & Tanda Tangan --}}
        <div class="mt-6 pt-3 flex items-end justify-between gap-8 text-[10.5px]">
            <div class="text-slate-600">
                <p>Status:<span class="font-semibold text-slate-800">Disetujui Finance &amp; Accounting</span></p>
                <p class="text-[9.5px] text-slate-400 mt-0.5">Dokumen perhitungan tagihan otomatis dari sistem TaxCalc Unifikasi</p>
            </div>
            <div class="text-right pr-2">
                <p class="text-[10px] text-slate-600">
                    {{ $buyer['jabatan'] ?? 'Finance & Tax Manager' }}:
                </p>
                <div class="h-11"></div>
                <p class="text-[11px] font-bold text-slate-900 underline underline-offset-4 decoration-slate-600">
                    {{ $buyer['penandatangan'] ?? 'Hendra Setiawan, S.E., Ak.' }}
                </p>
                <p class="text-[9.5px] text-slate-600 mt-1">
                    {{ $buyer['jabatan'] ?? 'Finance & Tax Manager' }}
                </p>
            </div>
        </div>
    </div>

</body>
</html>