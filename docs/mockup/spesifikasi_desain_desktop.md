# Spesifikasi Desain UI Desktop — TheRide (TawarJalan)

Dokumen ini melengkapi **BAB III Rancangan Antarmuka (UI)** pada Laporan Progress Minggu 1 dengan rancangan tampilan **Desktop & Laptop (`>= 960px`, acuan artboard `1440×900` dan `1280×800`)** yang selaras dengan mockup mobile `360px` di Figma.

---

## 1. Prinsip Adaptasi Mobile-First ke Desktop

Desain mobile (`360px`) menggunakan pola **peta di atas + bottom sheet di bawah**. Jika sekadar dilebarkan di layar laptop, *bottom sheet* akan terlalu lebar, melelahkan dibaca, dan menutupi peta. Karena itu, versi desktop mengadopsi pola **Split Workspace** tanpa mengubah identitas visual mobile:

1. **Identitas Visual Tetap Konsisten**: Palet krem hangat (`#F6F1E7`), hijau tosca tua (`#12756E`), jingga aksi (`#E4572E`), banner gelap (`#1D292B`), dan tipografi `Inter` dipertahankan 100%.
2. **Navigasi Global Desktop (`64px` Top Bar)**: Menu yang di mobile berada di header/bilah bawah dipindahkan ke bilah navigasi atas yang bersih dengan brand logo `TheRide`, tautan halaman sesuai peran, dan status akun.
3. **Bottom Sheet → Panel Samping (`420px–460px`)**: Seluruh form pemesanan, daftar pesanan driver, dan daftar tawaran ditempatkan di panel kartu kiri yang nyaman dipindai (`max-width: 460px`), sementara peta interaktif **Leaflet.js** mengisi sisa layar di sebelah kanan (`1fr`).
4. **Peta Simultan untuk Keputusan Lebih Cepat**: Pada halaman *Tawaran dari Driver*, layar desktop menampilkan daftar tawaran (kiri) dan peta posisi driver + titik jemput/tujuan (kanan) secara bersamaan, sehingga tombol **Lihat di peta** langsung menyorot marker driver tanpa berpindah halaman.

---

## 2. Token Desain & Tipografi

| Token | Nilai | Penggunaan |
|---|---|---|
| `--warna-latar` | `#F6F1E7` | Latar halaman utama, surface strip estimasi jarak/tarif |
| `--warna-permukaan` | `#FFFFFF` / `#FFFDF8` | Kartu, panel formulir, navbar atas |
| `--warna-trek` | `#EFE8DA` | Track segmented control (`Masuk \| Daftar`), kartu ringkas |
| `--warna-utama` | `#12756E` | Titik jemput (A), rute polyline, status aman/online, tombol sekunder outline, border kartu terpilih |
| `--warna-utama-lembut` | `#E8F3F1` | Latar pill jarak (`1,2 km dari kamu`), role terpilih, badge status |
| `--warna-aksi` | `#E4572E` | Tombol CTA utama (`Masuk`, `Cari Driver`, `Terima`, `Pilih driver`), pin tujuan (B), timer hitung mundur |
| `--warna-gelap` | `#1D292B` | Banner ringkasan tawaran aktif, ikon mobil driver di peta |
| `--warna-teks` | `#202625` | Judul dan teks utama |
| `--warna-teks-sekunder` | `#68716F` | Label sekunder, alamat, metadata |
| `--warna-garis` | `#E4DDD0` | Garis tepi kartu, navbar, dan pembatas halus |
| `--warna-bintang` | `#F4A224` | Ikon rating driver (`★ 4,8`) |

- **Tipografi**: `Inter, system-ui, -apple-system, "Segoe UI", sans-serif` dengan `font-variant-numeric: tabular-nums` untuk nominal rupiah, jarak, dan hitungan waktu.
- **Radius Sudut**: Panel utama `18px–20px`, kartu dalam `14px`, tombol/input `10px–12px`, pill/badge `999px`.

---

## 3. Breakpoint Responsif

| Breakpoint | Target Perangkat | Pola Layout |
|---|---|---|
| `< 768px` | Ponsel (`360px` acuan) | Peta di atas (`38–46vh`) + *bottom sheet* di bawah + navigasi ringkas / bilah bawah |
| `768px – 1023px` | Tablet / Laptop kecil | Navbar atas + grid 2 kolom proporsional (`360px` panel + `1fr` peta) atau tumpuk rapi |
| `>= 1024px` | Desktop (`1280×800`, `1440×900`) | Navbar atas `64px` + *Split Workspace* penuh (`430px–460px` panel kiri + `1fr` kanvas peta kanan) |

---

## 4. Rancangan Layar Desktop (Per Halaman)

### 4.1 Halaman 1 — Login & Daftar (`?m=akun&a=masuk` & `?m=akun&a=daftar`)
- **Layout**: *Centered Split-Screen* (`max-width: 1120px`, grid `1.1fr : 0.9fr`) di atas latar `#F6F1E7`.
- **Kolom Kiri (Identitas & Pratinjau Produk)**:
  - Logo `TheRide` (kotak `#12756E` dengan ikon rute kurva S dari titik hijau ke titik jingga) + wordmark.
  - Headline: *"Finding a ride anywhere never been easier"* (`38px–42px`, Bold).
  - Subjudul: *"Masuk untuk memesan mobil atau mulai menerima penumpang."*
  - Kartu ilustrasi mini rute & simulasi tawar-menawar (*"Tentukan harga sendiri · 3 driver merespons · Tanpa markup tersembunyi"*).
- **Kolom Kanan (Kartu Auth `#FFFFFF`)**:
  - Segmented tab `Masuk` | `Daftar`.
  - Mode **Masuk**: input `Email`, `Kata sandi` (dengan tombol `Lihat`), tautan `Lupa kata sandi?`, pemilih peran `Masuk sebagai` (`Penumpang` | `Driver`), tombol CTA `#E4572E` `Masuk`, dan tautan `Belum punya akun? Daftar sekarang`.
  - Mode **Daftar**: input `Nama lengkap`, `Email`, `Kata sandi`, pemilih `Daftar sebagai` (`Penumpang` | `Driver`). Jika `Driver` dipilih, muncul blok **Informasi Kendaraan** (`Merek`, `Model`, `Nomor Polisi`, `Warna`) dalam grid 2×2.

### 4.2 Halaman 2 — Pemesanan Penumpang (`?m=pesanan&a=buat`)
- **Top Bar**: Logo `TheRide` (kiri), nav `Pesan Perjalanan` (aktif) · `Riwayat` · `Profil` (tengah), chip nama pengguna + `Keluar` (kanan).
- **Panel Kiri (`430px`)**:
  - Judul `Pesan perjalanan` + instruksi singkat mode klik peta.
  - Kartu titik **Jemput** (dot `#12756E`, alamat, tombol `Ubah`) & **Tujuan** (dot `#E4572E`, alamat, tombol `Ubah`). Koordinat teknis tetap disinkronkan secara otomatis (dapat dibuka lewat toggle detail koordinat jika diperlukan).
  - Strip ringkasan `#F6F1E7`: kiri `Jarak & estimasi` (`8,4 km · ± 22 menit`), kanan `Tarif acuan` (`Rp 52.000`).
  - Kontrol tawar tarif: `Berikan tawaran untuk driver` dengan tombol `-`, kotak input berbingkai `#12756E` (`Rp 55.000`), dan tombol `+`.
  - Input `Catatan untuk driver (opsional)`.
  - Tombol CTA penuh `#E4572E` `Cari Driver`.
- **Kanvas Peta Kanan (`1fr`)**:
  - Peta Leaflet penuh tinggi ruang kerja (`border-radius: 18px`), marker pin `A` (`#12756E`) & `B` (`#E4572E`), garis rute `#12756E`, chip status mode pilih di kiri atas, kontrol zoom `+ / -` dan tombol pusatkan di kanan atas.

### 4.3 Halaman 3 — Peta Driver (`?m=peta&a=driver` / `?m=driver&a=beranda`)
- **Top Bar**: Logo `TheRide` + badge `Mode Driver`, sapaan `Halo, Pak Budi` + subjudul `Peta Pesanan`, serta pill switch **Online / Offline** (`#12756E`) di kanan bersama menu `Profil & Kendaraan` & `Keluar`.
- **Panel Kiri (`450px`)**:
  - Tab filter cepat: `Pesanan Sekitar (3)` | `Pesanan Aktif (1)`.
  - Strip kontrol lokasi: status GPS (`GPS Aktif` / `Manual di Peta`), tombol `Aktifkan GPS`, dan tombol `Pilih di Peta`.
  - **Daftar Kartu Pesanan**:
    - Kartu aktif/terpilih memiliki border `#12756E` (`1.5px`): nomor urut + nama penumpang (`1. Rina Ayu`), badge jarak (`1,2 km dari kamu`), rute (`Jl. Melati 5 → Bandara Utama`), jarak tempuh (`Jarak 24 km`), nilai `Tawaran penumpang` (`Rp 140.000`), serta tombol aksi sejajar: `Tawar Rp 155.000` (atau input nominal tawar kustom + tombol `Tawar`) dan `Terima` (`#E4572E`).
    - Kartu lainnya tampil ringkas di bawahnya dan dapat diklik untuk membuka detail & menyorot pin terkait di peta.
    - Tab `Pesanan Aktif` menampilkan perjalanan yang sudah berstatus `Driver dipilih` / `Dalam perjalanan` dengan tombol `Mulai Perjalanan` dan `Selesaikan Perjalanan`.
- **Kanvas Peta Kanan (`1fr`)**:
  - Marker mobil driver (lingkaran gelap `#202625`) di pusat dengan lingkaran radius putus-putus `3 km` (`#12756E`), marker bernomor `1`, `2`, `3` (`#E4572E`), dan chip mengambang kiri bawah `Radius 3 km · 3 pesanan`.

### 4.4 Halaman 4 — Tawaran dari Driver (`?m=tawaran&a=masuk`)
- **Panel Kiri (`460px`)**:
  - Header kembali (`←`) + judul `Tawaran dari Driver`.
  - **Banner Gelap Ringkasan (`#1D292B`)**: rute (`Jl. Merdeka No. 12 → Terminal Kota`), kolom kiri `Tawaranmu` (`Rp 55.000`), kolom kanan `Sisa waktu` (`01:48` berwarna `#E4572E`).
  - Bar info: `3 driver menanggapi` (kiri) dan pengurutan `Termurah dulu ↓` (kanan).
  - **Kartu Tawaran Driver**:
    - Avatar inisial (`B`, `H`, `A`), nama driver, rating & kendaraan (`★ 4,8 · Avanza putih`), nomor polisi (`L 4821 XA`).
    - Harga tawaran + estimasi waktu jemput (`Rp 55.000`, `jemput 4 menit`).
    - Dua tombol sejajar: `Lihat di peta` (outline `#12756E`, menyorot posisi driver di peta kanan) dan `Pilih driver` (solid `#E4572E`).
  - Tautan bawah `Batalkan pesanan` (`#E4572E`).
  - Saat status berubah ke `Driver dipilih` / `Dalam perjalanan`, panel menampilkan kartu driver terpilih beserta detail kendaraan, status perjalanan, dan live tracking posisi driver di peta kanan.
- **Kanvas Peta Kanan (`1fr`)**:
  - Menampilkan titik jemput `A`, titik tujuan `B`, rute perjalanan, dan pin posisi driver yang mengirim tawaran lengkap dengan label harga (`Rp 55rb`, `Rp 58rb`, `Rp 60rb`).

### 4.5 Halaman Pendukung — Riwayat Pesanan & Profil
- **Riwayat Pesanan (`?m=pesanan&a=riwayat`)**: Kontainer terpusat (`max-width: 1080px`) dengan filter status (`Semua`, `Aktif`, `Selesai`, `Dibatalkan`) dan grid kartu 2 kolom di desktop untuk membaca rute, tarif, tanggal, serta tautan cepat `Lihat tawaran` / `Batalkan`.
- **Profil & Kendaraan (`?m=akun&a=profil`)**: Layout 2 kolom (`max-width: 960px`) berisi ringkasan akun (kiri) dan informasi kendaraan / ubah profil (kanan).

---

## 5. Pemetaan Implementasi ke Struktur Kode PHP

Saat desain desktop ini disetujui untuk diterapkan ke kode aplikasi:
1. **`templates/`**: Buat `kepala.php` (top navbar desktop + header mobile), `kaki.php`, dan `bilah_bawah.php` (bottom nav khusus layar `< 768px`) sesuai BAB II.
2. **`public/assets/css/`**: Perbarui `dasar.css`, `komponen.css`, dan `peta.css` dengan token desain di atas serta media query desktop split workspace (`>= 1024px`).
3. **`modules/*/views/`**: Rapikan `hal_masuk.php`, `hal_daftar.php`, `hal_pesan.php`, `hal_peta_driver.php`, `hal_tawaran_masuk.php`, `hal_riwayat.php`, dan `hal_profil.php` agar menggunakan `templates/` dan kelas komponen baru tanpa merusak kontrak API/form (`name`, `_csrf`, ID JS `window.TAWARJALAN`).
