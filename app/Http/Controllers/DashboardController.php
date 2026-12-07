<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $namaBulan = [
            1 => 'Januari (Masa 1)', 2 => 'Februari (Masa 2)', 3 => 'Maret (Masa 3)',
            4 => 'April (Masa 4)', 5 => 'Mei (Masa 5)', 6 => 'Juni (Masa 6)',
            7 => 'Juli (Masa 7)', 8 => 'Agustus (Masa 8)', 9 => 'September (Masa 9)',
            10 => 'Oktober (Masa 10)', 11 => 'November (Masa 11)', 12 => 'Desember (Masa 12)',
        ];

        $masaParam = $request->query('masa');
        $masaAngka = null;
        if (is_numeric($masaParam)) {
            $masaAngka = (int) $masaParam;
        } elseif (is_string($masaParam) && preg_match('/Masa\s+(\d+)/i', $masaParam, $m)) {
            $masaAngka = (int) $m[1];
        } else {
            $masaAngka = (int) (Invoice::max('masa_pajak') ?? date('n'));
        }

        $tahun = (int) ($request->query('tahun') ?: (Invoice::max('tahun_pajak') ?? date('Y')));

        // Seluruh invoice pada tahun terpilih (untuk hitung YTD & filter dinamis per masa di frontend)
        $yearInvoices = Invoice::with(['vendor', 'invoiceTaxes.taxObject.taxCluster'])
            ->where('tahun_pajak', $tahun)
            ->orderByDesc('tanggal_invoice')
            ->orderByDesc('id_invoice')
            ->get()
            ->map(function ($inv) use ($namaBulan) {
                $dpp = (float) ($inv->nilai_dpp ?? 0);

                [$tarifPpn, $ppnRate] = match ($inv->perlakuan_ppn) {
                    'ppn_11' => [11, 0.11],
                    'ppn_12' => [12, 0.12],
                    default  => [0, 0],
                };
                $ppn = round($dpp * $ppnRate, 2);

                $tax     = $inv->invoiceTaxes?->first() ?? null;
                $taxObj  = $tax?->taxObject ?? $inv->taxObject ?? null;
                $cluster = $taxObj?->taxCluster ?? null;

                $kopCode = $taxObj?->kode_objek
                    ?? $tax?->kode_objek
                    ?? $inv->kode_objek
                    ?? '-';

                $clusterIdMap     = [1 => '23', 2 => '4(2)', 3 => '22', 4 => '15', 5 => '26'];
                $prefixKlasterMap = ['24' => '23', '28' => '4(2)', '22' => '22', '25' => '15', '27' => '26'];
                $kopPrefix        = explode('-', (string) $kopCode)[0] ?? '';

                $rawCluster = (string) (
                    $cluster?->nama_cluster
                    ?? $cluster?->kode_klaster
                    ?? $cluster?->nama
                    ?? $inv->jenis_pph
                    ?? $tax?->jenis_pph
                    ?? ($clusterIdMap[$taxObj?->tax_cluster_id ?? $inv->tax_cluster_id ?? null] ?? null)
                    ?? ($prefixKlasterMap[$kopPrefix] ?? null)
                    ?? ''
                );

                $klasterKey = 'Lainnya';
                $jenisPphLabel = '-';
                if ($rawCluster !== '') {
                    if (preg_match('/4\s*(?:ayat)?\s*\(?\s*2\s*\)?/i', $rawCluster)) {
                        $klasterKey = '4(2)';
                        $jenisPphLabel = 'PPh Pasal 4 ayat (2)';
                    } elseif (preg_match('/\b(23|22|15|26)\b/', $rawCluster, $match)) {
                        $code = $match[1];
                        $klasterKey = $code;
                        $jenisPphLabel = "PPh Pasal {$code}";
                    } else {
                        $jenisPphLabel = trim($rawCluster);
                    }
                }

                $tarif = (float) (
                    $tax?->tarif
                    ?? $tax?->tarif_pph
                    ?? $tax?->tarif_persen
                    ?? $tax?->persentase
                    ?? $inv->tarif
                    ?? $inv->tarif_pph
                    ?? $taxObj?->tarif
                    ?? $taxObj?->tarif_pph
                    ?? 0
                );

                $potongan = (float) (
                    $tax?->nilai_pph
                    ?? $tax?->nilai_potongan
                    ?? $tax?->jumlah_potongan
                    ?? $tax?->pph_terutang
                    ?? $inv->nilai_pph
                    ?? $inv->potongan_pph
                    ?? round($dpp * ($tarif / 100), 2)
                );
                $metode   = $tax?->metode_beban ?? $inv->metode_beban ?? 'normal';

                $bersih = ($metode === 'gross_up')
                    ? ($dpp + $ppn)
                    : ($dpp + $ppn - $potongan);

                $vendor = $inv->vendor;
                $kategoriLawan = strtolower((string) ($vendor?->kategori_wp ?? $vendor?->jenis_wp ?? $vendor?->tipe_vendor ?? ''));
                $npwpVal = (string) ($vendor?->npwp ?? '');
                $tinVal  = (string) ($vendor?->tax_id_luar_negeri ?? '');

                if (str_contains($kategoriLawan, 'wpln') || str_contains($kategoriLawan, 'luar') || ($tinVal !== '' && $npwpVal === '')) {
                    $kategoriWp = 'WPLN';
                } elseif (str_contains($kategoriLawan, 'pribadi') || str_contains($kategoriLawan, 'op')) {
                    $kategoriWp = 'Orang Pribadi';
                } else {
                    $kategoriWp = 'Badan';
                }

                $masaAngkaRow = (int) $inv->masa_pajak;

                $tarifFormatted = rtrim(rtrim(number_format($tarif, 2, '.', ''), '0'), '.');
                $tarifDisplay   = ($tarifFormatted !== '' ? $tarifFormatted : '0') . '%';

                return [
                    'id'              => $inv->id_invoice,
                    'noInvoice'       => $inv->nomor_invoice ?? '-',
                    'tanggalDisplay'  => $inv->tanggal_invoice?->format('d M Y') ?? '-',
                    'tanggalISO'      => $inv->tanggal_invoice?->format('Y-m-d') ?? '-',
                    'masaPajak'       => $masaAngkaRow,
                    'masaBulan'       => $namaBulan[$masaAngkaRow] ?? '',
                    'tahun'           => (int) $inv->tahun_pajak,
                    'klien'           => $vendor?->nama_vendor ?? '-',
                    'npwpOrTin'       => $npwpVal !== '' ? $npwpVal : ($tinVal !== '' ? $tinVal : '-'),
                    'kategoriWp'      => $kategoriWp,
                    'vendorId'        => $inv->vendor_id,
                    'jenisPphDisplay' => $jenisPphLabel,
                    'klasterKey'      => $klasterKey,
                    'kopCode'         => $kopCode,
                    'dppRaw'          => $dpp,
                    'tarifPpn'        => $tarifPpn,
                    'ppnRaw'          => $ppn,
                    'tarifPph'        => $tarif,
                    'tarifDisplay'    => $tarifDisplay,
                    'potonganRaw'     => $potongan,
                    'bersihRaw'       => $bersih,
                    'status'          => $inv->status_pembayaran ?? '-',
                ];
            })
            ->values()
            ->toArray();

        $masaAngka = (int) ($request->input('masa') ?: now()->month);
$tahun     = (int) ($request->input('tahun') ?: now()->year);

$namaBulan = [
    1  => 'Januari (Masa 1)',
    2  => 'Februari (Masa 2)',
    3  => 'Maret (Masa 3)',
    4  => 'April (Masa 4)',
    5  => 'Mei (Masa 5)',
    6  => 'Juni (Masa 6)',
    7  => 'Juli (Masa 7)',
    8  => 'Agustus (Masa 8)',
    9  => 'September (Masa 9)',
    10 => 'Oktober (Masa 10)',
    11 => 'November (Masa 11)',
    12 => 'Desember (Masa 12)',
];

$masaDefaultLabel = $namaBulan[$masaAngka] ?? $namaBulan[(int) now()->month] ?? 'Januari (Masa 1)';

return view('dashboard.index', [
    'invoices'     => $yearInvoices,
    'masaDefault'  => $masaDefaultLabel,
    'tahunDefault' => $tahun,
]);
    }
}