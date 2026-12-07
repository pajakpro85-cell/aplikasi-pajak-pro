<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\TaxObject;
use App\Models\Vendor;
use App\Services\CoretaxXmlExporter;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index()
    {
        $invoices = Invoice::with(['vendor', 'taxObject.taxCluster'])
            ->orderByDesc('tanggal_invoice')
            ->orderByDesc('id_invoice')
            ->get();

        return view('daftar-tagihan.index', compact('invoices'));
    }

    public function create()
    {
        $vendors = Vendor::orderBy('nama_vendor')->get();

        return view('invoices.create', compact('vendors'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vendor_id'            => 'nullable',
            'nama_klien'           => 'nullable|string|max:255',
            'npwp_klien'           => 'nullable|string|max:50',
            'kategori_wp'          => 'nullable|string|max:100',
            'nomor_invoice'        => 'required|string|max:100',
            'tanggal_invoice'      => 'required|date',
            'masa_pajak'           => 'required',
            'tahun_pajak'          => 'required|integer|min:2000|max:2100',
            'nilai_dpp'            => 'required|numeric|min:0',
            'perlakuan_ppn'        => 'nullable|string|max:100',
            'klaster_pph'          => 'nullable|string|max:50',
            'kode_objek'           => 'nullable|string|max:50',
            'kode_objek_pajak'     => 'nullable|string|max:50',
            'tarif'                => 'nullable|numeric|min:0',
            'nilai_pph'            => 'nullable|numeric|min:0',
            'metode_beban'         => 'nullable|in:normal,gross_up',
            'status_pembayaran'    => 'required|string|max:50',
            'keterangan_pekerjaan' => 'nullable|string',
            'fasilitas_perpajakan' => 'nullable|string|max:255',
        ]);

        // 1. Kelola Vendor
        $namaKlien  = $request->input('nama_klien');
        $npwpKlien  = $request->input('npwp_klien');
        $kategoriWp = $request->input('kategori_wp');

        if ($request->filled('vendor_id') && is_numeric($request->vendor_id)) {
            $validated['vendor_id'] = (int) $request->vendor_id;
        } elseif (!empty($namaKlien)) {
            $vendor = Vendor::firstOrCreate(
                ['nama_vendor' => $namaKlien],
                [
                    'npwp'        => $npwpKlien ?? '-',
                    'kategori_wp' => $kategoriWp ?? 'Badan Usaha',
                ]
            );
            $validated['vendor_id'] = $vendor->id_vendor ?? $vendor->id;
        } else {
            $defaultVendor = Vendor::first();
            $validated['vendor_id'] = $defaultVendor ? ($defaultVendor->id_vendor ?? $defaultVendor->id) : 1;
        }

        // 2. Ekstrak angka bulan masa_pajak
        if (isset($validated['masa_pajak'])) {
            if (is_numeric($validated['masa_pajak'])) {
                $validated['masa_pajak'] = (int) $validated['masa_pajak'];
            } else {
                preg_match('/\d+/', (string) $validated['masa_pajak'], $matches);
                $validated['masa_pajak'] = isset($matches[0]) ? (int) $matches[0] : 1;
            }
        }

        // 3. Mapping perlakuan_ppn ke ENUM database
        $ppnInput = (string) ($validated['perlakuan_ppn'] ?? '');
        if (str_contains($ppnInput, '11')) {
            $validated['perlakuan_ppn'] = 'ppn_11';
        } elseif (str_contains($ppnInput, '12')) {
            $validated['perlakuan_ppn'] = 'ppn_12';
        } else {
            $validated['perlakuan_ppn'] = 'non_ppn';
        }

        // 4. Cari object_id dari tabel tax_objects berdasarkan kode objek yang dipilih
        $kodeObjek = $request->input('kode_objek') ?: $request->input('kode_objek_pajak');
        $taxObject = null;

        if (!empty($kodeObjek)) {
            $taxObject = TaxObject::where('kode_objek', $kodeObjek)->first();
        }
        if (!$taxObject) {
            $taxObject = TaxObject::first();
        }

        $validated['object_id'] = $taxObject ? $taxObject->id_object : 1;

        // 5. Pastikan tarif, nilai_pph, dan metode_beban terisi aman
        $tarif = isset($validated['tarif']) && $validated['tarif'] !== null
            ? (float) $validated['tarif']
            : (float) ($taxObject->tarif ?? 0);

        $dpp = (float) $validated['nilai_dpp'];
        $nilaiPph = isset($validated['nilai_pph']) && $validated['nilai_pph'] !== null
            ? (float) $validated['nilai_pph']
            : round($dpp * ($tarif / 100), 2);

        $validated['tarif'] = $tarif;
        $validated['nilai_pph'] = $nilaiPph;
        $validated['metode_beban'] = $validated['metode_beban'] ?? 'normal';
        $validated['fasilitas_perpajakan'] = $validated['fasilitas_perpajakan'] ?? 'Tanpa Fasilitas (Tarif Normal)';

        $invoice = Invoice::create($validated);

        return response()->json([
            'success'  => true,
            'message'  => 'Invoice berhasil disimpan.',
            'id'       => $invoice->id_invoice,
            'redirect' => route('daftar-tagihan'),
        ]);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'vendor_id'            => 'nullable',
            'nama_klien'           => 'nullable|string|max:255',
            'npwp_klien'           => 'nullable|string|max:50',
            'kategori_wp'          => 'nullable|string|max:100',
            'nomor_invoice'        => 'required|string|max:100',
            'tanggal_invoice'      => 'required|date',
            'masa_pajak'           => 'required',
            'tahun_pajak'          => 'required|integer|min:2000|max:2100',
            'nilai_dpp'            => 'required|numeric|min:0',
            'perlakuan_ppn'        => 'nullable|string|max:100',
            'klaster_pph'          => 'nullable|string|max:50',
            'kode_objek'           => 'nullable|string|max:50',
            'kode_objek_pajak'     => 'nullable|string|max:50',
            'tarif'                => 'nullable|numeric|min:0',
            'nilai_pph'            => 'nullable|numeric|min:0',
            'metode_beban'         => 'nullable|in:normal,gross_up',
            'status_pembayaran'    => 'required|string|max:50',
            'keterangan_pekerjaan' => 'nullable|string',
            'fasilitas_perpajakan' => 'nullable|string|max:255',
        ]);

        // 1. Kelola Vendor
        $namaKlien  = $request->input('nama_klien');
        $npwpKlien  = $request->input('npwp_klien');
        $kategoriWp = $request->input('kategori_wp');

        if ($request->filled('vendor_id') && is_numeric($request->vendor_id)) {
            $validated['vendor_id'] = (int) $request->vendor_id;
        } elseif (!empty($namaKlien)) {
            $vendor = Vendor::firstOrCreate(
                ['nama_vendor' => $namaKlien],
                [
                    'npwp'        => $npwpKlien ?? '-',
                    'kategori_wp' => $kategoriWp ?? 'Badan Usaha',
                ]
            );
            $validated['vendor_id'] = $vendor->id_vendor ?? $vendor->id;
        } else {
            $validated['vendor_id'] = $invoice->vendor_id;
        }

        // 2. Ekstrak angka bulan masa_pajak
        if (isset($validated['masa_pajak'])) {
            if (is_numeric($validated['masa_pajak'])) {
                $validated['masa_pajak'] = (int) $validated['masa_pajak'];
            } else {
                preg_match('/\d+/', (string) $validated['masa_pajak'], $matches);
                $validated['masa_pajak'] = isset($matches[0]) ? (int) $matches[0] : (int) $invoice->masa_pajak;
            }
        }

        // 3. Mapping perlakuan_ppn ke ENUM database
        $ppnInput = (string) ($validated['perlakuan_ppn'] ?? '');
        if (str_contains($ppnInput, '11')) {
            $validated['perlakuan_ppn'] = 'ppn_11';
        } elseif (str_contains($ppnInput, '12')) {
            $validated['perlakuan_ppn'] = 'ppn_12';
        } else {
            $validated['perlakuan_ppn'] = 'non_ppn';
        }

        // 4. Cari object_id dari tabel tax_objects
        $kodeObjek = $request->input('kode_objek') ?: $request->input('kode_objek_pajak');
        $taxObject = null;

        if (!empty($kodeObjek)) {
            $taxObject = TaxObject::where('kode_objek', $kodeObjek)->first();
        }
        if (!$taxObject) {
            $taxObject = $invoice->taxObject ?: TaxObject::first();
        }

        $validated['object_id'] = $taxObject ? $taxObject->id_object : $invoice->object_id;

        // 5. Pastikan tarif, nilai_pph, dan metode_beban terisi aman
        $tarif = isset($validated['tarif']) && $validated['tarif'] !== null
            ? (float) $validated['tarif']
            : (float) ($taxObject->tarif ?? $invoice->tarif ?? 0);

        $dpp = (float) $validated['nilai_dpp'];
        $nilaiPph = isset($validated['nilai_pph']) && $validated['nilai_pph'] !== null
            ? (float) $validated['nilai_pph']
            : round($dpp * ($tarif / 100), 2);

        $validated['tarif'] = $tarif;
        $validated['nilai_pph'] = $nilaiPph;
        $validated['metode_beban'] = $validated['metode_beban'] ?? ($invoice->metode_beban ?? 'normal');
        $validated['fasilitas_perpajakan'] = $validated['fasilitas_perpajakan'] ?? ($invoice->fasilitas_perpajakan ?? 'Tanpa Fasilitas (Tarif Normal)');

        $invoice->update($validated);

        return response()->json([
            'success'  => true,
            'message'  => 'Invoice berhasil diperbarui.',
            'id'       => $invoice->id_invoice,
            'redirect' => route('daftar-tagihan'),
        ]);
    }

    public function destroy(Request $request, Invoice $invoice)
    {
        try {
            $invoice->delete();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tagihan berhasil dihapus.',
                ]);
            }

            return redirect()
                ->route('daftar-tagihan')
                ->with('success', 'Tagihan berhasil dihapus.');
        } catch (\Throwable $e) {
            $message = 'Tagihan tidak dapat dihapus karena masih terkait dengan data lain.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->with('error', $message);
        }
    }

    public function exportXml(Request $request, CoretaxXmlExporter $exporter)
    {
        $jenis = strtolower((string) $request->query('jenis', 'bppu')) === 'bpnr' ? 'bpnr' : 'bppu';
        $idsParam = trim((string) $request->query('ids', ''));

        $query = Invoice::with(['vendor', 'invoiceTaxes.taxObject.taxCluster', 'taxObject.taxCluster'])
            ->orderBy('tanggal_invoice', 'asc');

        if ($idsParam !== '') {
            $ids = array_values(array_filter(array_map('intval', explode(',', $idsParam))));
            if (!empty($ids)) {
                $query->whereIn('id_invoice', $ids);
            }
        }

        $invoices = $exporter->filterInvoicesByDocType($query->get(), $jenis);

        if ($invoices->isEmpty()) {
            return response(
                'Tidak ada data tagihan yang sesuai untuk format Coretax ' . strtoupper($jenis) . '.',
                404
            );
        }

        $xml = $exporter->buildXml($invoices, $jenis);
        $prefix = $jenis === 'bpnr' ? 'Coretax-BPNR' : 'Coretax-BPPU';
        $filename = "{$prefix}-Tagihan-" . date('Ymd-His') . '.xml';

        return response($xml, 200, [
            'Content-Type'        => 'application/xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}