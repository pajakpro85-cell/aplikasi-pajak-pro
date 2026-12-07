document.addEventListener('alpine:init', () => {

    Alpine.data('eksporLaporanPage', (dbInvoices = []) => {

        const masaBulanList = [
            'Januari (Masa 1)', 'Februari (Masa 2)', 'Maret (Masa 3)', 'April (Masa 4)',
            'Mei (Masa 5)', 'Juni (Masa 6)', 'Juli (Masa 7)', 'Agustus (Masa 8)',
            'September (Masa 9)', 'Oktober (Masa 10)', 'November (Masa 11)', 'Desember (Masa 12)',
        ];

        const today = new Date();

        return {
            invoices: Array.isArray(dbInvoices) ? dbInvoices : [],
            masaBulanList,
            masaSelected: masaBulanList[today.getMonth()],
            tahunPembukuan: today.getFullYear(),

            formatSelected: 'excel',
            xmlJenis: 'bppu',

            open: {
                masa: false,
            },

            toggle(key) {
                const wasOpen = this.open[key];
                Object.keys(this.open).forEach((k) => (this.open[k] = false));
                this.open[key] = !wasOpen;
            },

            closeAll() {
                Object.keys(this.open).forEach((k) => (this.open[k] = false));
            },

            get masaLabelPendek() {
                return this.masaSelected.split(' (')[0];
            },

            incrementTahun() {
                this.tahunPembukuan++;
            },

            decrementTahun() {
                this.tahunPembukuan--;
            },

            // Ambil baris tagihan asli dari database yang cocok dengan masa & tahun pilihan
            get filteredRows() {
                return this.invoices.filter(
                    (row) => row.masaBulan === this.masaSelected && Number(row.tahun) === Number(this.tahunPembukuan)
                );
            },

            get bppuRows() {
                return this.filteredRows.filter((row) => !row.isBpnr);
            },

            get bpnrRows() {
                return this.filteredRows.filter((row) => Boolean(row.isBpnr));
            },

            selectXmlFormat() {
                this.formatSelected = 'xml';
                if (this.bppuRows.length === 0 && this.bpnrRows.length > 0) {
                    this.xmlJenis = 'bpnr';
                } else {
                    this.xmlJenis = 'bppu';
                }
            },

            unduhLaporan() {
                if (this.formatSelected === 'excel') {
                    this.downloadCsv();
                } else if (this.formatSelected === 'xml') {
                    this.downloadXml();
                } else {
                    this.bukaCetakPdf();
                }
            },

            downloadXml() {
                const targetRows = this.xmlJenis === 'bpnr' ? this.bpnrRows : this.bppuRows;
                const labelJenis = this.xmlJenis === 'bpnr' ? 'BPNR (PPh 26 / WPLN)' : 'BPPU (Unifikasi Dalam Negeri)';

                if (targetRows.length === 0) {
                    alert(`Tidak ada data tagihan ${labelJenis} pada Masa ${this.masaLabelPendek} ${this.tahunPembukuan}.`);
                    return;
                }

                const params = new URLSearchParams({
                    masa: String(this.masaSelected || ''),
                    tahun: String(this.tahunPembukuan || new Date().getFullYear()),
                    jenis: this.xmlJenis,
                });

                window.location.href = '/ekspor-laporan/xml?' + params.toString();
            },

            downloadCsv() {
                const rows = this.filteredRows;

                if (rows.length === 0) {
                    alert(`Tidak ada data tagihan pada Masa ${this.masaLabelPendek} ${this.tahunPembukuan}.`);
                    return;
                }

                const header = [
                    'No Invoice',
                    'Tanggal Invoice',
                    'Masa Pajak',
                    'Nama Pemotong',
                    'NPWP Pemotong',
                    'Nama Klien / Vendor',
                    'NPWP/TIN Klien',
                    'Jenis PPh',
                    'Kode Objek Pajak (KOP)',
                    'Nama Objek Pajak',
                    'Nilai Pokok Tagihan / DPP',
                    'Tarif PPN (%)',
                    'Nilai PPN (IDR)',
                    'Total Tagihan Bruto',
                    'Tarif PPh (%)',
                    'Nilai PPh (IDR)',
                    'Metode Pembayaran Pajak',
                    'Jumlah Bersih Ditransfer',
                    'Fasilitas Perpajakan',
                    'Status Pembayaran',
                ];

                const escapeCsv = (val) => {
                    const str = String(val ?? '-');
                    return `"${str.replace(/"/g, '""')}"`;
                };

                const lines = [header.map(escapeCsv).join(',')];

                rows.forEach((r) => {
                    const dpp = Number(r.dppRaw ?? 0);
                    const ppn = Number(r.ppnRaw ?? 0);
                    const totalBruto = Number(r.totalBrutoRaw ?? (dpp + ppn));
                    const tarifPph = r.tarifPph ?? r.tarifDisplay ?? 0;
                    const potongan = Number(r.potonganRaw ?? 0);
                    const bersih = Number(r.bersihRaw ?? 0);
                    const masaPajak = r.masaPajakLengkap ?? `${r.masaBulan || ''} ${r.tahun || ''}`.trim();

                    lines.push([
                        r.noInvoice ?? '-',
                        r.tanggalISO ?? '-',
                        masaPajak || '-',
                        r.namaPemotong ?? '-',
                        r.npwpPemotong ?? '-',
                        r.klien ?? '-',
                        r.npwp ?? '-',
                        r.jenisPphDisplay ?? '-',
                        r.kopCode ?? '-',
                        r.namaObjek ?? '-',
                        dpp,
                        r.tarifPpn ?? 0,
                        ppn,
                        totalBruto,
                        tarifPph,
                        potongan,
                        r.metodePembayaran ?? 'Potong dari Tagihan (Normal)',
                        bersih,
                        r.fasilitasPajak ?? 'Tanpa Fasilitas (Tarif Normal)',
                        r.status ?? '-',
                    ].map(escapeCsv).join(','));
                });

                const csvContent = '\ufeff' + lines.join('\r\n');
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);

                const filename = `Rekap-Tagihan-${this.masaLabelPendek}-${this.tahunPembukuan}.csv`;

                const link = document.createElement('a');
                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);
            },

            bukaCetakPdf() {
                const params = new URLSearchParams({
                    masa: String(this.masaSelected || ''),
                    tahun: String(this.tahunPembukuan || new Date().getFullYear()),
                });
                const url = '/ekspor-laporan/cetak?' + params.toString();

                const win = window.open(url, '_blank', 'noopener,noreferrer');
                if (!win) {
                    window.location.href = url;
                }
            },

        };
    });

});