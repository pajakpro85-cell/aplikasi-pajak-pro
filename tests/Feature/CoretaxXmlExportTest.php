<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\TaxCluster;
use App\Models\TaxObject;
use App\Models\Vendor;
use App\Services\CoretaxXmlExporter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CoretaxXmlExportTest extends TestCase
{
    public function test_builds_valid_coretax_bppu_xml(): void
    {
        DB::swap(new class {
            public function table(string $name)
            {
                return new class {
                    public function first()
                    {
                        return (object) ['npwp' => '01.234.567.8-012.000'];
                    }
                };
            }
        });

        $cluster = new TaxCluster(['nama_cluster' => 'PPh Pasal 23']);
        $cluster->id_cluster = 1;

        $taxObj = new TaxObject(['kode_objek' => '24-104-01', 'tarif' => 2.00]);
        $taxObj->tax_cluster_id = 1;
        $taxObj->setRelation('taxCluster', $cluster);

        $vendor = new Vendor([
            'nama_vendor' => 'PT Graha Pratama Solusindo',
            'npwp'        => '02.456.789.1-013.000',
            'kategori_wp' => 'Badan Usaha (PT / CV / Firma)',
        ]);

        $invoice = new Invoice([
            'nomor_invoice'        => 'INV-2026-08-001',
            'tanggal_invoice'      => Carbon::parse('2026-08-15'),
            'masa_pajak'           => 8,
            'tahun_pajak'          => 2026,
            'nilai_dpp'            => 10000000,
            'tarif'                => 2.00,
            'fasilitas_perpajakan' => 'Tanpa Fasilitas (Tarif Normal)',
        ]);
        $invoice->setRelation('vendor', $vendor);
        $invoice->setRelation('taxObject', $taxObj);
        $invoice->setRelation('invoiceTaxes', collect());

        $exporter = new CoretaxXmlExporter();
        $filtered = $exporter->filterInvoicesByDocType(collect([$invoice]), 'bppu');
        $xmlString = $exporter->buildXml($filtered, 'bppu');

        $xml = simplexml_load_string($xmlString);
        $this->assertNotFalse($xml);
        $this->assertSame('BpuBulk', $xml->getName());
        $this->assertSame('0012345678012000', (string) $xml->TIN);
        $this->assertCount(1, $xml->ListOfBpu->Bpu);
        $this->assertSame('0024567891013000', (string) $xml->ListOfBpu->Bpu[0]->CounterpartTin);
        $this->assertSame('0024567891013000000000', (string) $xml->ListOfBpu->Bpu[0]->IDPlaceOfBusinessActivityOfIncomeRecipient);
        $this->assertSame('24-104-01', (string) $xml->ListOfBpu->Bpu[0]->TaxObjectCode);
        $this->assertSame('10000000', (string) $xml->ListOfBpu->Bpu[0]->TaxBase);
        $this->assertSame('2', (string) $xml->ListOfBpu->Bpu[0]->Rate);
        $this->assertSame('INV-2026-08-001', (string) $xml->ListOfBpu->Bpu[0]->DocumentNumber);
    }

    public function test_builds_valid_coretax_bpnr_xml(): void
    {
        DB::swap(new class {
            public function table(string $name)
            {
                return new class {
                    public function first()
                    {
                        return (object) ['npwp' => '01.234.567.8-012.000'];
                    }
                };
            }
        });

        $cluster = new TaxCluster(['nama_cluster' => 'PPh Pasal 26']);
        $cluster->id_cluster = 5;

        $taxObj = new TaxObject(['kode_objek' => '27-100-01', 'tarif' => 20.00]);
        $taxObj->tax_cluster_id = 5;
        $taxObj->setRelation('taxCluster', $cluster);

        $vendor = new Vendor([
            'nama_vendor'        => 'CloudScale Technologies Pte.Ltd',
            'npwp'               => null,
            'kategori_wp'        => 'Wajib Pajak Luar Negeri (WPLN)',
            'tax_id_luar_negeri' => 'TAXID-SG-201844919',
            'negara_domisili'    => 'Singapore (SG)',
        ]);

        $invoice = new Invoice([
            'nomor_invoice'        => 'INV-2026-08-002',
            'tanggal_invoice'      => Carbon::parse('2026-08-20'),
            'masa_pajak'           => 8,
            'tahun_pajak'          => 2026,
            'nilai_dpp'            => 40000000,
            'tarif'                => 20.00,
            'fasilitas_perpajakan' => 'SKD / DGT (P3B)',
        ]);
        $invoice->setRelation('vendor', $vendor);
        $invoice->setRelation('taxObject', $taxObj);
        $invoice->setRelation('invoiceTaxes', collect());

        $exporter = new CoretaxXmlExporter();
        $filtered = $exporter->filterInvoicesByDocType(collect([$invoice]), 'bpnr');
        $xmlString = $exporter->buildXml($filtered, 'bpnr');

        $xml = simplexml_load_string($xmlString);
        $this->assertNotFalse($xml);
        $this->assertSame('BPNRBulk', $xml->getName());
        $this->assertCount(1, $xml->ListOfBPNR->BPNR);
        $this->assertSame('TAXID-SG-201844919', (string) $xml->ListOfBPNR->BPNR[0]->CounterpartTin);
        $this->assertSame('SGP', (string) $xml->ListOfBPNR->BPNR[0]->CounterpartCountry);
        $this->assertSame('DGT', (string) $xml->ListOfBPNR->BPNR[0]->TaxCertificate);
        $this->assertSame('40000000', (string) $xml->ListOfBPNR->BPNR[0]->GrossIncome);
    }
}
