// Penentuan gerbang masuk kawasan (kampus, mal, stasiun, rumah sakit, perumahan, dll.).
//
// Masalah: kalau titik tujuan ada di dalam kawasan, rute "jalan terdekat" bisa lewat jalan belakang
// yang tidak punya pintu masuk. Solusi:
//   1. Cek di OpenStreetMap (Overpass API) apakah titik berada di dalam sebuah kawasan.
//   2. Ambil gerbang kendaraan yang terbuka (barrier=gate/lift_gate dsb. tanpa access=no/private).
//      Kalau tidak ada data gerbang, pakai titik tempat jalan umum memotong batas kawasan.
//   3. Pilih gerbang dengan total waktu tempuh terkecil (tabel durasi OSRM):
//      titik lawan -> gerbang -> titik di dalam kawasan.
//   4. Rute dipaksa melewati gerbang itu (waypoint).
(function () {
    'use strict';

    const TJ = (window.TawarJalan = window.TawarJalan || {});
    // Server Overpass publik sering penuh; semua ditanya bersamaan dan jawaban pertama yang berhasil dipakai.
    const OVERPASS = [
        'https://overpass-api.de/api/interpreter',
        'https://maps.mail.ru/osm/tools/overpass/api/interpreter',
        'https://overpass.private.coffee/api/interpreter',
        'https://overpass.kumi.systems/api/interpreter',
    ];
    const UMUR_CACHE_MS = 30 * 24 * 60 * 60 * 1000; // 30 hari
    const OSRM = 'https://router.project-osrm.org';
    const MAKS_KANDIDAT = 8;
    const cache = new Map();

    // Jenis kawasan yang biasanya punya gerbang/pintu masuk tertentu.
    const KUNCI = '^(amenity|shop|leisure|tourism|railway|aeroway|landuse|public_transport|building)$';
    const NILAI = '^(university|college|school|kindergarten|hospital|clinic|marketplace|place_of_worship|bus_station|townhall|'
        + 'mall|department_store|park|stadium|sports_centre|zoo|theme_park|attraction|station|aerodrome|education|retail|'
        + 'commercial|residential)$';
    const GERBANG = '^(gate|lift_gate|swing_gate|sliding_gate|entrance|toll_booth|border_control)$';
    const JALAN = '^(motorway|trunk|primary|secondary|tertiary|unclassified|residential|living_street|service|road)(_link)?$';

    const NAMA_JENIS = {
        university: 'kampus', college: 'kampus', school: 'sekolah', kindergarten: 'sekolah', education: 'kawasan pendidikan',
        hospital: 'rumah sakit', clinic: 'klinik', marketplace: 'pasar', place_of_worship: 'tempat ibadah',
        bus_station: 'terminal', station: 'stasiun', aerodrome: 'bandara', mall: 'mal', department_store: 'pusat belanja',
        retail: 'kawasan belanja', commercial: 'kawasan komersial', park: 'taman', stadium: 'stadion',
        sports_centre: 'gelanggang olahraga', zoo: 'kebun binatang', theme_park: 'taman hiburan', attraction: 'objek wisata',
        townhall: 'kantor pemerintahan', residential: 'perumahan',
    };

    function jarakM(a, b) {
        const R = 6371000, rad = (d) => d * Math.PI / 180;
        const dLat = rad(b[0] - a[0]), dLng = rad(b[1] - a[1]);
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(h));
    }

    function tunggu(ms) { return new Promise((ok) => setTimeout(ok, ms)); }

    /** Kirim query ke semua server sekaligus; ambil jawaban sukses pertama. Diulang dengan jeda bertambah. */
    async function overpass(query) {
        for (let percobaan = 0; percobaan < 3; percobaan++) {
            const pengendali = OVERPASS.map(() => new AbortController());
            const batas = setTimeout(() => pengendali.forEach((c) => c.abort()), 25000);
            try {
                const hasil = await Promise.any(OVERPASS.map(async (url, i) => {
                    const res = await fetch(url, { method: 'POST', body: 'data=' + encodeURIComponent(query), signal: pengendali[i].signal });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const json = await res.json();
                    if (!json || !Array.isArray(json.elements)) throw new Error('jawaban tidak valid');
                    return json;
                }));
                pengendali.forEach((c) => c.abort());
                return hasil;
            } catch (e) {
                /* semua server gagal; tunggu lalu coba lagi */
            } finally {
                clearTimeout(batas);
            }
            await tunggu(1500 * (percobaan + 1) * (percobaan + 1));
        }
        return null;
    }

    function bacaCache(kunci) {
        if (cache.has(kunci)) return cache.get(kunci);
        try {
            const simpan = JSON.parse(localStorage.getItem('tj_kawasan2_' + kunci) || 'null');
            if (simpan && Date.now() - simpan.waktu < UMUR_CACHE_MS) {
                cache.set(kunci, simpan.data);
                return simpan.data;
            }
        } catch (e) { /* localStorage bisa tidak tersedia */ }
        return undefined;
    }

    function tulisCache(kunci, data) {
        cache.set(kunci, data);
        try { localStorage.setItem('tj_kawasan2_' + kunci, JSON.stringify({ waktu: Date.now(), data: data })); } catch (e) { /* abaikan */ }
    }

    /** Titik potong dua segmen (lat/lng diperlakukan datar; cukup untuk jarak ratusan meter). */
    function potong(p1, p2, p3, p4) {
        const d = (p2[1] - p1[1]) * (p4[0] - p3[0]) - (p2[0] - p1[0]) * (p4[1] - p3[1]);
        if (Math.abs(d) < 1e-14) return null;
        const t = ((p3[1] - p1[1]) * (p4[0] - p3[0]) - (p3[0] - p1[0]) * (p4[1] - p3[1])) / d;
        const u = ((p3[1] - p1[1]) * (p2[0] - p1[0]) - (p3[0] - p1[0]) * (p2[1] - p1[1])) / d;
        if (t < 0 || t > 1 || u < 0 || u > 1) return null;
        return [p1[0] + t * (p2[0] - p1[0]), p1[1] + t * (p2[1] - p1[1])];
    }

    function garisBatas(el) {
        // way: satu garis; relation: kumpulan garis anggota "outer"
        if (el.geometry) return [el.geometry.map((g) => [g.lat, g.lon])];
        return (el.members || []).filter((m) => m.geometry && m.role !== 'inner').map((m) => m.geometry.map((g) => [g.lat, g.lon]));
    }

    function luasKasar(el) {
        const b = el.bounds;
        return b ? Math.abs((b.maxlat - b.minlat) * (b.maxlon - b.minlon)) : Infinity;
    }

    function jenisKawasan(tags) {
        for (const k of ['amenity', 'shop', 'leisure', 'tourism', 'railway', 'aeroway', 'public_transport', 'landuse', 'building']) {
            if (tags[k] && NAMA_JENIS[tags[k]]) return NAMA_JENIS[tags[k]];
        }
        return 'kawasan';
    }

    /**
     * Cari kawasan yang memuat titik beserta kandidat gerbangnya.
     * @returns {Promise<null|{nama:string, jenis:string, kandidat:Array<{titik:number[], nama:string, sumber:string}>}>}
     */
    async function cariKawasan(titik) {
        const kunciCache = titik[0].toFixed(4) + ',' + titik[1].toFixed(4);
        const tersimpan = bacaCache(kunciCache);
        if (tersimpan !== undefined) return tersimpan;

        const [lat, lon] = titik;
        const q = `[out:json][timeout:15];
is_in(${lat},${lon})->.a;
(way(pivot.a)[~"${KUNCI}"~"${NILAI}"];relation(pivot.a)[~"${KUNCI}"~"${NILAI}"];)->.k;
.k out tags geom;
.k map_to_area->.ka;
node(area.ka)[barrier~"${GERBANG}"];
out body;
way(around.k:30)[highway~"${JALAN}"];
out tags geom;`;
        const data = await overpass(q);
        if (!data) return null; // server tidak bisa dihubungi: jangan disimpan, coba lagi lain kali

        const kawasanSemua = data.elements.filter((e) => (e.type === 'way' || e.type === 'relation') && !e.tags.highway);
        // Perumahan/area tanpa nama terlalu umum (seluruh kelurahan), abaikan.
        const kawasanLayak = kawasanSemua.filter((e) => !(['residential', 'commercial', 'retail'].includes(e.tags.landuse) && !e.tags.name)
            && !(e.tags.building && !e.tags.name));
        if (!kawasanLayak.length) { tulisCache(kunciCache, null); return null; }
        // Pakai pagar terluar: fakultas di dalam kampus, sekolah di dalam perumahan, dst.
        // tetap harus masuk lewat gerbang kawasan paling luar. Kawasan bernama lebih diutamakan.
        const kawasan = kawasanLayak.sort((a, b) => (b.tags.name ? 1 : 0) - (a.tags.name ? 1 : 0) || luasKasar(b) - luasKasar(a))[0];
        const batas = garisBatas(kawasan);
        const perumahan = kawasan.tags.landuse === 'residential';

        // 1) Gerbang yang tercatat dan terbuka untuk kendaraan
        const tertutup = /^(no|private|customers|delivery|emergency)$/;
        const kandidat = [];
        data.elements.filter((e) => e.type === 'node').forEach((n) => {
            const t = n.tags || {};
            if (tertutup.test(t.access || '') || tertutup.test(t.motor_vehicle || '') || tertutup.test(t.vehicle || '')) return;
            if (t.foot === 'designated' && !t.motor_vehicle && t.barrier === 'entrance') return; // pintu pejalan kaki saja
            kandidat.push({ titik: [n.lat, n.lon], nama: t.name || '', sumber: 'gerbang', utama: t.entrance === 'main' || /utama|main/i.test(t.name || '') });
        });

        // 2) Kalau tidak ada data gerbang: titik tempat jalan umum memotong batas kawasan
        if (!kandidat.length && !perumahan) {
            data.elements.filter((e) => e.type === 'way' && e.tags.highway && e.geometry).forEach((w) => {
                if (tertutup.test(w.tags.access || '') || tertutup.test(w.tags.motor_vehicle || '')) return;
                const g = w.geometry.map((p) => [p.lat, p.lon]);
                for (let i = 0; i < g.length - 1; i++) {
                    for (const garis of batas) {
                        for (let j = 0; j < garis.length - 1; j++) {
                            const x = potong(g[i], g[i + 1], garis[j], garis[j + 1]);
                            if (x) kandidat.push({ titik: x, nama: '', sumber: 'jalan', jalan: w.tags.name || '' });
                        }
                    }
                }
            });
        }

        // Gabungkan titik yang berdekatan (< 35 m), beri nama jalan terdekat
        const jalanBernama = data.elements.filter((e) => e.type === 'way' && e.tags.highway && e.tags.name && e.tags.highway !== 'service' && e.geometry);
        const unik = [];
        kandidat.forEach((k) => {
            if (unik.some((u) => jarakM(u.titik, k.titik) < 35)) return;
            if (!k.jalan) {
                let terdekat = null, min = 80;
                jalanBernama.forEach((w) => w.geometry.forEach((p) => {
                    const d = jarakM(k.titik, [p.lat, p.lon]);
                    if (d < min) { min = d; terdekat = w.tags.name; }
                }));
                k.jalan = terdekat || '';
            }
            unik.push(k);
        });

        const hasil = unik.length ? {
            nama: kawasan.tags.name || '',
            jenis: jenisKawasan(kawasan.tags),
            kandidat: unik,
        } : null;
        tulisCache(kunciCache, hasil);
        return hasil;
    }

    /** Tabel durasi (detik) & jarak (meter) OSRM. */
    async function tabelDurasi(sumber, tujuan) {
        const semua = sumber.concat(tujuan);
        const koor = semua.map((p) => p[1].toFixed(6) + ',' + p[0].toFixed(6)).join(';');
        const iSumber = sumber.map((_, i) => i).join(';');
        const iTujuan = tujuan.map((_, i) => i + sumber.length).join(';');
        try {
            const res = await fetch(`${OSRM}/table/v1/driving/${koor}?sources=${iSumber}&destinations=${iTujuan}&annotations=duration,distance`);
            const d = await res.json();
            return d.code === 'Ok' ? { durasi: d.durations, jarak: d.distances } : null;
        } catch (e) { return null; }
    }

    /**
     * Tentukan gerbang terbaik untuk sebuah titik.
     * @param titik     titik yang dipilih pengguna (bisa di dalam kawasan)
     * @param lawan     titik di ujung lain perjalanan
     * @param arah      'tujuan' (lawan -> gerbang -> titik) atau 'jemput' (titik -> gerbang -> lawan)
     * @returns {Promise<null|{gerbang:number[], kawasan:string, jenis:string, keterangan:string}>}
     */
    TJ.pilihGerbang = async function (titik, lawan, arah) {
        const kawasan = await cariKawasan(titik);
        if (!kawasan) return null;

        // Batasi kandidat: yang paling dekat ke titik lawan (garis lurus) + gerbang utama
        const kandidat = kawasan.kandidat
            .slice()
            .sort((a, b) => (jarakM(a.titik, lawan) - (a.utama ? 300 : 0)) - (jarakM(b.titik, lawan) - (b.utama ? 300 : 0)))
            .slice(0, MAKS_KANDIDAT);
        const titikK = kandidat.map((k) => k.titik);

        let luar, dalam;
        if (arah === 'tujuan') {
            luar = await tabelDurasi([lawan], titikK);          // lawan -> gerbang
            dalam = await tabelDurasi(titikK, [titik]);         // gerbang -> titik di dalam
        } else {
            dalam = await tabelDurasi([titik], titikK);         // titik di dalam -> gerbang
            luar = await tabelDurasi(titikK, [lawan]);          // gerbang -> lawan
        }

        let terbaik = null, skorMin = Infinity;
        kandidat.forEach((k, i) => {
            const dLuar = luar ? (arah === 'tujuan' ? luar.durasi[0][i] : luar.durasi[i][0]) : jarakM(k.titik, lawan) / 8;
            if (dLuar === null || dLuar === undefined) return;
            const lurus = jarakM(k.titik, titik);
            let durDalam = dalam ? (arah === 'tujuan' ? dalam.durasi[i][0] : dalam.durasi[0][i]) : null;
            let jarDalam = dalam ? (arah === 'tujuan' ? dalam.jarak[i][0] : dalam.jarak[0][i]) : null;
            // Kalau dari gerbang ke titik kendaraan harus memutar keluar lagi (jalan di dalam kawasan tidak
            // tersambung), driver berhenti di gerbang dan sisanya jalan kaki (dihitung lebih "mahal").
            const jalanKaki = durDalam === null || durDalam === undefined || jarDalam > lurus * 2 + 150;
            const biayaDalam = jalanKaki ? lurus * 1.25 / 1.3 * 1.5 : durDalam;
            const skor = dLuar + biayaDalam - (k.utama ? 30 : 0);
            if (skor < skorMin) { skorMin = skor; terbaik = Object.assign({}, k, { jalanKaki: jalanKaki, jalanKakiM: Math.round(lurus * 1.25) }); }
        });
        if (!terbaik) return null;

        const namaKawasan = kawasan.nama || kawasan.jenis;
        const namaGerbang = terbaik.nama ? terbaik.nama : (terbaik.sumber === 'gerbang' ? 'gerbang masuk' : 'pintu masuk');
        const dariJalan = terbaik.jalan ? ' dari ' + terbaik.jalan : '';
        return {
            gerbang: terbaik.titik,
            kawasan: namaKawasan,
            jenis: kawasan.jenis,
            jalanKaki: terbaik.jalanKaki,
            keterangan: (arah === 'tujuan' ? 'Masuk ' : 'Keluar ') + namaKawasan + ' lewat ' + namaGerbang + dariJalan
                + (terbaik.jalanKaki ? (arah === 'tujuan' ? ', lalu jalan kaki ± ' : ' (jalan kaki ± ') + terbaik.jalanKakiM + ' m' + (arah === 'tujuan' ? '' : ' ke gerbang)') : ''),
        };
    };

    TJ._cariKawasan = cariKawasan; // untuk pengujian
})();
