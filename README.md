## Catatan artisan serve dan composer run dev
Modul ini cukup memakai php artisan serve karena kita tidak mengkompilasi file CSS/JS dengan Vite, melainkan memanggil CSS/gambar secara langsung dan mengambil Bootstrap dari CDN.

## Versi Tools
- PHP: 8.5.12
- Composer: 2.10.3
- Laravel Installer: 5.32.0

## jawaban langkah 4
Karena perintah migrate:fresh selalu menghapus bersih (drop) semua tabel yang ada terlebih dahulu, lalu membuat ulang tabelnya dari awal, baru kemudian --seed mengisinya kembali dengan data. Jadi, datanya akan selalu kembali ke posisi 3 promotor dan 5 konser, tidak akan pernah berlipat ganda.

## jawaban Latihan debugging(Modul MVC, Migration dan CRUD)

1. Koneksi ditolak: Kemungkinan pertama adalah layanan MySQL di aplikasi XAMPP belum dinyalakan. Kemungkinan kedua adalah pengaturan koneksi di file .env (seperti DB_PORT, DB_HOST, atau DB_DATABASE) salah atau tidak sesuai. Cara memeriksanya adalah dengan memastikan modul MySQL di XAMPP sudah berwarna hijau, dan mengecek kembali kecocokan isi file .env dengan pengaturan database di phpMyAdmin.

2. Model belum punya $fillable: Error ini muncul karena Laravel memiliki sistem perlindungan bawaan terhadap celah keamanan mass assignment. Cara memperbaikinya adalah dengan menambahkan properti protected $fillable = ['kolom1', 'kolom2']; di dalam file Model. Jika $fillable sudah dideklarasikan tetapi kolom 'tanggal' tidak ikut ditulis, Laravel akan membuang isian tanggal tersebut secara diam-diam sehingga datanya tidak akan tersimpan ke database

3. 419 Page Expired: Form tersebut kehilangan arahan token pengaman @csrf

4. 405 Method Not Allowed: Form tersebut kehilangan arahan @method('PUT'). Arahan ini wajib ditambahkan karena form HTML biasa hanya mengenali metode GET dan POST

## Jawaban pertanyaan Seeder
Mengapa data tidak bertambah migrate:fresh --seed dijalankan dua kali? Karena perintah migrate:fresh selalu menghapus seluruh tabel berserta datanya terlebih dahulu sebelum membuat ulang dan menjalankan seeder, sehingga data selalu kembali ke kondisi awal dan tidak menumpuk

## Jawab Latihan Debugging(Modul Transaksi Pesanan)

1. Debugging 1 (total dari from): Kesalaannya adalah mengambil harga total dari input tersembunyi (<input type="hidden">) di form. Ini sangat berbahaya karena pengguna dapat memanipulasi nilainya lewat fitur Inspect Element?DevTools di browser, misalnya mengubah total belanja menjadi 1 rupiah. Perbaikannya adalah server wajib menghitung sendiri total harganya dari database (yaitu harga_satuan dikali jumlah)

2. Debugging 2 (pengecekkan stok tanpa kunci): Kesalahannya adalah mengecek sisa tiket tanpa mengunci baris data di database. Ini berbahaya karena jika ada dua pembeli yang menekan tombol di waktu yang persis bersamaan, tiket bisa terjual melebihi batas stok(oversell). Perbaikannya adalah baris data konser harus dibaca dan dikunci menggunakan fungsi lockForUpdate() sebelum mengecek sisa stok.

## Jawaban Latihan Debugging(Modul Laporan)
- Penyebab: isian dari form tanggal. hanya mengirimkan tanggal tanpa jam, sehingga sistem otomatis menganggapnya sebagai pukul 00:00:00. Sementara kolom created_at di database menyimpan tnaggal berserta jamnya misalnya 2026-11-12 14:30:00 karena 14:30 secra waktu lebih besar daripada 00:00, pesanan hari ini tidak memenuhi syarat <= dan tidak dimunculkan

- Perbaikan: Gunakan method whereDate daripada pakai where biasa. Method whereDate akan mengabaikan jam pada database dan memfokuskan perbandingan hanya pada format tanggalnya saja.
->when($request->query('sampai'), function ($query, $sampai) {
    $query->whereDate('created_at', '<=', $sampai);
})
- 'where' diubah menjadi 'whereDate'

## Jawaban Latihan Debugging (Modul Laporan dan Ekspor PDF)
- Peyebab: Layout layouts/main.blade.php memuat gaya Bootstrap dari link eksternl serta elemen khusus web seperti navbar dan footer. Paket pembuat pdf (dompdf) memiliki keterbatasan seperti tidak bisa mengandalkan file CSS eksternal secara stabil dan hanya mendukung CSS dasar versi 2.1 akibatnya seluruh gaya desain bootstrap gaagal dirender sehingga PDDF menjadi berantakan

- Perbaikan: Hapus arahan @extends('layouts.main'), @section, beserta penutupnya dari file laporan-pdf.blade.php. Dokumen PDF harus dibuat sebagai file HTML yang berdiri sendiri tanpa layout bawaan web, lalu css ditulis secara manual dan sederhana langsung dalam tag `<style>` pada file tersebut.

## Jawaban Latihan Debugging (Modul API dan autentikasi)

### Debug 1: Pesanan dari semua isian
- **Kesalahan**
  Langsung menyimpan semua input mentah dari klien memakai 'Pesanan::create($request->all())' tanpa validasi dan tanpa memilih kolom, padahal 'harga_satuan', 'total', dan 'status' terdaftar di '$fillable' model 'Pesanan'
- **Kenapa berbahaya**
  Membuka celah manipulasi data (*mass assignment*). Penyerang bisa memalsukan `harga_satuan` dan `total` menjadi `1`, serta langsung mengubah `status` menjadi `lunas` tanpa membayar. Selain itu, pengecekan dan pengurangan stok juga terlewati.
- **Perbaikan**
  Validasi hanya kolom yang boleh diisi pelanggan (`nama_pemesan`, `email`, `jumlah`) memakai `$request->validate(...)`. Saat membuat pesanan, isi `harga_satuan`, `total` (dihitung server), dan `status` (`Pesanan::MENUNGGU_BAYAR`) secara eksplisit di dalam `DB::transaction` lengkap dengan `lockForUpdate()` dan `decrement('sisa')`.

## Debug 2: Postman menerima HTML
- **Kesalahan:**
  Request ke endpoint API (`GET /api/user`) dikirim tanpa
  menyertakan header `Accept: application/json`.
- **Kenapa bermasalah:**
  Laravel menebak jenis klien dari header `Accept`. Karena
  header kosong, Laravel mengira klien adalah browser, sehingga
  middleware `auth` mengalihkan (*redirect*) ke route `login`—
  muncul error `Route [login] not defined` sebelum Bab 7, atau
  mengembalikan halaman HTML login (status `200`) sesudah Bab 7.
  Klien API akan gagal membaca balasan HTML tersebut.
- **Perbaikan:**
  Selalu kirim header `Accept: application/json` di setiap
  request API agar Laravel otomatis membalas dengan JSON
  `401 {"message": "Unauthenticated."}`.

  ### Debugging 3: Login yang selalu 419
- **Kesalahan:**
  Form login menggunakan metode `POST` tanpa menyertakan direktif `@csrf` di dalam tag `<form>`.
- **Kenapa berbahaya (dan kenapa tidak boleh mematikan CSRF):**
  Laravel mewajibkan token CSRF pada setiap form `POST` untuk memastikan permintaan benar-benar berasal dari aplikasi sendiri.
  Mematikan pemeriksaan CSRF sebagai jalan pintas sangat berbahaya karena membuka celah serangan *Cross-Site Request Forgery* (situs lain bisa memaksa browser pengguna mengirim permintaan berbahaya secara diam-diam).
- **Perbaikan:**
  Tambahkan direktif `@csrf` tepat di bawah tag pembuka `<form action="{{ route('login.proses') }}" method="POST">`.

### Debugging 4: Login buatan sendiri
- **Kesalahan:**
  Tidak menggunakan `Auth::attempt()`, membandingkan password secara mentah (`$user->password !== $request->password`), tidak melakukan validasi input, memberi pesan error berbeda untuk email vs password, dan tidak memanggil `$request->session()->regenerate()` setelah login.
- **Kenapa berbahaya:**
  1. Perbandingan teks biasa menandakan kata sandi tidak disimpan dalam bentuk hash, sehingga mudah bocor jika database diretas.
  2. Pesan error yang berbeda memudahkan penyerang menebak email mana yang terdaftar (*userenumeration*).
  3. Tanpa regenerasi session, aplikasi rentan terhadap serangan *session fixation* (penyerang memanfaatkan ID session lama korban).
- **Perbaikan:**
  Validasi input dengan `$request->validate(...)`, verifikasi dengan `Auth::attempt($credentials)` serta satu pesan gagal yang sama (`Email atau kata sandi salah.`) disertai `onlyInput('email'`, lalu panggil `$request->session( ->regenerate()` sebelum `redirect()->intended(route('pesanan.index'))`.

  ### Debugging 5: Tombol hilang, halaman tetap terbuka
- **Kesalahan:**
  Hanya menyembunyikan tombol "Tambah Konser" di sisi tampilan Blade dengan `@auth ... @endauth` tanpa memasang middleware `auth` pada route `konser.create` dan `konser.store` di
  `routes/web.php`.
- **Kenapa berbahaya:**
  Menyembunyikan tombol di view hanyalah pengaturan tampilan (UI), bukan perlindungan keamanan Pengguna yang belum login tetap bisa mengakses `/konser/create` langsung lewat address bar browser atau mengirim request `POST /konser` ke server
  untuk menambahkan data konser secara ilegal (*Broken Access Control*).
- **Perbaikan:**
  Lindungi seluruh route admin di sisi server dengan
  memasukkannya ke dalam grup `Route::middleware('auth')->group(...)`
  di `routes/web.php`, lalu periksa dengan `php artisan route:list -v` agar tidak ada route admin yang tertinggal di luar grup.

  ## Debugging 1: Kotak pencarian tidak bisa diketik 
- **Kesalahan**
  Atribut onChange tidak ada pada elemen <input> yang sudah memiliki value={kataKunci}
- **Penyebab**
  Karena diberi value={kataKunci}, input menjadi controlled input yang nilainya selalu dikunci oleh state kataKunci (string kosong). Tanpa onChange untuk memanggil setKataKunci, setiap ketikan pengguna tidak mengubah state sehingga kotak tetap kosong
- **Perbaikan**
  Tambahkan onChange={(e) => setKataKunci(e.target.value)} di dalam tag <input>

  ## Debugging 2: Alamat API tidak terbaca
- **Kesalahan**
  Variabel di .env ditulis API_URL tanpa awalan VITE_
- **Penyebab**
  Vite hanya meneruskan variabel yang diawali VITE_ ke browser, sehingga import.meta.env.VITE_API_URL bernilai undefined. Akibatnya fetch meminta alamat relatif http://localhost:5173/undefined/konser ke server Vite sendiri, yang dijawab dengan file HTML (index.html) berstatus 200. Karena responsnya bukan JSON, response.json() gagal dan menghasilkan null, lalu muncul error Cannot read properties of null saat mengakses body.data
- **Perbaikan**
  Ubah nama variabel di .env (dan .env.example) menjadi VITE_API_URL=[http://127.0.0.1:8000/api](http://127.0.0.1:8000/api), lalu restart npm run dev

  ##  Debugging 3: Permintaan tanpa henti
- **Kesalahan**
  useEffect ditulis tanpa argumen kedua berupa larik dependensi ([])
- **Penyebab**
  Tanpa larik dependensi, efek dijalankan setiap kali komponen selesai dirender ulang. Setiap setDaftar(data) dipanggil, state berubah dan React menggambar ulang komponen, yang langsung memicu useEffect untuk memanggil API lagi secara terus-menerus (infinite loop).
- **Perbaikan**
  Tambahkan larik dependensi kosong [] sebagai argumen kedua: useEffect(() => { ... }, []);

  ## Debugging 4: Detail selalu "tidak ditemukan"
- **Kesalahan**
  Nama parameter pada route ditulis :konserId, sedangkan di DetailKonser.jsx yang dibaca lewat useParams() adalah id.
- **Penyebab**
  useParams() mengembalikan objek { konserId: "5" }, sehingga id bernilai undefined. Akibatnya getKonser(undefined) mengirim permintaan GET /api/konser/undefined ke server Laravel dan dibalas status 404, sehingga semua konser selalu menampilkan "Konser tidak ditemukan."
- **Perbaikan**
  Samakan nama parameter route di src/App.jsx menjadi path="/konser/:id" agar cocok dengan const { id } = useParams(); di DetailKonser.jsx.

  ## Debugging 5: Semua isian dianggap kosong
- **Kesalahan**
  Header 'Content-Type': 'application/json' dihapus dari objek headers pada fungsi request di src/services/api.js
- **Penyebab**
  Walaupun body sudah dikirim dalam format string JSON (JSON.stringify), tanpa header Content-Type: application/json, Laravel tidak membaca isi body tersebut sebagai JSON (sama seperti mengirim body bertipe Text di Postman). Akibatnya Laravel menganggap semua field kosong dan membalas error validasi 422
- **Perbaikan**
  Kembalikan baris ...(options.body ? { 'Content-Type': 'application/json' } : {}), di dalam headers pada src/services/api.js.

  ## Debugging 6: Server hidup, tetapi React tidak bisa terhubung 
- **Kesalahan**
  Daftar allowed_origins di tiketwar/config/cors.php diisi http://localhost:3000, padahal aplikasi React (Vite) berjalan di http://localhost:5173.
- **Penyebab**
  Yang memblokir adalah browser, bukan Laravel. Server sebenarnya tetap membalas, tetapi karena http://localhost:5173 tidak ada di daftar izin CORS, browser menyembunyikan balasannya sehingga fetch gagal dan masuk ke blok catch (yang menampilkan pesan umum "Tidak dapat terhubung ke server..."). Postman dan tab browser langsung tetap berhasil karena aturan CORS hanya berlaku untuk permintaan JavaScript lintas-origin di dalam browser.
- **Perbaikan**
  Ubah 'allowed_origins' pada tiketwar/config/cors.php menjadi ['http://localhost:5173', '[http://127.0.0.1:5173](http://127.0.0.1:5173)'], lalu jalankan php artisan config:clear bila perubahan belum langsung berlaku.

  ## Audit Keamanan 10 Butir (Modul 8 - Guided 2)

| # | Butir | Status | Bukti / Catatan |
|---|-------|--------|-----------------|
| 1 | Halaman admin dilindungi di server | Lulus | Akses `/pesanan` saat logout dialihkan ke `/login`; dicek lewat `php artisan route:list -v`. |
| 2 | Aksi pengubah data ikut dilindungi | Lulus | Route `store`, `update`, `destroy`, `bayar`, `batal` memakai middleware `Authenticate`. |
| 3 | Mode debug mati di produksi | Lulus | `APP_DEBUG=true` menampilkan stack trace; `APP_DEBUG=false` hanya menampilkan `500 Server Error` (lihat gambar). |
| 4 | `.env` tidak masuk Git | Lulus | `git ls-files \| Select-String -Pattern "\.env$\|vendor/"` tidak menghasilkan output apa pun. |
| 5 | Kata sandi berupa hash | Lulus | Kolom `password` di tabel `users` diawali `$2y$` (lihat gambar). |
| 6 | HTTPS di produksi | Dibaca | HTTPS mengenkripsi komunikasi agar kata sandi dan token Bearer tidak bisa disadap di jaringan. |
| 7 | XSS dan injection | Lulus | Nama konser `<script>alert(1)</script>` tampil sebagai teks biasa di Blade (lihat gambar). |
| 8 | Aturan bisnis di server | Lulus | Kirim `"total": 1` dan `"status": "lunas"` diabaikan server; status tetap `menunggu_bayar` (lihat gambar). |
| 9 | Login tahan tebakan | Lulus | Percobaan login salah ke-6 dibalas `429 Too Many Requests` (lihat gambar). |
| 10 | CSRF dan CORS | Lulus | Menghapus `@csrf` menghasilkan `419 Page Expired`; CORS dibatasi di `config/cors.php` (lihat gambar). |

### Bukti Audit

**Butir 1 & 2 (`php artisan route:list -v`):**
```text
POST      api/login ............ ThrottleRequests:login
POST      login ................ RedirectIfAuthenticated, ThrottleRequests:login
GET|HEAD  api/admin/pesanan .... Authenticate:sanctum
GET|HEAD  pesanan .............. Authenticate
GET|HEAD  laporan .............. Authenticate
POST      konser ............... Authenticate
PUT       konser/{id} .......... Authenticate
DELETE    konser/{id} .......... Authenticate
PATCH     pesanan/{pesanan}/bayar ... Authenticate
PATCH     pesanan/{pesanan}/batal ... Authenticate
```

![butir 3 debug false](screenshots/butir3-debug-false.png)
![butir 3 debug true](screenshots/butir3-debug-true.png)
![butir 5](screenshots/butir5-hash.png)
![butir 7](screenshots/butir7-xss.png)
![butir 8](screenshots/butir8-bisnis.png)
![butir 9](screenshots/butir9-429.png)
![butir 10](screenshots/butir10-csrf.png)
![env](screenshots/env.png)

## Unguided Modul 8

### Soal 1: Filter Konser Berdasarkan Kota

**Jawaban Pertanyaan:**
Filter ini aman dari SQL injection karena method `where('kota', $kota)` pada Eloquent/Query Builder Laravel secara otomatis menggunakan **PDO prepared statements** dengan **parameter binding**. Nilai dari `$request->query('kota')` tidak pernah digabungkan langsung ke dalam string SQL, melainkan dikirim terpisah melalui placeholder (`?`). Akibatnya, jika pengguna memasukkan karakter atau sintaks berbahaya seperti `' OR '1'='1`, database hanya memperlakukannya sebagai nilai teks biasa, bukan bagian dari perintah SQL yang dieksekusi.

**Hasil Uji Postman:**
- `GET /api/konser` → `200 OK`, menampilkan seluruh daftar konser.
- `GET /api/konser?kota=Bandung` → `200 OK`, hanya menampilkan konser di Bandung.
- `GET /api/konser?kota=Konoha` → `200 OK`, mengembalikan `"data": []`.

### Soal 2: Token dengan Hak Akses Terbatas

**Jawaban Pertanyaan:**
- **`401 Unauthorized` (Unauthenticated)** berarti identitas pengirim belum dikenali atau tidak valid. Status ini muncul ketika request dikirim **tanpa header `Authorization: Bearer`**, memakai **token yang salah/tidak terdaftar**, atau memakai **token yang sudah dihapus/logout**.
- **`403 Forbidden`** berarti identitas pengirim valid (tokennya asli dan terdaftar), tetapi **tidak memiliki izin (ability)** yang disyaratkan oleh endpoint tersebut. Status ini muncul ketika request memakai **token pembanding dengan ability `['konser:baca']`** untuk mengakses `GET /api/admin/pesanan` yang mewajibkan ability `pesanan:baca`.
- Sementara itu, token dari `POST /api/login` yang dibekali ability `['pesanan:baca']` berhasil lolos dengan status **`200 OK`**.

**Hasil Uji Postman (`GET /api/admin/pesanan`):**
1. Tanpa token → `401 Unauthorized`:
```json
{
    "message": "Unauthenticated."
}
```
2. Dengan token ability `konser:baca` (dari tinker) → `403 Forbidden`:
```json
{
    "message": "Invalid ability provided."
}
```
3. Dengan token login (ability `pesanan:baca`) → `200 OK` (menampilkan daftar pesanan).

![soal 2](screenshots/soal2.png)

### Soal 3: Token Kedaluwarsa

**Jawaban Pertanyaan:**
Token yang tidak pernah kedaluwarsa sangat berbahaya bila bocor karena siapa pun yang mendapatkannya (lewat log, screenshot, perangkat yang dicuri, atau penyadapan jaringan) akan memiliki akses ke akun/endpoint tersebut **selamanya** sampai admin sadar dan mencabut tokennya secara manual di database. Dengan masa berlaku terbatas (misalnya 1 jam), jendela waktu penyalahgunaan jauh lebih kecil karena token otomatis menjadi tidak sah begitu waktu kedaluwarsanya lewat.

**Hasil Uji Postman (`GET /api/admin/pesanan` dengan uji sementara `now()->addSeconds(20)`):**
1. Dipanggil segera setelah login (< 20 detik) → `200 OK` (daftar pesanan tampil, kolom `expires_at` di tabel `personal_access_tokens` terisi).
2. Dipanggil kembali setelah lewat 20 detik dengan token yang sama → `401 Unauthorized`:
```json
{
    "message": "Unauthenticated."
}
```
3. Setelah pengujian selesai, masa berlaku dikembalikan ke `now()->addHour()` (1 jam).
![soal 3](screenshots/soal3.png)

### Soal 4: Ganti Kata Sandi Admin

**Jawaban Pertanyaan:**
Jika `php artisan migrate:fresh --seed` dijalankan lagi sementara nilai `ADMIN_PASSWORD` di `.env` tidak ikut diperbarui, maka seluruh tabel database akan dihapus, dibuat ulang dari nol, dan akun admin akan diisi ulang (*re-seed*) memakai nilai `ADMIN_PASSWORD` lama yang ada di `.env`. Akibatnya, kata sandi baru yang tadi diganti lewat halaman `/akun/password` akan hilang/tertimpa, dan admin harus login kembali menggunakan kata sandi lama dari `.env` (atau gagal login jika masih mencoba memakai kata sandi baru).

**Hasil Uji (`GET` & `PUT /akun/password`):**
- Akses `/akun/password` saat logout → dialihkan ke `/login`.
- Kata sandi saat ini salah → ditolak dengan pesan validasi pada kolom `current_password`.
- Konfirmasi tidak cocok → ditolak dengan pesan validasi konfirmasi pada kolom `password`.
- Kata sandi baru kurang dari 8 karakter → ditolak dengan pesan validasi panjang minimal 8 karakter.
- Input valid → diarahkan ke `/pesanan` dengan pesan sukses `"Kata sandi berhasil diperbarui."`; logout lalu login ulang berhasil menggunakan kata sandi baru.
![soal 4](screenshots/soal4.png)

### Soal 5: API CRUD Konser untuk Admin

**Jawaban Pertanyaan:**
- **Mengapa balasan hapus memakai `204` dan bukan `200`:** Status `204 No Content` secara semantik memberi tahu klien bahwa permintaan berhasil diproses dan data tersebut memang sudah tidak ada lagi di server, sehingga memang tidak ada isi (*response body*) yang perlu dikirim atau di-parse. Jika memakai `200 OK`, klien umumnya mengharapkan ada payload JSON di dalam body balasan.
- **Mengapa konser dengan pesanan tidak boleh dihapus begitu saja:** Menghapus konser yang masih memiliki pesanan akan merusak integritas data (referensi `konser_id` di tabel `pesanan` menjadi yatim/*orphan* atau gagal karena *foreign key constraint*) dan menghilangkan riwayat transaksi, laporan keuangan, serta bukti tiket milik pembeli yang sudah memesan.

**Hasil Uji Postman:**
- `POST /api/konser` (tanpa token) → `401 Unauthorized` (`"Unauthenticated."`).
- `POST /api/konser` dengan `promotor_id: 99999` → `422 Unprocessable Content`.
- `POST /api/konser` valid (dengan token) → `201 Created`:
```json
{
    "data": {
        "id": 9,
        "nama": "Festival Senja 2026",
        "kota": "Yogyakarta",
        "harga": 150000,
        "sisa": 100
    }
}
```
- `PUT /api/konser/9` valid (dengan token) → `200 OK` (harga diperbarui menjadi `200000`).
- `DELETE /api/konser/1` (konser yang sudah punya pesanan) → `409 Conflict` (`"Konser tidak dapat dihapus karena sudah memiliki pesanan."`).
- `DELETE /api/konser/9` (konser tanpa pesanan) → `204 No Content` (body kosong).

![soal 5](screenshots/soal5.png)

### Soal 6: API Bayar dan Batal Pesanan untuk Admin

**Jawaban Pertanyaan:**
Status harus dicek **di dalam transaksi setelah `lockForUpdate()`** untuk mencegah *race condition* (kondisi balapan) saat dua permintaan datang hampir bersamaan ke pesanan yang sama. Jika status dicek sebelum baris dikunci, dua permintaan pembatalan bersamaan bisa sama-sama melihat status masih `menunggu_bayar`, lalu keduanya lolos dan mengembalikan stok (`increment`) dua kali (stok jadi membengkak/korup). Dengan `lockForUpdate()`, permintaan kedua dipaksa menunggu sampai transaksi pertama selesai (*commit*); begitu giliran permintaan kedua membaca baris tersebut, statusnya sudah berubah menjadi `batal` atau `lunas`, sehingga pengecekan status langsung menolaknya dengan `409 Conflict`.

**Hasil Uji Postman:**
- `PATCH /api/pesanan/{id}/bayar` tanpa token → `401 Unauthorized` (`"Unauthenticated."`).
- Buat pesanan #1 → stok konser berkurang sesuai jumlah tiket.
- `PATCH /api/pesanan/{id_1}/bayar` (dengan token) → `200 OK`, status berubah menjadi `lunas`:
```json
{
    "data": {
        "id": 1,
        "status": "lunas"
    }
}
```
- `PATCH /api/pesanan/{id_1}/batal` (status sudah `lunas`) → `409 Conflict` (`"Hanya pesanan berstatus menunggu_bayar yang dapat dibatalkan."`).
- Buat pesanan #2 → stok berkurang; lalu `PATCH /api/pesanan/{id_2}/batal` → `200 OK`, status menjadi `batal` dan stok pada `GET /api/konser` kembali bertambah.
- `PATCH /api/pesanan/{id_2}/bayar` (status sudah `batal`) → `409 Conflict` (`"Hanya pesanan berstatus menunggu_bayar yang dapat dibayar."`).

![soal 6](screenshots/soal6.png)

### Soal 7: API Laporan Ringkasan untuk Admin

**Jawaban Pertanyaan:**
Menghitung agregasi langsung di database (`COUNT`, `SUM`, `GROUP BY`) jauh lebih efisien daripada mengambil semua baris pesanan ke PHP karena:
- **Hemat memori & bandwidth:** Database hanya mengirimkan hasil akhirnya (beberapa angka ringkasan), bukan ribuan atau jutaan objek model `Pesanan` yang bisa menghabiskan RAM PHP (*out of memory*) dan memperlambat transfer data.
- **Lebih cepat:** Mesin database (MySQL) memang dirancang khusus untuk operasi agregasi dan bisa memanfaatkan *index*, sehingga pemrosesan jauh lebih cepat dibanding melakukan *looping* di PHP.

**Hasil Uji Postman (`GET /api/admin/laporan`):**
- Tanpa token → `401 Unauthorized` (`"Unauthenticated."`).
- Dengan token Bearer → `200 OK` (angka cocok dengan halaman dashboard laporan web):
```json
{
    "data": {
        "jumlah_pesanan": 7,
        "total_pendapatan": 1250000,
        "per_status": {
            "menunggu_bayar": 3,
            "lunas": 3,
            "batal": 1
        }
    }
}
```
![soal 7](screenshots/soal7.png)