<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\CoretaxXmlExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EksporLaporanController extends Controller
{
    private function getBuyerProfile(): array
    {
        $profil = DB::table('profil_perusahaan')->first();

        return [
            'name' => $profil->nama_perusahaan ?? $profil->nama_wp ?? 'PT Pemotong Pajak',
            'npwp' => $profil->npwp ?? '-',
        ];
    }

    private function getFormattedInvoices(?int $masa = null, ?int $tahun = null): array
    {
        $namaBulan = [
            1 => 'Januari (Masa 1)', 2 => 'Februari (Masa 2)', 3 => 'Maret (Masa 3)',
            4 => 'April (Masa 4)', 5 => 'Mei (Masa 5)', 6 => 'Juni (Masa 6)',
            7 => 'Juli (Masa 7)', 8 => 'Agustus (Masa 8)', 9 => 'September (Masa 9)',
            10 => 'Oktober (Masa 10)', 11 => 'November (Masa 11)', 12 => 'Desember (Masa 12)',
        ];

        $buyer = $this->getBuyerProfile();

        $query = Invoice::with(['vendor', 'invoiceTaxes.taxObject.taxCluster', 'taxObject.taxCluster'])
            ->orderBy('tanggal_invoice', 'asc');

        if ($masa) {
            $query->where('masa_pajak', $masa);
        }
        if ($tahun) {
            $query->where('tahun_pajak', $tahun);
        }

        return $query->get()->map(function ($inv) use ($namaBulan, $buyer) {
            $dpp = (float) ($inv->nilai_dpp ?? 0);

            // Tarif PPN & Nilai PPN berdasarkan enum perlakuan_ppn
            [$tarifPpn, $ppnRate] = match ($inv->perlakuan_ppn) {
                'ppn_11' => [11, 0.11],
                'ppn_12' => [12, 0.12],
                default  => [0, 0],
            };
            $ppn = round($dpp * $ppnRate, 2);
            $totalBruto = $dpp + $ppn;

            // Ambil detail pajak dari relasi invoiceTaxes / taxObject
            $tax     = $inv->invoiceTaxes->first();
            $taxObj  = $tax?->taxObject ?? $inv->taxObject ?? null;
            $cluster = $taxObj?->taxCluster ?? null;

            $kopCode = $taxObj?->kode_objek ?? '-';
            $namaObjek = $taxObj?->deskripsi ?? $taxObj?->nama_objek ?? $inv->keterangan_pekerjaan ?? '-';

            // Deteksi jenis PPh
            $clusterIdMap     = [1 => '23', 2 => '4(2)', 3 => '22', 4 => '15', 5 => '26'];
            $prefixKlasterMap = ['24' => '23', '28' => '4(2)', '22' => '22', '25' => '15', '27' => '26'];
            $kopPrefix        = explode('-', (string) $kopCode)[0] ?? '';

            $rawCluster = (string) (
                $cluster?->nama_cluster
                ?? $cluster?->kode_klaster
                ?? $cluster?->nama
                ?? ($clusterIdMap[$taxObj?->tax_cluster_id] ?? null)
                ?? ($prefixKlasterMap[$kopPrefix] ?? null)
                ?? ''
            );

            if ($rawCluster !== '') {
                preg_match('/(4\(2\)|23|22|15|26)/', $rawCluster, $m);
                $klasterCode = $m[1] ?? $rawCluster;
                $jenisPphDisplay = str_starts_with(strtolower($klasterCode), 'pph')
                    ? $klasterCode
                    : "PPh Pasal {$klasterCode}";
            } else {
                $jenisPphDisplay = '-';
            }

            $tarifPph = (float) ($tax?->tarif ?? $inv->tarif ?? $taxObj?->tarif ?? 0);
            $potongan = (float) ($tax?->nilai_pph ?? $inv->nilai_pph ?? round($dpp * ($tarifPph / 100), 2));
            $metode   = $tax?->metode_beban ?? $inv->metode_beban ?? 'normal';

            $metodeLabel = $metode === 'gross_up'
                ? 'Gross Up (Ditanggung Pemotong)'
                : 'Potong dari Tagihan (Normal)';

            // Bersih ditransfer: jika gross_up, PPh ditanggung pemotong
            $bersih = ($metode === 'gross_up')
                ? $totalBruto
                : ($totalBruto - $potongan);

            $fasilitas = $inv->fasilitas_perpajakan
                ?? $tax?->fasilitas_perpajakan
                ?? 'Tanpa Fasilitas (Tarif Normal)';

            $masaAngka = (int) $inv->masa_pajak;
            $tahunAngka = (int) $inv->tahun_pajak;
            $masaLabel = isset($namaBulan[$masaAngka])
                ? $namaBulan[$masaAngka] . ' ' . $tahunAngka
                : ($masaAngka . '/' . $tahunAngka);

            $kategoriWp = (string) ($inv->vendor?->kategori_wp ?? '');
            $isBpnr = str_contains(strtolower($kategoriWp), 'wpln')
                || str_contains(strtolower($kategoriWp), 'luar negeri')
                || !empty($inv->vendor?->negara_domisili)
                || str_starts_with((string) $kopCode, '27-')
                || (int) ($taxObj?->tax_cluster_id ?? 0) === 5;

            return [
                'id'               => $inv->id_invoice,
                'noInvoice'        => $inv->nomor_invoice ?? '-',
                'tanggalISO'       => $inv->tanggal_invoice?->format('Y-m-d') ?? '-',
                'masaPajak'        => $masaAngka,
                'masaBulan'        => $namaBulan[$masaAngka] ?? '',
                'masaPajakLengkap' => $masaLabel,
                'tahun'            => $tahunAngka,
                'namaPemotong'     => $buyer['name'],
                'npwpPemotong'     => $buyer['npwp'],
                'klien'            => $inv->vendor?->nama_vendor ?? '-',
                'npwp'             => $inv->vendor?->npwp ?? $inv->vendor?->tax_id_luar_negeri ?? '-',
                'jenisPphDisplay'  => $jenisPphDisplay,
                'kopCode'          => $kopCode,
                'namaObjek'        => $namaObjek,
                'dppRaw'           => $dpp,
                'tarifPpn'         => $tarifPpn,
                'ppnRaw'           => $ppn,
                'totalBrutoRaw'    => $totalBruto,
                'tarifPph'         => $tarifPph,
                'tarifDisplay'     => $tarifPph . '%',
                'potonganRaw'      => $potongan,
                'metodePembayaran' => $metodeLabel,
                'bersihRaw'        => $bersih,
                'fasilitasPajak'   => $fasilitas,
                'status'           => $inv->status_pembayaran ?? '-',
                'isBpnr'           => $isBpnr,
            ];
        })->values()->toArray();
    }

    public function index()
    {
        $invoices = $this->getFormattedInvoices();

        return view('ekspor-laporan.index', compact('invoices'));
    }

    public function cetak(Request $request)
    {
        $namaBulanPolos = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $masaParam = $request->query('masa', '');
        preg_match('/Masa\s+(\d+)/i', $masaParam, $matches);
        $masaAngka = isset($matches[1]) ? (int) $matches[1] : null;
        $tahun = $request->query('tahun') ? (int) $request->query('tahun') : (int) date('Y');

        $invoices = $this->getFormattedInvoices($masaAngka, $tahun);

        $profil = DB::table('profil_perusahaan')->first();
        $buyer = [
            'name'          => strtoupper($profil->nama_perusahaan ?? $profil->nama_wp ?? 'PT NUSANTARA SINERGI PRATAMA'),
            'npwp'          => $profil->npwp ?? '01.234.567.8-012.000',
            'alamat'        => $profil->alamat ?? 'Jl. Jenderal Sudirman Kav. 52-53, Senayan, Kebayoran Baru, Jakarta Selatan 12190',
            'penandatangan' => $profil->nama_penandatangan ?? $profil->nama_pejabat ?? 'Hendra Setiawan, S.E., Ak.',
            'jabatan'       => $profil->jabatan_penandatangan ?? $profil->jabatan_pejabat ?? 'Finance & Tax Manager',
        ];

        $masaJudul = ($masaAngka && isset($namaBulanPolos[$masaAngka]))
            ? $namaBulanPolos[$masaAngka] . ' ' . $tahun
            : 'Semua Masa ' . $tahun;

        $tanggalCetak = now()->locale('id')->translatedFormat('d F Y');

        return view('ekspor-laporan.cetak', compact('invoices', 'buyer', 'masaJudul', 'tanggalCetak'));
    }

    public function exportXml(Request $request, CoretaxXmlExporter $exporter)
    {
        $masaParam = (string) $request->query('masa', '');
        if (is_numeric($masaParam)) {
            $masaAngka = (int) $masaParam;
        } else {
            preg_match('/Masa\s+(\d+)/i', $masaParam, $matches);
            $masaAngka = isset($matches[1]) ? (int) $matches[1] : null;
        }

        $tahun = $request->query('tahun') ? (int) $request->query('tahun') : (int) date('Y');
        $jenis = strtolower((string) $request->query('jenis', 'bppu')) === 'bpnr' ? 'bpnr' : 'bppu';

        $query = Invoice::with(['vendor', 'invoiceTaxes.taxObject.taxCluster', 'taxObject.taxCluster'])
            ->orderBy('tanggal_invoice', 'asc');

        if ($masaAngka) {
            $query->where('masa_pajak', $masaAngka);
        }
        if ($tahun) {
            $query->where('tahun_pajak', $tahun);
        }

        $invoices = $exporter->filterInvoicesByDocType($query->get(), $jenis);

        if ($invoices->isEmpty()) {
            return response(
                'Tidak ada data tagihan yang sesuai untuk format Coretax ' . strtoupper($jenis) . ' pada periode tersebut.',
                404
            );
        }

        $xml = $exporter->buildXml($invoices, $jenis);
        $prefix = $jenis === 'bpnr' ? 'Coretax-BPNR' : 'Coretax-BPPU';
        $masaSlug = $masaAngka ? sprintf('Masa-%02d', $masaAngka) : 'Semua-Masa';
        $filename = "{$prefix}-{$masaSlug}-{$tahun}.xml";

        return response($xml, 200, [
            'Content-Type'        => 'application/xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}