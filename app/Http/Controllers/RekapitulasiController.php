<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;

class RekapitulasiController extends Controller
{
    private function getInvoices()
    {
        return Invoice::with(['vendor', 'taxObject.taxCluster'])->get();
    }

    public function objekPajak(Request $request)
    {
        return view('rekapitulasi.objek-pajak', [
            'invoices' => $this->getInvoices(),
        ]);
    }

    public function klasterPph(Request $request)
    {
        return view('rekapitulasi.klaster-pph', [
            'invoices' => $this->getInvoices(),
        ]);
    }

    public function lawanTransaksi(Request $request)
    {
        return view('rekapitulasi.lawan-transaksi', [
            'invoices' => $this->getInvoices(),
        ]);
    }
}