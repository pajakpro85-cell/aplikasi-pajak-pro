document.addEventListener('alpine:init', () => {
    const formatIDR = (val) => 'IDR ' + Number(val || 0).toLocaleString('id-ID');

    const getDpp = (inv) => Number(inv.nilai_dpp ?? inv.dpp ?? 0);
    const getPph = (inv) => Number(inv.nilai_pph ?? inv.potongan_pph ?? 0);

    const getTaxObject = (inv) => inv.tax_object || inv.taxObject || {};
    const getTaxCluster = (inv) => {
        const obj = getTaxObject(inv);
        return obj.tax_cluster || obj.taxCluster || inv.tax_cluster || inv.taxCluster || {};
    };

    const getKodeObjek = (inv) => {
        const obj = getTaxObject(inv);
        return inv.kode_objek || obj.kode_objek || '-';
    };

    const getNamaObjek = (inv) => {
        const obj = getTaxObject(inv);
        return obj.nama_objek || obj.deskripsi || inv.keterangan_pekerjaan || '-';
    };

    const getPpn = (inv) => {
        const dpp = getDpp(inv);
        const val = String(inv.perlakuan_ppn || '').toLowerCase().trim();
        if (val === 'ppn_11' || val.includes('11')) return Math.round(dpp * 0.11);
        if (val === 'ppn_12' || val.includes('12')) return Math.round(dpp * 0.12);
        return 0;
    };

    const getTotalTagihan = (inv) => getDpp(inv) + getPpn(inv);
    const getTransferBersih = (inv) => getTotalTagihan(inv) - getPph(inv);

    const getTahun = (inv) => {
        if (inv.tahun_pajak) return parseInt(inv.tahun_pajak, 10);
        const tgl = inv.tanggal_invoice || inv.created_at || '';
        const y = parseInt(String(tgl).slice(0, 4), 10);
        return isNaN(y) ? new Date().getFullYear() : y;
    };

    const getMasaLabel = (inv) => {
        const months = [
            'Januari (Masa 1)', 'Februari (Masa 2)', 'Maret (Masa 3)', 'April (Masa 4)',
            'Mei (Masa 5)', 'Juni (Masa 6)', 'Juli (Masa 7)', 'Agustus (Masa 8)',
            'September (Masa 9)', 'Oktober (Masa 10)', 'November (Masa 11)', 'Desember (Masa 12)',
        ];
        if (inv.masa_pajak !== undefined && inv.masa_pajak !== null && inv.masa_pajak !== '') {
            const raw = String(inv.masa_pajak).trim();
            if (/^([1-9]|1[0-2])$/.test(raw)) {
                return months[parseInt(raw, 10) - 1];
            }
            const numMatch = raw.match(/\b([1-9]|1[0-2])\b/);
            if (numMatch) return months[parseInt(numMatch[1], 10) - 1] || raw;
            return raw;
        }
        const tgl = inv.tanggal_invoice || '';
        const m = parseInt(String(tgl).slice(5, 7), 10);
        return m >= 1 && m <= 12 ? months[m - 1] : months[new Date().getMonth()];
    };

    const getKlasterCode = (inv) => {
        const cluster = getTaxCluster(inv);
        const kodeObjek = String(getKodeObjek(inv));
        const raw = String(
            cluster.nama_cluster ||
            inv.klaster_pph ||
            inv.jenis_pph ||
            ''
        ).toLowerCase();

        if (raw.includes('26') || kodeObjek.startsWith('27-')) return '26';
        if (raw.includes('4(2)') || raw.includes('4 ayat') || raw.includes('final') || kodeObjek.startsWith('28-')) return '4(2)';
        if (raw.includes('22') || kodeObjek.startsWith('22-')) return '22';
        if (raw.includes('15') || kodeObjek.startsWith('25-')) return '15';
        if (raw.includes('23') || kodeObjek.startsWith('24-')) return '23';
        return '23';
    };

    const getKlasterDisplay = (invOrCode) => {
        if (typeof invOrCode === 'object' && invOrCode !== null) {
            const cluster = getTaxCluster(invOrCode);
            if (cluster.nama_cluster) return cluster.nama_cluster;
            invOrCode = getKlasterCode(invOrCode);
        }
        const map = {
            '23': 'PPh Pasal 23',
            '4(2)': 'PPh Pasal 4 ayat (2)',
            '22': 'PPh Pasal 22',
            '15': 'PPh Pasal 15',
            '26': 'PPh Pasal 26',
        };
        return map[invOrCode] || `PPh Pasal ${invOrCode}`;
    };

    const REKAP_FILTER_KEY = 'taxcalc_rekap_filter_v1';

    const loadSavedRekapFilter = () => {
        try {
            const raw = localStorage.getItem(REKAP_FILTER_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (_) {
            return null;
        }
    };

    const saveRekapFilter = (masaSelected, tahunSelected) => {
        try {
            localStorage.setItem(
                REKAP_FILTER_KEY,
                JSON.stringify({ masaSelected, tahunSelected })
            );
        } catch (_) {}
    };

    // 1. TAB OBJEK PAJAK (MASA)
    Alpine.data('rekapObjekPajakPage', (invoices = []) => {
        const bulanPendekList = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        const now = new Date();
        const currentMasa = `${bulanPendekList[now.getMonth()]} (Masa ${now.getMonth() + 1})`;
        const currentYear = now.getFullYear();
        const maxYear = Math.max(currentYear, 2027);
        const dynamicYears = [];
        for (let y = maxYear; y >= 2024; y--) {
            dynamicYears.push(y);
        }

        return {
            invoices,
            masaBulanList: [
                'Januari (Masa 1)', 'Februari (Masa 2)', 'Maret (Masa 3)', 'April (Masa 4)',
                'Mei (Masa 5)', 'Juni (Masa 6)', 'Juli (Masa 7)', 'Agustus (Masa 8)',
                'September (Masa 9)', 'Oktober (Masa 10)', 'November (Masa 11)', 'Desember (Masa 12)',
            ],
            tahunList: dynamicYears,
            masaSelected: currentMasa,
            tahunSelected: currentYear,
            open: { masa: false, tahun: false },

            init() {
                this.masaSelected = currentMasa;
                this.tahunSelected = currentYear;
                saveRekapFilter(this.masaSelected, this.tahunSelected);

                this.$watch('masaSelected', (val) => saveRekapFilter(val, this.tahunSelected));
                this.$watch('tahunSelected', (val) => saveRekapFilter(this.masaSelected, Number(val)));
            },

        toggle(key) {
            const next = !this.open[key];
            this.open.masa = false;
            this.open.tahun = false;
            this.open[key] = next;
        },
        closeAll() {
            this.open.masa = false;
            this.open.tahun = false;
        },

        get masaLabelPendek() {
            return String(this.masaSelected || '').split(' (')[0];
        },

        get filteredInvoices() {
            return (this.invoices || []).filter((inv) => {
                return getMasaLabel(inv) === this.masaSelected && getTahun(inv) === Number(this.tahunSelected);
            });
        },

        get totalPotonganPPh() {
            const sum = this.filteredInvoices.reduce((acc, inv) => acc + getPph(inv), 0);
            return formatIDR(sum);
        },

        get totalTagihanPokok() {
            const sum = this.filteredInvoices.reduce((acc, inv) => acc + getDpp(inv), 0);
            return formatIDR(sum);
        },

        get totalTransferBersih() {
            const sum = this.filteredInvoices.reduce((acc, inv) => acc + getTransferBersih(inv), 0);
            return formatIDR(sum);
        },

        get jumlahKlienVendor() {
            const set = new Set();
            this.filteredInvoices.forEach((inv) => {
                const nama = inv.vendor?.nama_vendor || inv.vendor?.nama || inv.nama_klien;
                if (nama) set.add(nama);
            });
            return set.size;
        },

        get kopRows() {
            const groups = {};
            this.filteredInvoices.forEach((inv) => {
                const kode = getKodeObjek(inv);
                if (!groups[kode]) {
                    groups[kode] = {
                        kode,
                        desk: getNamaObjek(inv),
                        klaster: getKlasterDisplay(inv),
                        jumlahTagihan: 0,
                        dppSum: 0,
                        ppnSum: 0,
                        totalSum: 0,
                        pphSum: 0,
                        bersihSum: 0,
                    };
                }
                groups[kode].jumlahTagihan += 1;
                groups[kode].dppSum += getDpp(inv);
                groups[kode].ppnSum += getPpn(inv);
                groups[kode].totalSum += getTotalTagihan(inv);
                groups[kode].pphSum += getPph(inv);
                groups[kode].bersihSum += getTransferBersih(inv);
            });

            return Object.values(groups).map((g) => ({
                kode: g.kode,
                desk: g.desk,
                klaster: g.klaster,
                jumlahTagihan: g.jumlahTagihan,
                nilaiDPP: formatIDR(g.dppSum),
                potonganPPh: formatIDR(g.pphSum),
                transferBersih: formatIDR(g.bersihSum),
            }));
        },
        };
    });

    // 2. TAB KLASTER PPH
    Alpine.data('rekapKlasterPphPage', (invoices = []) => {
        const saved = loadSavedRekapFilter();
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        const now = new Date();
        const defaultMasa = `${months[now.getMonth()]} (Masa ${now.getMonth() + 1})`;

        return {
            invoices,
            masaSelected: saved?.masaSelected || defaultMasa,
            tahunSelected: saved?.tahunSelected ? Number(saved.tahunSelected) : now.getFullYear(),

            masterKlaster: [
                { code: '23', jenis: 'PPh Pasal 23', regulasi: 'UU PPh Pasal 23 / PMK-141/2015' },
                { code: '4(2)', jenis: 'PPh Pasal 4 ayat (2)', regulasi: 'UU PPh Pasal 4 ayat (2) Final' },
                { code: '22', jenis: 'PPh Pasal 22', regulasi: 'UU PPh Pasal 22 / PMK-34/2017' },
                { code: '15', jenis: 'PPh Pasal 15', regulasi: 'UU PPh Pasal 15 Norma Khusus' },
                { code: '26', jenis: 'PPh Pasal 26', regulasi: 'UU PPh Pasal 26 / P3B Tax Treaty' },
            ],

            get periodeLabel() {
                const now = new Date();
                const fallbackBulan = months[now.getMonth()];
                const bulanPendek = String(this.masaSelected || '').split(' (')[0] || fallbackBulan;
                return `${bulanPendek} ${this.tahunSelected}`;
            },

            get filteredByPeriode() {
                return (this.invoices || []).filter((inv) => {
                    return (
                        getMasaLabel(inv) === this.masaSelected &&
                        getTahun(inv) === Number(this.tahunSelected)
                    );
                });
            },

            get klasterRows() {
                const agg = {};
                this.masterKlaster.forEach((m) => {
                    agg[m.code] = {
                        code: m.code,
                        jenis: m.jenis,
                        regulasi: m.regulasi,
                        jumlah: 0,
                        dpp: 0,
                        ppn: 0,
                        total: 0,
                        potongan: 0,
                        bersih: 0,
                    };
                });

                this.filteredByPeriode.forEach((inv) => {
                    const code = getKlasterCode(inv);
                    if (!agg[code]) return;

                    const cluster = getTaxCluster(inv);
                    if (cluster.nama_cluster) agg[code].jenis = cluster.nama_cluster;
                    if (cluster.dasar_regulasi) agg[code].regulasi = cluster.dasar_regulasi;

                    agg[code].jumlah += 1;
                    agg[code].dpp += getDpp(inv);
                    agg[code].ppn += getPpn(inv);
                    agg[code].total += getTotalTagihan(inv);
                    agg[code].potongan += getPph(inv);
                    agg[code].bersih += getTransferBersih(inv);
                });

                return Object.values(agg).map((r) => ({
                    code: r.code,
                    jenis: r.jenis,
                    regulasi: r.regulasi,
                    jumlah: r.jumlah,
                    dpp: formatIDR(r.dpp),
                    potongan: formatIDR(r.potongan),
                    bersih: formatIDR(r.bersih),
                }));
            },
        };
    });

    // 3. TAB LAWAN TRANSAKSI / KLIEN (YTD)
    Alpine.data('rekapLawanTransaksiPage', (invoices = []) => {
        const saved = loadSavedRekapFilter();
        const bulanPendekList = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        const now = new Date();
        const currentMasa = `${bulanPendekList[now.getMonth()]} (Masa ${now.getMonth() + 1})`;
        const currentYear = now.getFullYear();
        const maxYear = Math.max(currentYear, 2027);
        const dynamicYears = [];
        for (let y = maxYear; y >= 2024; y--) {
            dynamicYears.push(y);
        }

        return {
            invoices,
            tahunList: dynamicYears,
            tahunSelected: saved?.tahunSelected ? Number(saved.tahunSelected) : currentYear,
            open: { tahun: false },

            init() {
                this.$watch('tahunSelected', (val) => {
                    const current = loadSavedRekapFilter() || {};
                    saveRekapFilter(current.masaSelected || currentMasa, Number(val));
                });
            },

            toggle(key) {
                this.open[key] = !this.open[key];
            },
            closeAll() {
                this.open.tahun = false;
            },

            get klienRows() {
                const groups = {};
                (this.invoices || [])
                    .filter((inv) => getTahun(inv) === Number(this.tahunSelected))
                    .forEach((inv) => {
                        const vendor = inv.vendor || {};
                        const nama = vendor.nama_vendor || vendor.nama || inv.nama_klien || 'Klien Umum';
                        const rawKat = String(
                            vendor.kategori_wp || vendor.jenis_wp || vendor.kategori || inv.kategori_wp || ''
                        ).toLowerCase();

                        const isWpln = rawKat.includes('wpln') || rawKat.includes('luar negeri') || getKlasterCode(inv) === '26';
                        const kategori = isWpln
                            ? 'Wajib Pajak Luar Negeri (WPLN)'
                            : (rawKat.includes('pribadi') || rawKat.includes('op') ? 'Orang Pribadi' : 'Badan');

                        const npwp = isWpln
                            ? (vendor.tax_id_luar_negeri || vendor.tin || vendor.npwp || inv.npwp_klien || '-')
                            : (vendor.npwp || inv.npwp_klien || '-');

                        const negara = isWpln ? (vendor.negara_domisili || inv.negara_domisili || '') : '';
                        const klasterLabel = getKlasterDisplay(inv);
                        const key = `${nama}__${npwp}__${klasterLabel}`;

                        if (!groups[key]) {
                            groups[key] = {
                                nama,
                                npwp,
                                negara,
                                kategori,
                                klaster: klasterLabel,
                                jumlahTagihan: 0,
                                dpp: 0,
                                ppn: 0,
                                total: 0,
                                potongan: 0,
                                bersih: 0,
                            };
                        }
                        groups[key].jumlahTagihan += 1;
                        groups[key].dpp += getDpp(inv);
                        groups[key].ppn += getPpn(inv);
                        groups[key].total += getTotalTagihan(inv);
                        groups[key].potongan += getPph(inv);
                        groups[key].bersih += getTransferBersih(inv);
                    });

                return Object.values(groups).map((g) => ({
                    nama: g.nama,
                    npwp: g.npwp,
                    negara: g.negara,
                    kategori: g.kategori,
                    klaster: g.klaster,
                    jumlahTagihan: g.jumlahTagihan,
                    nilaiDPP: formatIDR(g.dpp),
                    totalTagihan: formatIDR(g.total),
                    potonganPPh: formatIDR(g.potongan),
                    bersihDitransfer: formatIDR(g.bersih),
                }));
            },
        };
    });
});