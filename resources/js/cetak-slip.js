import { buyerInfo, penandatanganInfo } from './data/tagihan-dummy';

document.addEventListener('alpine:init', () => {

    Alpine.data('cetakSlipPage', (dbInvoice = null) => {
        const namaBulan = {
            1: 'Januari', 2: 'Februari', 3: 'Maret', 4: 'April', 5: 'Mei', 6: 'Juni',
            7: 'Juli', 8: 'Agustus', 9: 'September', 10: 'Oktober', 11: 'November', 12: 'Desember',
        };

        const formatIDR = (value) => 'IDR ' + Number(value || 0).toLocaleString('id-ID');

        const isZeroDummy = (val) => {
            const cleaned = String(val || '').replace(/[^0-9a-zA-Z]/g, '');
            return !cleaned || /^0+$/.test(cleaned);
        };

        const pickNonZero = (candidates = [], fallback = '-') => {
            const valid = candidates.find((v) => v && !isZeroDummy(v));
            return valid || candidates.find(Boolean) || fallback;
        };

        let mappedRow = null;
        if (dbInvoice && (dbInvoice.id_invoice || dbInvoice.id)) {
            const bulanNum = parseInt(dbInvoice.masa_pajak, 10) || 1;
            const bulanNama = namaBulan[bulanNum] || dbInvoice.masa_pajak;
            const tahunNum = parseInt(dbInvoice.tahun_pajak, 10) || new Date().getFullYear();

            const rawDate = dbInvoice.tanggal_invoice
                ? String(dbInvoice.tanggal_invoice).split('T')[0].split(' ')[0]
                : '-';

            const dpp = Math.round(Number(dbInvoice.nilai_dpp) || 0);

            let nilaiPPN = 0;
            if (dbInvoice.perlakuan_ppn === 'ppn_11') {
                nilaiPPN = Math.round(dpp * 0.11);
            } else if (dbInvoice.perlakuan_ppn === 'ppn_12') {
                nilaiPPN = Math.round(dpp * 0.12);
            }

            const taxObj = dbInvoice.tax_object || dbInvoice.taxObject || {};
            const cluster = taxObj.tax_cluster || taxObj.taxCluster || {};
            const kopCode = taxObj.kode_objek || '-';

            const clusterIdMap = { 1: '23', 2: '4(2)', 3: '22', 4: '15', 5: '26' };
            const prefixKlasterMap = { '24': '23', '28': '4(2)', '22': '22', '25': '15', '27': '26' };
            const kopPrefix = String(kopCode).split('-')[0];
            const clusterRaw = String(
                cluster.kode_klaster ||
                cluster.nama_klaster ||
                cluster.nama ||
                clusterIdMap[taxObj.tax_cluster_id] ||
                prefixKlasterMap[kopPrefix] ||
                '23'
            );
            const klasterMatch = clusterRaw.match(/(4\(2\)|23|22|15|26)/);
            const klasterCode = klasterMatch ? klasterMatch[1] : clusterRaw;

            const tarif = Number(dbInvoice.tarif ?? taxObj.tarif ?? 0);
            const nilaiPPh = Math.round(Number(dbInvoice.nilai_pph ?? (dpp * tarif / 100)) || 0);
            const totalTransfer = Math.round((dpp + nilaiPPN) - nilaiPPh);

            const vendor = dbInvoice.vendor || {};
            const kategoriRaw = String(
                vendor.kategori_wp || dbInvoice.kategori_wp || ''
            ).toLowerCase();
            const isWpln =
                kategoriRaw.includes('wpln') ||
                kategoriRaw.includes('luar negeri') ||
                klasterCode === '26' ||
                Boolean(vendor.negara_domisili || dbInvoice.negara_domisili);

            const taxIdVal = pickNonZero([
                vendor.tax_id,
                vendor.tax_id_luar_negeri,
                vendor.tin,
                dbInvoice.tax_id,
                dbInvoice.tax_id_luar_negeri,
                dbInvoice.tin,
            ], '');

            const npwpVal = isWpln
                ? pickNonZero([taxIdVal, vendor.npwp, dbInvoice.npwp_klien], '00.000.000.0-000.000')
                : pickNonZero([vendor.npwp, dbInvoice.npwp_klien, taxIdVal], '00.000.000.0-000.000');

            mappedRow = {
                id: dbInvoice.id_invoice ?? dbInvoice.id,
                noInvoice: dbInvoice.nomor_invoice || '-',
                tanggalISO: rawDate,
                masaBulan: `${bulanNama} (Masa ${bulanNum})`,
                tahun: tahunNum,
                metodePotongan: dbInvoice.metode_beban === 'gross_up'
                    ? 'Gross Up (Ditanggung Pemotong)'
                    : 'Potong dari Tagihan (Normal)',
                klien: vendor.nama_vendor || 'PT Klien',
                npwp: npwpVal,
                taxId: taxIdVal,
                isWpln: isWpln,
                klienAlamat: vendor.alamat || 'Alamat sesuai invoice',
                kopCode: kopCode,
                jenisPphDisplay: `PPh Pasal ${klasterCode}`,
                kopDesc: taxObj.deskripsi || taxObj.nama_objek || dbInvoice.keterangan_pekerjaan || '-',
                dppRaw: dpp,
                ppnRaw: nilaiPPN,
                perlakuan_ppn: dbInvoice.perlakuan_ppn || 'non_ppn',
                dppDisplay: formatIDR(dpp),
                tarifDisplay: `${tarif}%`,
                potonganDisplay: formatIDR(nilaiPPh),
                bersihDisplay: formatIDR(totalTransfer),
                status: dbInvoice.status_pembayaran || 'Siap Bayar',
                tglCatat: dbInvoice.created_at
                    ? String(dbInvoice.created_at).split('T')[0].split(' ')[0]
                    : rawDate,
            };
        }

        return {
            row: mappedRow,
            buyer: buyerInfo || {
                name: 'PT Nusantara Sinergi Pratama',
                npwp: '01.234.567.8-012.000',
                alamat: 'Jl. Jenderal Sudirman Kav. 52-53, Senayan, Kebayoran Baru, Jakarta Selatan 12190',
            },
            penandatangan: penandatanganInfo || {
                nama: 'Hendra Setiawan, S.E., Ak.',
                jabatan: 'Finance & Tax Manager',
            },

            get totalBruto() {
                return this.row ? (this.row.dppRaw || 0) + (this.row.ppnRaw || 0) : 0;
            },

            formatIDR,

            cetak() {
                window.print();
            },
        };
    });

});