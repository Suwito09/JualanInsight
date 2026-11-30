@extends('layouts.app')

@section('content')
<div class="syarat">
    <p class="label-seksi">Dokumen Legal</p>
    <h1>Syarat &amp; Ketentuan</h1>
    <p class="meta">Versi 1.0 &middot; Berlaku sejak 1 Desember 2026 &middot; JualanInsight</p>

    <div class="kartu ringkasan">
        <h2>Ringkasan dalam bahasa sederhana</h2>
        <p>JualanInsight adalah dashboard penjualan untuk warung dan toko kelontong. Anda mendaftar dengan akun Gmail, mendapat masa trial 14 hari, lalu bisa lanjut ke paket Pro Rp49.000 per bulan. Data toko adalah milik Anda, kami tidak menjualnya. Bayar lewat Midtrans. Kalau telat bayar, toko dibekukan sementara (data tetap aman dan bisa dilihat) sampai langganan aktif lagi. Dengan mendaftar, Anda menyetujui seluruh isi dokumen ini.</p>
    </div>

    <div class="kartu">
        <h2>1. Tentang Kami dan Layanan</h2>
        <p><strong>1.1.</strong> JualanInsight ("Layanan") adalah aplikasi dashboard penjualan untuk warung dan toko kelontong, dioperasikan oleh Suwito, berdomisili di Surabaya, Jawa Timur, Indonesia ("Kami"). Layanan dapat diakses di <a href="{{ route('landing') }}">startup.click-noir.web.id</a>.</p>
        <p><strong>1.2.</strong> Layanan meliputi pencatatan penjualan, pengelolaan produk dan stok, Mode Kasir (termasuk struk), dashboard dan insight otomatis, impor data dari CSV, serta pengelolaan langganan. Fitur dapat berubah, ditambah, atau dikurangi seiring pengembangan Layanan.</p>
        <p><strong>1.3.</strong> Dokumen ini ("Syarat &amp; Ketentuan") mengatur hubungan antara Kami dan setiap pemilik toko yang mendaftar dan menggunakan Layanan ("Pengguna", "Anda"). Dengan mencentang persetujuan saat mendaftar, Anda menyatakan telah membaca, memahami, dan menyetujui seluruh isi dokumen ini.</p>

        <h2>2. Akun</h2>
        <p><strong>2.1.</strong> Pendaftaran hanya menerima alamat Gmail (@gmail.com). Satu akun terdaftar untuk satu toko. Akun yang dibuat otomatis memiliki peran pemilik toko (owner).</p>
        <p><strong>2.2.</strong> Anda menyatakan berusia minimal 18 tahun, atau telah mendapat izin dari orang tua atau wali untuk menggunakan Layanan.</p>
        <p><strong>2.3.</strong> Anda bertanggung jawab menjaga kerahasiaan kata sandi dan seluruh aktivitas yang terjadi pada akun Anda. Segera beri tahu Kami bila Anda menduga akun Anda digunakan tanpa izin.</p>
        <p><strong>2.4.</strong> Anda wajib memberikan data yang benar saat mendaftar (nama, email, nama toko, dan nomor kontak bila diisi) dan memperbaruinya bila berubah.</p>

        <h2>3. Masa Trial</h2>
        <p><strong>3.1.</strong> Setiap toko baru mendapat masa trial 14 hari sejak pendaftaran, tanpa kartu kredit dan tanpa biaya.</p>
        <p><strong>3.2.</strong> Selama trial, toko Anda dibatasi maksimal 50 produk dan 1 pengguna.</p>
        <p><strong>3.3.</strong> Saat mendaftar, toko Anda otomatis terisi 5 produk contoh agar dapat langsung mencoba fitur. Produk contoh dapat diedit atau dihapus.</p>
        <p><strong>3.4.</strong> Setelah masa trial berakhir tanpa langganan Pro yang aktif, toko dibekukan sesuai Pasal 6 sampai langganan aktif kembali.</p>

        <h2>4. Paket Pro dan Pembayaran</h2>
        <p><strong>4.1.</strong> Paket Pro berharga Rp49.000 per bulan per toko. Paket Pro tidak membatasi jumlah produk dan memungkinkan hingga 3 pengguna per toko.</p>
        <p><strong>4.2.</strong> Pembayaran diproses oleh Midtrans sebagai penyedia pembayaran. Kami tidak menyimpan atau memproses nomor kartu maupun data rekening Anda; data pembayaran ditangani langsung oleh Midtrans sesuai kebijakannya.</p>
        <p><strong>4.3.</strong> Langganan aktif sejak pembayaran terkonfirmasi sampai tanggal berakhir yang tertera di halaman Langganan. Harga dapat berubah; perubahan harga hanya berlaku untuk periode berikutnya dan akan diberitahukan sebelumnya.</p>
        <p><strong>4.4.</strong> Pembayaran yang sudah berhasil tidak dapat dikembalikan, kecuali terjadi penagihan ganda atau kesalahan sistem yang Kami akui. Dalam hal itu, pengembalian dilakukan melalui jalur pembayaran semula.</p>

        <h2>5. Data Milik Pengguna</h2>
        <p><strong>5.1.</strong> Seluruh data toko Anda — produk, stok, transaksi penjualan, dan catatan kasir — adalah milik Anda.</p>
        <p><strong>5.2.</strong> Kami memproses data tersebut hanya untuk menjalankan Layanan: menampilkan dashboard, menghitung insight, mencetak struk, dan mengirim pengingat langganan. Kami tidak menjual data Anda kepada pihak mana pun.</p>
        <p><strong>5.3.</strong> Data yang Kami kumpulkan saat pendaftaran dan penggunaan Layanan meliputi nama, alamat email, nomor telepon (bila diisi), nama toko, data produk dan transaksi, serta catatan aktivitas (audit log) untuk keamanan.</p>
        <p><strong>5.4.</strong> Kami membuat cadangan data secara berkala. Meski demikian, Anda tetap disarankan mengekspor data transaksi Anda ke CSV secara berkala selama akun aktif.</p>
        <p><strong>5.5.</strong> Anda dapat meminta penghapusan akun dan data Anda dengan menghubungi Kami (Pasal 11). Penghapusan bersifat permanen dan tidak dapat dibatalkan.</p>

        <h2>6. Keterlambatan, Pembekuan, dan Penangguhan</h2>
        <p><strong>6.1.</strong> Kami mengirim pengingat sebelum dan sesudah tanggal berakhir langganan, melalui email ke alamat terdaftar Anda.</p>
        <p><strong>6.2.</strong> Toko yang terlambat membayar 1&ndash;2 hari berstatus telat; toko yang terlambat 3 hari atau lebih dibekukan. Toko yang dibekukan tetap dapat login dan melihat datanya, tetapi tidak dapat menambah penjualan, produk, atau transaksi baru sampai langganan aktif kembali.</p>
        <p><strong>6.3.</strong> Data toko yang dibekukan tidak dihapus secara otomatis. Setelah langganan aktif kembali, seluruh fitur kembali normal.</p>
        <p><strong>6.4.</strong> Kami dapat menangguhkan atau menutup akun yang melanggar dokumen ini, digunakan untuk penipuan, atau mengganggu keamanan Layanan, dengan atau tanpa pemberitahuan terlebih dahulu bila diperlukan untuk melindungi Layanan dan pengguna lain.</p>

        <h2>7. Penggunaan yang Dilarang</h2>
        <p><strong>7.1.</strong> Anda dilarang menggunakan Layanan untuk kegiatan yang melanggar hukum, penipuan, pencucian uang, penjualan barang ilegal, atau pencatatan transaksi fiktif.</p>
        <p><strong>7.2.</strong> Anda dilarang menyalahgunakan Layanan, termasuk mencoba mengakses data toko lain, merusak atau membebani sistem, menyalin atau menjual kembali akses Layanan kepada pihak lain, serta merekayasa balik (reverse engineering) aplikasi.</p>
        <p><strong>7.3.</strong> Anda bertanggung jawab atas keakuratan data yang Anda masukkan, termasuk harga dan stok produk.</p>

        <h2>8. Ketersediaan Layanan</h2>
        <p><strong>8.1.</strong> Kami berusaha menjaga Layanan tetap tersedia, namun tidak menjamin Layanan bebas gangguan, bebas kesalahan, atau tersedia tanpa henti.</p>
        <p><strong>8.2.</strong> Pemeliharaan berkala dapat menyebabkan Layanan tidak dapat diakses sementara. Bila memungkinkan, Kami memberitahukan pemeliharaan terlebih dahulu.</p>

        <h2>9. Batasan Tanggung Jawab</h2>
        <p><strong>9.1.</strong> Layanan disediakan "sebagaimana adanya" (as is). Kami tidak bertanggung jawab atas kerugian tidak langsung, kehilangan keuntungan, atau kehilangan data yang timbul dari penggunaan Layanan.</p>
        <p><strong>9.2.</strong> Tanggung jawab total Kami atas klaim apa pun yang berkaitan dengan Layanan dibatasi maksimal sebesar biaya langganan yang Anda bayarkan dalam 1 (satu) bulan terakhir sebelum klaim timbul.</p>
        <p><strong>9.3.</strong> Ketentuan ini tidak membatasi tanggung jawab yang tidak dapat dibatasi menurut hukum yang berlaku.</p>

        <h2>10. Perubahan Syarat &amp; Ketentuan</h2>
        <p><strong>10.1.</strong> Kami dapat mengubah dokumen ini dari waktu ke waktu. Perubahan penting akan diberitahukan melalui email atau pengumuman di dalam aplikasi sebelum berlaku.</p>
        <p><strong>10.2.</strong> Dengan terus menggunakan Layanan setelah perubahan berlaku, Anda dianggap menyetujui versi terbaru. Bila tidak setuju, Anda dapat berhenti menggunakan Layanan dan meminta penghapusan akun (Pasal 5.5).</p>

        <h2>11. Hukum yang Berlaku dan Penyelesaian Sengketa</h2>
        <p><strong>11.1.</strong> Dokumen ini diatur dan ditafsirkan menurut hukum Negara Republik Indonesia.</p>
        <p><strong>11.2.</strong> Setiap perselisihan diselesaikan terlebih dahulu secara musyawarah. Bila musyawarah tidak mencapai kesepakatan, perselisihan diselesaikan melalui Pengadilan Negeri Surabaya.</p>

        <h2>12. Kontak</h2>
        <p>Pertanyaan mengenai dokumen ini atau Layanan dapat disampaikan ke <a href="mailto:suwito.officialmail@gmail.com">suwito.officialmail@gmail.com</a>.</p>
        <p class="meta">JualanInsight &middot; Surabaya, Jawa Timur, Indonesia &middot; Versi 1.0 &middot; 1 Desember 2026</p>
    </div>
</div>
@endsection
