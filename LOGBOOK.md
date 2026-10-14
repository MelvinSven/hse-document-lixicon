# Logbook Pengembangan — Document Master List

Aplikasi arsip dokumen ISO PT Lixicon Indonesia. Fungsinya menyimpan formulir ISO
yang sudah diisi, ditandatangani dan dipindai, lalu menatanya bertingkat:
**SOP → Formulir → Rekaman**. Setiap departemen hanya bisa membuka dokumen yang
memang menjadi haknya, dan semua dokumen bisa dicari lewat satu kotak pencarian.

Periode: 20 Agustus 2026 – 1 September 2026 · 21 kali penyimpanan perubahan
(commit) · sumber: riwayat pengembangan.

---

## 20 Agustus 2026 — Membangun kerangka arsip

Membuat pondasi aplikasi dari nol. Struktur penyimpanannya disusun bertingkat:
satu SOP memayungi beberapa formulir, dan setiap formulir memayungi dokumen hasil
pindaian. Semua berkas yang diunggah disimpan di tempat tertutup, bukan di folder
yang bisa dibuka langsung dari alamat internet — jadi siapa pun harus login dulu
sebelum bisa membuka atau mengunduh dokumen. Halaman depannya adalah master list,
yaitu daftar induk seluruh SOP yang tampil seperti tabel Excel.

## 20 Agustus 2026 — Formulir kosong, halaman unggahan, dan pemisahan nomor revisi

Nomor revisi SOP dipisahkan menjadi kolom tersendiri, supaya satu kode SOP bisa
terdaftar berkali-kali untuk revisi yang berbeda tanpa saling bertabrakan. Setiap
formulir kini bisa dilengkapi berkas formulir kosong (Word/Excel) yang tinggal
diunduh dan dicetak, dan setiap versi yang pernah diunggah tetap disimpan sebagai
riwayat. Dokumen hasil pindaian mendapat halamannya sendiri, lengkap dengan panel
unggah yang kolom SOP dan formulirnya bisa dicari sambil mengetik — cukup ketik
sebagian kode atau nama, pilihannya langsung muncul.

## 20 Agustus 2026 — Menghapus formulir kosong yang salah unggah

Sebelumnya formulir kosong hanya bisa ditambah, tidak bisa dibuang — sekali salah
unggah, berkasnya menetap selamanya. Ditambahkan tombol hapus di riwayat versi
dan di halaman SOP, yang membuang berkas beserta catatannya sekaligus. Kalau yang
dihapus adalah versi terbaru, versi di bawahnya otomatis naik menjadi yang
ditawarkan, karena aplikasi selalu menyodorkan versi paling baru.

## 24 Agustus 2026 — Hak akses per departemen dan tampilan berbahasa Indonesia

Pekerjaan terbesar sejauh ini. Sebelumnya semua orang memakai satu akun bersama;
sekarang setiap pengguna punya akun sendiri dan menempel pada satu peran, dan
tiap peran diberi daftar SOP mana saja yang boleh ia buka. Ada dua tingkat khusus:
peran yang boleh membuka seluruh dokumen, dan peran Admin yang selain itu juga
mengelola akun, mengatur pembagian hak akses, serta melihat catatan aktivitas.
Pembatasan ini dipasang di setiap tombol dan setiap alamat halaman, bukan sekadar
disembunyikan dari layar — jadi dokumen milik departemen lain tetap tertutup
meski alamatnya ditebak. Login berganti dari email ke username, seluruh tampilan
dialihbahasakan ke bahasa Indonesia, dan ditambahkan kolom proyek pada dokumen
hasil pindaian. Pengujian otomatis dibuat untuk memastikan semuanya benar.

## 26 Agustus 2026 — Halaman ringkasan, pencarian langsung, dan pembersihan catatan aktivitas

Tiga pekerjaan yang saling bersinggungan sehingga dikerjakan sekaligus. Halaman
ringkasan (dashboard) baru menampilkan empat angka penting, unggahanterbaru dan
aktivitas terakhir — dan angkanya mengikuti hak akses masing-masing, jadi satu
departemen hanya menghitung dokumennya sendiri. Kotak pencarian dipindahkan ke
atas tabel SOP dan kini bekerja sambil diketik: hasilnya menyesuaikan sendiri
tanpa perlu menekan Enter, tetapi halaman ini tetap bisa dipakai normal walau
JavaScript di peramban mati. Catatan aktivitas mendapat tombol hapus per baris,
kotak centang dengan pilih-semua, dan hapus sekaligus — khusus Admin.

## 27 Agustus 2026 — Perapian tampilan menyeluruh

Semua ikon dikumpulkan ke satu berkas supaya satu gambar berarti satu hal di
seluruh aplikasi, tidak lagi berbeda-beda antar halaman. Setiap jenis dokumen
diberi warnanya sendiri (biru untuk SOP, ungu formulir, hijau rekaman, dan
seterusnya) yang dipakai konsisten di menu maupun judul halaman. Di master list,
pencarian Kode SOP dan Kategori diubah dari kotak ketik bebas menjadi pilihan
dari daftar — sebab kalau dicocokkan sepotong-sepotong, mengetik satu kode SOP
ikut memunculkan semua formulir di bawahnya, yang bukan itu maksud penggunanya.
Kode dan nama SOP juga ditolak kalau masih diselipi tulisan "Rev.1" atau
sejenisnya, karena nomor revisi sudah punya kolom sendiri dan menulisnya dua kali
membuat daftar induk memberi dua jawaban untuk satu pertanyaan. Unggah formulir
kosong dipersempit hanya untuk Admin dan HRD.

## 27 Agustus 2026 — Dokumen SOP ikut disimpan di master list

Daftar induk menyebut sebuah dokumen tetapi tidak bisa menyerahkannya: barisnya
memuat kode, revisi dan daftar formulir, sementara berkas prosedur yang sudah
ditandatangani tersimpan entah di mana. Sekarang berkas itu ikut tersimpan di
sini. Admin dan HRD mengunggah PDF prosedurnya, dan setiap departemen yang berhak
atas SOP tersebut bisa mengunduhnya, baik dari halaman SOP maupun langsung dari
kolom di master list. Sejak titik ini ada tiga jenis berkas yang mudah tertukar
dan sengaja dibedakan: **dokumen SOP** adalah prosedurnya, **formulir kosong**
adalah blanko yang dicetak dari prosedur itu, dan **rekaman** adalah blanko yang
sudah diisi lalu dipindai kembali. Mengunggah ulang dokumen SOP dianggap
memperbaiki berkas, bukan menaikkan revisi — edisi baru sebuah prosedur dicatat
sebagai baris SOP baru.

## 28 Agustus 2026 — Panduan pemasangan di server produksi

Menuliskan panduan langkah demi langkah untuk memasang dan memperbarui aplikasi
di server Hostinger: urutan enam langkah setiap kali ada pembaruan, alasan
sebagian berkas sengaja diletakkan di luar folder publik demi keamanan, penyiapan
yang hanya dilakukan sekali (kunci akses, pengaturan, batas ukuran berkas,
sertifikat SSL), serta sepuluh kendala yang benar-benar ditemui saat pemasangan
beserta cara mengatasinya. Panduan ini dibuat agar orang lain bisa mengurus
server tanpa harus menebak-nebak.

## 28 Agustus 2026 — Batas ukuran berkas dinaikkan menjadi 100 MB

Batas unggah per berkas naik dari 20 MB ke 100 MB untuk ketiga jenis berkas —
dokumen SOP, formulir kosong dan hasil pindaian — karena hasil pindaian dokumen
tebal kerap melebihi batas lama. Batas waktu tunggu ikut diperpanjang dari 5
menit ke 15 menit, sebab dengan batas lama unggahan besar yang sebenarnya sehat
akan dihentikan di tengah jalan dan dilaporkan gagal. Pengaturan di sisi server
juga harus dinaikkan bersamaan, karena kalau tidak, berkas besar sudah ditolak
lebih dulu dan pengguna hanya melihat error tanpa penjelasan.

## 28 Agustus 2026 — Tombol Lihat, saringan proyek, formulir kosong PDF, dan halaman login baru

Tujuh permintaan yang diajukan bersamaan. Formulir kosong kini boleh berupa PDF,
bukan hanya Word dan Excel, karena banyak blanko datang dari percetakan dalam
bentuk PDF dan diisi dengan tulisan tangan — menolaknya hanya memaksa orang
mengonversi tanpa guna. Daftar hasil pindaian pada sebuah formulir bisa disaring
menurut proyek, dan pilihan proyeknya diambil dari yang benar-benar ada sehingga
tidak pernah menawarkan pilihan kosong. Ditambahkan tombol **Lihat** untuk
membaca PDF langsung di peramban tanpa harus mengunduh dulu, tersebar di master
list, halaman SOP dan daftar rekaman. Halaman login dibuat ulang, dan kolom
username tidak lagi terisi otomatis dengan "admin" — itu sama saja memberi tahu
siapa pun akun mana yang paling berharga untuk ditembus.

## 28 Agustus 2026 — Halaman login diselaraskan dengan tampilan EMS

Tiga kali perbaikan berturut-turut pada satu halaman. Foto gedung kantor
menggantikan panel teks, lalu diberi lapisan warna agar senada dengan identitas
perusahaan, dan akhirnya seluruh tata letaknya dicocokkan dengan halaman login
EMS supaya kedua sistem terasa berasal dari satu perusahaan, bukan dua aplikasi
asing. Kolom isian dibuat lebih ringkas dengan ikon di depannya, dan tombol mata
untuk menampilkan atau menyembunyikan kata sandi ditambahkan.

## 29 Agustus 2026 — Galeri video, pencarian yang menyaring di tempat, dan tombol hapus yang dipindahkan

Pencarian di master list kini ikut menyaring tabel SOP-nya, bukan hanya daftar
formulir di bawahnya — sebelumnya SOP yang belum punya formulir sama sekali tidak
bisa ditemukan lewat namanya. Ditambahkan galeri video di halaman baru, ditampilkan
sebagai kartu, bukan tabel, karena video memang dinikmati dengan ditonton. Videonya
sendiri tetap tinggal di YouTube dan aplikasi hanya menyimpan tautannya, jadi tidak
ada berkas video yang membebani server. Semua akun boleh menonton, tetapi hanya
Admin yang boleh menambah, mengubah atau menghapus video. Kartu videonya sengaja
tidak menyediakan tombol menuju YouTube, supaya orang menonton video perusahaan di
tempatnya sendiri. Selain itu, tombol hapus di halaman edit dipindahkan masuk ke
dalam kartu dan dijauhkan dari tombol Simpan, karena sebelumnya ia berupa tulisan
merah kecil di bawah kartu yang terbaca seperti catatan kaki, bukan sebagai satu
dari dua tindakan utama halaman itu.

## 29 Agustus 2026 — Pencarian dan saringan pada galeri video

Ditambahkan kotak pencarian judul dan pilihan proyek di atas galeri. Judul dicari
sepotong-sepotong, sedangkan proyek harus dipilih persis dari daftar — pembagian
yang sama dengan master list, dengan alasan yang sama: kalau proyek dicocokkan
longgar, mengetik "Cikarang" akan diam-diam ikut memunculkan "Cikarang Plant 2".
Penyaringan dikerjakan di server, bukan di peramban, karena galeri hanya
menampilkan dua belas video per halaman dan menyaring yang tampak di layar berarti
menjawab pertanyaan yang berbeda dari yang ditanyakan. Saringannya juga ikut
terbawa saat pindah ke halaman berikutnya. Tampilan "tidak ada hasil" dibedakan
menjadi dua: arsip yang memang masih kosong, dan pencarian yang tidak menemukan
apa-apa.

## 1 September 2026 — Pengunggahan dokumen SOP secara massal

Dibuat perintah khusus yang bisa memasukkan satu folder berisi PDF prosedur
sekaligus ke baris SOP-nya masing-masing, tanpa harus mengunggah satu per satu
puluhan kali lewat halaman web. Berkas dicocokkan ke SOP-nya berdasarkan nama
berkas — kode SOP diambil dari bagian awal nama, dan nomor revisi dibaca kalau
dituliskan. Kalau satu kode punya beberapa revisi sedangkan nama berkasnya tidak
menyebut revisi, berkas itu sengaja dilewati daripada ditebak, supaya prosedur
tidak tersimpan di bawah edisi yang salah. Tersedia juga mode uji coba yang hanya
melaporkan apa yang akan terjadi tanpa menyimpan apa pun.

## 1 September 2026 — Tampilan yang menyesuaikan layar ponsel

Di layar ponsel, menu navigasi melebar ke dua sampai tiga baris sehingga judul
halaman terdorong keluar layar, dan tabel-tabelnya dipaksa muat sehingga setiap
kolom membungkus dan tabelnya berhenti terbaca sebagai tabel. Sekarang menu
dilipat menjadi satu tombol yang bisa dibuka-tutup, dan tabel bisa digeser ke
samping di dalam bingkainya sendiri sambil mempertahankan bentuk barisnya. Menu
lipat ini sengaja dibuat tanpa bergantung pada JavaScript, supaya situs tidak
menjadi mustahil dibuka dari ponsel kalau ada bagian yang gagal dimuat.

## 1 September 2026 — Mengunggah dan membaca dokumen SOP langsung dari master list

Baris master list yang belum punya berkas prosedur sebelumnya hanya bertuliskan
"Tidak ada" — penggunanya melihat kekosongan itu, tetapi harus pindah halaman
untuk mengisinya. Sekarang di baris itu langsung tersedia tombol Unggah, dan PDF
bahkan bisa diseret dan dijatuhkan tepat ke barisnya. Tombolnya hanya muncul bagi
yang memang berhak mengunggah; peran lain tetap membaca "Tidak ada", sebab tombol
yang ditekan lalu ditolak hanya membuat orang bingung. Kolom dokumen kini memuat
tindakan yang berkaitan dengan berkas (lihat dan unduh), sedangkan kolom Aksi
memuat tindakan atas barisnya (buka, ubah, hapus). Setiap tombol tindakan diberi
warna tetap agar mudah dikenali sekilas — biru untuk lihat, hijau unduh, abu
unggah, kuning ubah, merah hapus — dan warnanya baru terisi penuh saat disentuh
kursor, karena kalau semuanya berwarna penuh sejak awal, daftar berisi 25 baris
akan terlihat ramai dan justru sulit dibaca.

## 1 September 2026 — Memastikan tampilan di server selalu ikut terbarui

Server produksi hanya menarik pembaruan apa adanya tanpa proses tambahan,
sementara berkas tampilan hasil pengolahan justru tidak ikut dikirim — akibatnya
server menampilkan halaman versi baru dengan aturan tampilan versi lama. Masalah
ini muncul sebagai dua kerusakan yang tampak berbeda setelah pembaruan terakhir:
situs terkunci di tampilan ponsel meski dibuka di layar lebar, dan semua tombol
tindakan tampil polos tanpa warna. Padahal keduanya berasal dari satu berkas yang
tertinggal versi lama, dan sama sekali tidak terdeteksi dari sisi pengembangan
karena tidak memunculkan pesan error apa pun. Sejak sekarang berkas hasil
pengolahan tampilan ikut dikirim bersama setiap pembaruan, dan aturan ini
dituliskan agar tidak terulang.

---

## Status per 1 September 2026

Aplikasi sudah berjalan penuh: penyimpanan bertingkat SOP → Formulir → Rekaman,
tiga jenis berkas (dokumen prosedur, formulir kosong, hasil pindaian), pembagian
hak akses per departemen, halaman ringkasan, catatan aktivitas, galeri video,
serta pengunggahan massal untuk mempercepat pengisian awal arsip. Sudah terpasang
di server produksi Hostinger dengan alur pembaruan yang sederhana. Rincian
perilaku aplikasi tercatat di `SPEC.md`, sedangkan cara memasang dan menjalankan
ada di `README.md`.
