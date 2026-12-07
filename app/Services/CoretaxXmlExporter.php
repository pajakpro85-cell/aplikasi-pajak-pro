<?php

namespace App\Services;

use App\Models\Invoice;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CoretaxXmlExporter
{
    private const XSI_NS = 'http://www.w3.org/2001/XMLSchema-instance';

    /**
     * Build Coretax-compatible XML (BpuBulk or BPNRBulk) for a collection of invoices.
     */
    public function buildXml(Collection $invoices, string $docType = 'bppu'): string
    {
        $docType = strtolower($docType) === 'bpnr' ? 'bpnr' : 'bppu';
        $pemotongTin = $this->getPemotongTin16();
        $pemotongNitku = $this->buildNitku($pemotongTin);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->xmlStandalone = true;
        $dom->formatOutput = true;

        $rootName = $docType === 'bpnr' ? 'BPNRBulk' : 'BpuBulk';
        $listName = $docType === 'bpnr' ? 'ListOfBPNR' : 'ListOfBpu';

        $root = $dom->createElement($rootName);
        $root->setAttribute('xmlns:xsi', self::XSI_NS);
        $dom->appendChild($root);

        $this->appendTextElement($dom, $root, 'TIN', $pemotongTin);

        $listEl = $dom->createElement($listName);
        $root->appendChild($listEl);

        foreach ($invoices as $invoice) {
            if ($docType === 'bpnr') {
                $this->appendBpnrNode($dom, $listEl, $invoice, $pemotongNitku);
            } else {
                $this->appendBpuNode($dom, $listEl, $invoice, $pemotongNitku);
            }
        }

        return $dom->saveXML() ?: '';
    }

    /**
     * Filter invoices by Coretax document type:
     * - bpnr: PPh Pasal 26 or Wajib Pajak Luar Negeri (WPLN)
     * - bppu: Domestic PPh Unifikasi (PPh 23, 4(2), 22, 15)
     */
    public function filterInvoicesByDocType(Collection $invoices, string $docType): Collection
    {
        $wantBpnr = strtolower($docType) === 'bpnr';

        return $invoices->filter(function (Invoice $invoice) use ($wantBpnr) {
            return $this->isBpnrInvoice($invoice) === $wantBpnr;
        })->values();
    }

    public function isBpnrInvoice(Invoice $invoice): bool
    {
        $vendor = $invoice->vendor;
        $kategori = strtolower((string) ($vendor?->kategori_wp ?? ''));
        if (str_contains($kategori, 'wpln') || str_contains($kategori, 'luar negeri') || !empty($vendor?->negara_domisili)) {
            return true;
        }

        $taxObj = $invoice->invoiceTaxes->first()?->taxObject ?? $invoice->taxObject;
        $kopCode = (string) ($taxObj?->kode_objek ?? '');
        $kopPrefix = explode('-', $kopCode)[0] ?? '';

        return $kopPrefix === '27' || (int) ($taxObj?->tax_cluster_id ?? 0) === 5;
    }

    private function appendBpuNode(DOMDocument $dom, DOMElement $listEl, Invoice $invoice, string $pemotongNitku): void
    {
        $tax = $invoice->invoiceTaxes->first();
        $taxObj = $tax?->taxObject ?? $invoice->taxObject;
        $vendor = $invoice->vendor;

        $counterpartTin = $this->normalizeTin16($vendor?->npwp ?? $vendor?->tax_id_luar_negeri);
        $counterpartNitku = $this->buildNitku($counterpartTin);
        $taxCertificate = $this->mapTaxCertificate($invoice->fasilitas_perpajakan ?? $tax?->fasilitas_perpajakan);

        $kopCode = $taxObj?->kode_objek ?? '24-104-01';
        $dpp = $this->formatNumber((float) ($invoice->nilai_dpp ?? 0), 0);
        $rate = $this->formatRate((float) ($tax?->tarif ?? $invoice->tarif ?? $taxObj?->tarif ?? 0));
        $docDate = $invoice->tanggal_invoice?->format('Y-m-d') ?? date('Y-m-d');

        $node = $dom->createElement('Bpu');
        $listEl->appendChild($node);

        $this->appendTextElement($dom, $node, 'TaxPeriodMonth', (string) ((int) ($invoice->masa_pajak ?: 1)));
        $this->appendTextElement($dom, $node, 'TaxPeriodYear', (string) ((int) ($invoice->tahun_pajak ?: date('Y'))));
        $this->appendTextElement($dom, $node, 'CounterpartTin', $counterpartTin);
        $this->appendTextElement($dom, $node, 'IDPlaceOfBusinessActivityOfIncomeRecipient', $counterpartNitku);
        $this->appendTextElement($dom, $node, 'TaxCertificate', $taxCertificate);
        $this->appendTextElement($dom, $node, 'TaxObjectCode', $kopCode);
        $this->appendTextElement($dom, $node, 'TaxBase', $dpp);
        $this->appendTextElement($dom, $node, 'Rate', $rate);
        $this->appendTextElement($dom, $node, 'Document', 'CommercialInvoice');
        $this->appendTextElement($dom, $node, 'DocumentNumber', (string) ($invoice->nomor_invoice ?? '-'));
        $this->appendTextElement($dom, $node, 'DocumentDate', $docDate);
        $this->appendTextElement($dom, $node, 'IDPlaceOfBusinessActivity', $pemotongNitku);
        $this->appendTextElement($dom, $node, 'GovTreasurerOpt', 'N/A');
        $this->appendNilElement($dom, $node, 'SP2DNumber');
        $this->appendTextElement($dom, $node, 'WithholdingDate', $docDate);
    }

    private function appendBpnrNode(DOMDocument $dom, DOMElement $listEl, Invoice $invoice, string $pemotongNitku): void
    {
        $tax = $invoice->invoiceTaxes->first();
        $taxObj = $tax?->taxObject ?? $invoice->taxObject;
        $vendor = $invoice->vendor;

        $counterpartTin = trim((string) ($vendor?->tax_id_luar_negeri ?: $vendor?->npwp ?: 'N/A'));
        $countryCode = $this->mapCountryCode($vendor?->negara_domisili);
        $address = trim((string) ($vendor?->negara_domisili ?: 'Overseas'));
        $taxCertificate = $this->mapTaxCertificate($invoice->fasilitas_perpajakan ?? $tax?->fasilitas_perpajakan);

        $kopCode = $taxObj?->kode_objek ?? '27-100-01';
        $grossIncome = $this->formatNumber((float) ($invoice->nilai_dpp ?? 0), 0);
        $rate = $this->formatRate((float) ($tax?->tarif ?? $invoice->tarif ?? $taxObj?->tarif ?? 20));
        $docDate = $invoice->tanggal_invoice?->format('Y-m-d') ?? date('Y-m-d');

        $node = $dom->createElement('BPNR');
        $listEl->appendChild($node);

        $this->appendTextElement($dom, $node, 'TaxPeriodMonth', (string) ((int) ($invoice->masa_pajak ?: 1)));
        $this->appendTextElement($dom, $node, 'TaxPeriodYear', (string) ((int) ($invoice->tahun_pajak ?: date('Y'))));
        $this->appendTextElement($dom, $node, 'CounterpartTin', $counterpartTin);
        $this->appendNilElement($dom, $node, 'CounterpartReceiptNumber');
        $this->appendTextElement($dom, $node, 'CounterpartName', (string) ($vendor?->nama_vendor ?? 'Foreign Vendor'));
        $this->appendTextElement($dom, $node, 'CounterpartCountry', $countryCode);
        $this->appendTextElement($dom, $node, 'CounterpartAddress', $address);
        $this->appendNilElement($dom, $node, 'CounterpartDob');
        $this->appendNilElement($dom, $node, 'CounterpartBirthCity');
        $this->appendNilElement($dom, $node, 'CounterpartPassport');
        $this->appendNilElement($dom, $node, 'CounterpartKitas');
        $this->appendTextElement($dom, $node, 'TaxCertificate', $taxCertificate);
        $this->appendTextElement($dom, $node, 'TaxObjectCode', $kopCode);
        $this->appendTextElement($dom, $node, 'GrossIncome', $grossIncome);
        $this->appendTextElement($dom, $node, 'Deemed', '100');
        $this->appendTextElement($dom, $node, 'Rate', $rate);
        $this->appendTextElement($dom, $node, 'Document', 'CommercialInvoice');
        $this->appendTextElement($dom, $node, 'DocumentNumber', (string) ($invoice->nomor_invoice ?? '-'));
        $this->appendTextElement($dom, $node, 'DocumentDate', $docDate);
        $this->appendTextElement($dom, $node, 'GovTreasurerOpt', 'N/A');
        $this->appendNilElement($dom, $node, 'SP2DNumber');
        $this->appendTextElement($dom, $node, 'WithholdingDate', $docDate);
        $this->appendTextElement($dom, $node, 'IDPlaceOfBusinessActivity', $pemotongNitku);
    }

    private function appendTextElement(DOMDocument $dom, DOMElement $parent, string $name, string $value): void
    {
        $el = $dom->createElement($name);
        $el->appendChild($dom->createTextNode($value));
        $parent->appendChild($el);
    }

    private function appendNilElement(DOMDocument $dom, DOMElement $parent, string $name): void
    {
        $el = $dom->createElement($name);
        $el->setAttribute('xsi:nil', 'true');
        $parent->appendChild($el);
    }

    private function getPemotongTin16(): string
    {
        $profil = DB::table('profil_perusahaan')->first();

        return $this->normalizeTin16($profil?->npwp);
    }

    private function normalizeTin16(?string $npwp): string
    {
        $digits = preg_replace('/\D+/', '', (string) $npwp) ?? '';
        if (strlen($digits) === 15) {
            return '0' . $digits;
        }
        if (strlen($digits) === 16) {
            return $digits;
        }
        if ($digits === '') {
            return '0000000000000000';
        }

        return str_pad(substr($digits, 0, 16), 16, '0', STR_PAD_LEFT);
    }

    private function buildNitku(string $tin16): string
    {
        return $tin16 . '000000';
    }

    private function mapTaxCertificate(?string $fasilitas): string
    {
        $text = strtoupper((string) $fasilitas);
        if ($text === '' || str_contains($text, 'TANPA FASILITAS')) {
            return 'N/A';
        }
        if (str_contains($text, 'SKB')) {
            return 'SKB';
        }
        if (str_contains($text, 'SKD') || str_contains($text, 'DGT') || str_contains($text, 'P3B') || str_contains($text, 'TREATY')) {
            return 'DGT';
        }
        if (str_contains($text, 'PP 23') || str_contains($text, 'PP 55') || str_contains($text, 'UMKM')) {
            return 'SKPP23';
        }

        return 'ETC';
    }

    private function mapCountryCode(?string $negara): string
    {
        $raw = strtoupper(trim((string) $negara));
        if ($raw === '') {
            return 'SGP';
        }

        $map = [
            'SG' => 'SGP', 'SINGAPORE' => 'SGP', 'SINGAPURA' => 'SGP',
            'MY' => 'MYS', 'MALAYSIA' => 'MYS',
            'US' => 'USA', 'USA' => 'USA', 'UNITED STATES' => 'USA', 'AMERIKA' => 'USA',
            'JP' => 'JPN', 'JAPAN' => 'JPN', 'JEPANG' => 'JPN',
            'GB' => 'GBR', 'UK' => 'GBR', 'UNITED KINGDOM' => 'GBR', 'INGGRIS' => 'GBR',
            'AU' => 'AUS', 'AUSTRALIA' => 'AUS',
            'NL' => 'NLD', 'NETHERLANDS' => 'NLD', 'BELANDA' => 'NLD',
            'DE' => 'DEU', 'GERMANY' => 'DEU', 'JERMAN' => 'DEU',
            'CN' => 'CHN', 'CHINA' => 'CHN', 'TIONGKOK' => 'CHN',
            'HK' => 'HKG', 'HONG KONG' => 'HKG',
            'KR' => 'KOR', 'SOUTH KOREA' => 'KOR', 'KOREA' => 'KOR',
            'IN' => 'IND', 'INDIA' => 'IND',
            'TH' => 'THA', 'THAILAND' => 'THA',
            'VN' => 'VNM', 'VIETNAM' => 'VNM',
            'TW' => 'TWN', 'TAIWAN' => 'TWN',
            'FR' => 'FRA', 'FRANCE' => 'FRA', 'PRANCIS' => 'FRA',
        ];

        if (preg_match('/\(([A-Z]{2,3})\)/', $raw, $m)) {
            $code = $m[1];
            return $map[$code] ?? (strlen($code) === 3 ? $code : 'SGP');
        }

        foreach ($map as $key => $iso3) {
            if (str_contains($raw, $key)) {
                return $iso3;
            }
        }

        return preg_match('/^[A-Z]{3}$/', $raw) ? $raw : 'SGP';
    }

    private function formatRate(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.') ?: '0';
    }

    private function formatNumber(float $value, int $decimals = 0): string
    {
        return number_format($value, $decimals, '.', '');
    }
}
