import { tagihanDummyList, buyerInfo, penandatanganInfo } from './data/tagihan-dummy';

document.addEventListener('alpine:init', () => {

    // Ubah bagian penerimaan parameter dbInvoices menjadi seperti ini:
Alpine.data('daftarTagihanPage', (dbInvoices = [], buyerInfo = null, penandatanganInfo = null) => {

    
    
    // Ambil data array-nya (mengantisipasi jika dikirim dari Laravel paginate)
    const listData = Array.isArray(dbInvoices) ? dbInvoices : (dbInvoices.data || []);

    const namaBulan = {
        1: 'Januari', 2: 'Februari', 3: 'Maret', 4: 'April', 5: 'Mei', 6: 'Juni',
        7: 'Juli', 8: 'Agustus', 9: 'September', 10: 'Oktober', 11: 'November', 12: 'Desember'
    };

    return {
        tagihanList: listData.map((inv) => {
    const bulanNum = parseInt(inv.masa_pajak, 10) || 1;
    const bulanNama = namaBulan[bulanNum] || inv.masa_pajak;
    const tahunNum = parseInt(inv.tahun_pajak, 10) || new Date().getFullYear();
    const masaFormat = `Masa ${bulanNama} ${tahunNum}`;
    const masaBulanFull = `${bulanNama} (Masa ${bulanNum})`;

    let rawDate = inv.tanggal_invoice ? String(inv.tanggal_invoice).split('T')[0].split(' ')[0] : '';
    let formattedDate = rawDate ? `Tgl: ${rawDate}` : '-';

    const dpp = Math.round(Number(inv.nilai_dpp) || 0);

    let nilaiPPN = 0;
    let ppnText = '';
    if (inv.perlakuan_ppn === 'ppn_11') {
        nilaiPPN = Math.round(dpp * 0.11);
        ppnText = '+ PPN 11%: Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(nilaiPPN);
    } else if (inv.perlakuan_ppn === 'ppn_12') {
        nilaiPPN = Math.round(dpp * 0.12);
        ppnText = '+ PPN 12%: Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(nilaiPPN);
    }

    // Ambil data dari relasi tax_object & tax_cluster, lalu fallback ke kolom invoices
    const taxObj = inv.tax_object || inv.taxObject || {};
    const cluster = taxObj.tax_cluster || taxObj.taxCluster || {};
    const kopCode = taxObj.kode_objek || inv.kode_objek || '-';

    // Mapping tax_cluster_id atau awalan kode objek ke kode klaster PPh
    const clusterIdMap = {
        1: '23',
        2: '4(2)',
        3: '22',
        4: '15',
        5: '26',
    };

    const prefixKlasterMap = {
        '24': '23',
        '28': '4(2)',
        '22': '22',
        '25': '15',
        '27': '26',
    };

    const kopPrefix = String(kopCode).split('-')[0];
    const clusterRaw = String(
        cluster.kode_klaster ||
        cluster.nama_klaster ||
        cluster.nama ||
        inv.klaster_pph ||
        clusterIdMap[taxObj.tax_cluster_id] ||
        prefixKlasterMap[kopPrefix] ||
        '23'
    );

    const klasterMatch = clusterRaw.match(/(4\(2\)|23|22|15|26)/);
    const klasterCode = klasterMatch ? klasterMatch[1] : clusterRaw;
    const jenisPphLabel = `PPh Pasal ${klasterCode}`;

    // Prioritaskan deskripsi/nama milik kode objek di tabel tax_objects
    const kopDesc = taxObj.deskripsi || taxObj.nama_objek || inv.keterangan_pekerjaan || '-';

    const tarif = Number(inv.tarif ?? taxObj.tarif ?? 0);
    const nilaiPPh = Math.round(Number(inv.nilai_pph ?? (dpp * tarif / 100)) || 0);
    const totalTransfer = Math.round((dpp + nilaiPPN) - nilaiPPh);

    // Format tarif agar desimal seperti 1.2 tidak terpotong jadi 1
    const tarifFormatted = Number.isInteger(tarif) ? `${tarif}%` : `${tarif}%`;

    const metodeBebanRaw = inv.metode_beban || 'normal';
    const metodePotonganLabel = metodeBebanRaw === 'gross_up'
        ? 'Gross Up (Ditanggung Pemotong)'
        : 'Potong dari Tagihan (Normal)';

    const tglCatatDisplay = inv.created_at
        ? String(inv.created_at).split('T')[0].split(' ')[0]
        : (rawDate || '-'); 

    return {
        id: inv.id_invoice,
        noInvoice: inv.nomor_invoice || '-',
        tanggalDisplay: formattedDate,
        tanggalISO: rawDate,
        masaDisplay: masaFormat,
        masaBulan: masaBulanFull,
        tahun: tahunNum,
        klien: inv.vendor ? inv.vendor.nama_vendor : 'PT Klien',
        npwp: inv.vendor ? inv.vendor.npwp : '00.000.000.0-000.000',
        kategoriKlien: inv.vendor ? inv.vendor.kategori_wp : 'Badan Usaha',
        jenisPphDisplay: jenisPphLabel,
        jenisPphFilter: jenisPphLabel,
        klasterCode: klasterCode,
        kopCode: kopCode,
        kopDesc: kopDesc,
        dppRaw: dpp,
        ppnRaw: nilaiPPN,
        perlakuanPPN: inv.perlakuan_ppn === 'ppn_12' ? 'PPN 12%' : (inv.perlakuan_ppn === 'ppn_11' ? 'PPN 11%' : 'Non-PPN (0%)'),
        dppDisplay: 'IDR ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(dpp),
        ppnDisplay: ppnText,
        tarifDisplay: tarifFormatted,
        potonganDisplay: 'IDR ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(nilaiPPh),
        bersihDisplay: 'IDR ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(totalTransfer),
        status: inv.status_pembayaran || 'Siap Bayar',
        statusFormValue: inv.status_pembayaran || 'Siap Bayar (Approved)',
        fasilitasForm: inv.fasilitas_perpajakan || 'Tanpa Fasilitas (Tarif Normal)',
        treaty: false,
        nonNpwp: false,
        metodePotongan: metodePotonganLabel,
        klienAlamat: inv.vendor?.alamat || 'Alamat sesuai invoice',
        tglCatat: tglCatatDisplay,
    };
}),

        buyer: buyerInfo || {
        name: 'PT Nusantara Sinergi Pratama',
        npwp: '01.234.567.8-012.000',
        alamat: 'Jl. Jenderal Sudirman Kav. 52-53, Senayan, Kebayoran Baru, Jakarta Selatan 12190',
    },
    penandatangan: penandatanganInfo || {
        nama: 'Hendra Setiawan, S.E., Ak.',
        jabatan: 'Finance & Tax Manager',
    },

        nextId: 6,


        // ===================================================================
        // FILTER OPTIONS
        // ===================================================================
        jenisPphList: ['Semua Jenis PPh', 'PPh Pasal 23', 'PPh Pasal 4(2)', 'PPh Pasal 22', 'PPh Pasal 15', 'PPh Pasal 26'],
        kategoriKlienList: ['Semua Kategori Klien', 'Badan (Corporate)', 'Orang Pribadi (OP)', 'WPLN (Luar Negeri)'],
        tahunList: ['Semua Tahun', 2024, 2025, 2026, 2027],
        masaList: [
            'Semua Masa',
            'Januari (Masa 1)', 'Februari (Masa 2)', 'Maret (Masa 3)', 'April (Masa 4)',
            'Mei (Masa 5)', 'Juni (Masa 6)', 'Juli (Masa 7)', 'Agustus (Masa 8)',
            'September (Masa 9)', 'Oktober (Masa 10)', 'November (Masa 11)', 'Desember (Masa 12)',
        ],
        statusList: ['Semua Status', 'Belum Dibayar', 'Siap Bayar', 'Sudah Dibayar & Dipotong'],

        // ===================================================================
        // SEARCH & FILTER STATE
        // ===================================================================
        search: '',
        filterJenisPph: 'Semua Jenis PPh',
        filterKategoriKlien: 'Semua Kategori Klien',
        filterTahun: 'Semua Tahun',
        filterMasa: 'Semua Masa',
        filterStatus: 'Semua Status',

        open: {
            jenisPph: false,
            kategoriKlien: false,
            tahun: false,
            masa: false,
            status: false,
        },

        toggle(key) {
            const wasOpen = this.open[key];
            Object.keys(this.open).forEach((k) => (this.open[k] = false));
            this.open[key] = !wasOpen;
        },

        closeAll() {
            Object.keys(this.open).forEach((k) => (this.open[k] = false));
        },

        get filteredList() {
            const q = this.search.trim().toLowerCase();

            return this.tagihanList.filter((row) => {
                if (q) {
                    const haystack = `${row.noInvoice} ${row.klien} ${row.npwp}`.toLowerCase();
                    if (!haystack.includes(q)) return false;
                }
                if (this.filterJenisPph !== 'Semua Jenis PPh' && row.jenisPphFilter !== this.filterJenisPph) return false;
                if (this.filterKategoriKlien !== 'Semua Kategori Klien' && row.kategoriKlien !== this.filterKategoriKlien) return false;
                if (this.filterTahun !== 'Semua Tahun' && row.tahun !== this.filterTahun) return false;
                if (this.filterMasa !== 'Semua Masa' && row.masaBulan !== this.filterMasa) return false;
                if (this.filterStatus !== 'Semua Status') {
                    if (this.filterStatus === 'Siap Bayar') {
                        if (!String(row.status || '').includes('Siap Bayar')) return false;
                    } else if (row.status !== this.filterStatus) {
                        return false;
                    }
                }
                return true;
            });
        },

        formatIDR(value) {
            return 'IDR ' + Number(value || 0).toLocaleString('id-ID');
        },

        // ===================================================================
        // STATUS PILL STYLING
        // ===================================================================
        statusPillStyle(status) {
            if (status === 'Sudah Dibayar & Dipotong') {
                return { class: 'bg-emerald-100 text-emerald-700', style: '' };
            }
            if (status && status.includes('Siap Bayar')) {
                return { class: 'bg-blue-100 text-blue-700', style: '' };
            }
            // Belum Dibayar diubah menjadi Merah
                return { class: 'bg-red-100 text-red-700', style: '' };
},

        getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
},

// ===================================================================
// AKSI: SALIN / DUPLIKAT (Simpan ke DB + tampilkan di list)
// ===================================================================
async copyRow(row) {
    const csrfToken = this.getCsrfToken();
    const newNomorInvoice = `${row.noInvoice}-COPY`;

    try {
        const response = await fetch('/simpan-tagihan', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                nomor_invoice: newNomorInvoice,
                tanggal_invoice: row.tanggalISO || new Date().toISOString().split('T')[0],
                masa_pajak: row.masaBulan,
                tahun_pajak: row.tahun,
                nilai_dpp: row.dppRaw,
                perlakuan_ppn: row.perlakuanPPN,
                status_pembayaran: 'Belum Dibayar',
                nama_klien: row.klien,
                npwp_klien: row.npwp,
                kategori_wp: row.kategoriKlien,
                vendor_id: null,
                klaster_pph: row.klasterCode,
                kode_objek: row.kopCode,
                tarif: parseFloat(String(row.tarifDisplay).replace('%', '')) || 0,
                nilai_pph: parseFloat(String(row.potonganDisplay).replace(/[^\d.-]/g, '')) || 0,
                fasilitas_perpajakan: row.fasilitasForm || 'Tanpa Fasilitas (Tarif Normal)',
            }),
        });

        const result = await response.json();

        if (response.ok && result.success) {
            window.location.reload();
        } else {
            alert('Gagal menyalin tagihan: ' + (result.message || 'Terjadi kesalahan.'));
        }
    } catch (error) {
        console.error('Error saat menyalin tagihan:', error);
        alert('Terjadi kesalahan jaringan saat menyalin tagihan.');
    }
},
        // ===================================================================
        // AKSI: EDIT -> redirect ke Hitung Tagihan dengan prefill query params
        // ===================================================================
        editRow(row) {
            const params = new URLSearchParams({
                editId: row.id,
                nomorInvoice: row.noInvoice,
                tanggalISO: row.tanggalISO,
                masaBulanSelected: row.masaBulan,
                tahunPajakSelected: row.tahun,
                nilaiDPP: row.dppRaw,
                perlakuanPPN: row.perlakuanPPN,
                statusPembayaranSelected: row.statusFormValue,
                namaKlien: row.klien,
                kategoriWajibPajakSelected: row.kategoriWPForm,
                npwp: row.npwp,
                nonNpwp: row.nonNpwp ? '1' : '0',
                klasterSelected: row.klasterCode,
                kopSelected: row.kopCode,
                fasilitasSelected: row.fasilitasForm,
            });
            window.location.href = '/hitung-tagihan?' + params.toString();
        },

        // ===================================================================
        // AKSI: LIHAT DETAIL (modal slip)
        // ===================================================================
        detailId: null,

        showDetail(id) {
            this.detailId = id;
        },

        closeDetail() {
            this.detailId = null;
        },

        get detailRow() {
            return this.tagihanList.find((r) => r.id === this.detailId) ?? null;
        },

        get detailTotalBruto() {
            if (!this.detailRow) return 0;
            return this.detailRow.dppRaw + this.detailRow.ppnRaw;
        },

        cetakSlipUrl(row) {
            return '/cetak-slip/' + row.id;
        },

        // ===================================================================
// AKSI: HAPUS (Buka modal + hapus dari DB)
// ===================================================================
confirmDeleteId: null,
isDeleting: false,

askDelete(id) {
    this.confirmDeleteId = id;
},

cancelDelete() {
    this.confirmDeleteId = null;
},

async deleteConfirmed() {
    if (!this.confirmDeleteId || this.isDeleting) return;

    this.isDeleting = true;
    const idToDelete = this.confirmDeleteId;
    const csrfToken = this.getCsrfToken();

    try {
        const response = await fetch(`/daftar-tagihan/${idToDelete}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
        });

        const result = await response.json().catch(() => ({}));

        if (response.ok && result.success !== false) {
            this.tagihanList = this.tagihanList.filter((r) => r.id !== idToDelete);
            this.confirmDeleteId = null;
        } else {
            alert('Gagal menghapus tagihan: ' + (result.message || 'Terjadi kesalahan.'));
        }
    } catch (error) {
        console.error('Error saat menghapus tagihan:', error);
        alert('Terjadi kesalahan jaringan saat menghapus tagihan.');
    } finally {
        this.isDeleting = false;
    }
}
    };
});
});