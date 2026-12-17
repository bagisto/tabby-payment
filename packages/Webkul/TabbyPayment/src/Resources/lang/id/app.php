<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Gerbang Pembayaran Tabby',
                        'title' => 'Bayar dalam 4 kali, tanpa bunga, tanpa biaya',
                        'description' => 'Bayar dalam 4 cicilan, tanpa bunga, tanpa biaya',
                        'info' => 'Modul pembayaran Tabby memungkinkan pelanggan melakukan pembelian dan membayarnya secara cicilan.',

                        'fields' => [
                            'accepted-currencies' => 'Mata Uang yang Diterima',
                            'accepted-currencies-info' => 'Tambahkan kode mata uang yang dipisahkan dengan koma misalnya USD,INR,...',
                            'logo' => 'Logo',
                            'logo-information' => 'Ukuran yang disarankan: 55 x 45 piksel.',
                            'title' => 'Judul',
                            'description' => 'Deskripsi',
                            'public' => 'Kunci Publik',
                            'secret' => 'Kunci Rahasia',
                            'status' => 'Status',
                            'live-mode' => 'Mode Live',
                            'sort-order' => 'Urutkan',
                            'info' => 'Berlaku pada mode produksi',
                            'sandbox-info' => 'Berlaku pada mode sandbox',
                            'merchant-code' => 'Kode Merchant',
                            'merchant-info' => 'Kode Merchant',
                            'mock-mode' => 'Mode Simulasi',
                            'mock-mode-info' => 'Menyimulasikan Tabby secara lokal alih-alih memanggil API, sehingga layar checkout, pesanan, pengembalian dana, dan webhook dapat diuji tanpa kredensial. Diabaikan saat Mode Live aktif. Jangan pernah mengaktifkannya di toko yang sudah live.',
                            'mock-rejection' => 'Alasan Penolakan Simulasi',
                            'mock-rejection-info' => 'Penolakan yang dilaporkan oleh panggilan checkout simulasi. Biarkan pada "Tidak ada" untuk checkout yang disetujui.',

                            'mock-rejections' => [
                                'none' => 'Tidak ada (setujui checkout)',
                                'amount-too-high' => 'Jumlah pesanan terlalu tinggi',
                                'amount-too-low' => 'Jumlah pesanan terlalu rendah',
                                'not-available' => 'Tidak tersedia',
                            ],

                            'mock-webhook-delivery' => 'Pengiriman Webhook Simulasi',
                            'mock-webhook-delivery-info' => 'Cara gerbang simulasi mengirimkan notifikasi yang akan dikirim oleh Tabby. Pembayaran ditangkap oleh penangan notifikasi, jadi menonaktifkannya membuat kembalian browser menjadi satu-satunya jalur. Pengiriman ditujukan ke webhook yang terdaftar di Tabby -> Webhook; daftarkan satu terlebih dahulu atau tidak ada yang dinotifikasi.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'Dalam proses (berfungsi di mana saja)',
                                'http' => 'Melalui HTTP (memerlukan server yang menjawab permintaan bersamaan)',
                                'off' => 'Jangan kirim',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Terjadi kesalahan!',
        'cancel' => 'Anda membatalkan pembayaran. Silakan coba lagi atau pilih metode pembayaran lain',
        'failure' => 'Maaf, Tabby tidak dapat menyetujui pembelian ini, silakan gunakan metode pembayaran lain untuk pesanan Anda',
        'not-available' => 'Maaf, Tabby tidak dapat menyetujui pembelian ini, silakan gunakan metode pembayaran lain untuk pesanan Anda',
        'order-amount-too-high' => 'Pembayaran Tabby tidak tersedia karena jumlahnya terlalu tinggi',
        'order-amount-low' => 'Pembayaran Tabby tidak tersedia karena jumlahnya terlalu rendah.',
        'not-enough-limit' => 'Limit tidak mencukupi',
        'currency-not-supported' => 'Tabby tidak dapat digunakan untuk membayar dalam mata uang ini. Ganti ke :currencies, atau pilih metode pembayaran lain.',

        'mock' => [
            'title' => 'Checkout Tabby (Simulasi)',
            'heading' => 'Checkout Tabby simulasi',
            'notice' => 'Mode Simulasi aktif, sehingga halaman ini menggantikan halaman checkout milik Tabby. Tidak ada yang dikirim ke Tabby dan tidak ada uang yang berpindah. Nonaktifkan Mode Simulasi sebelum beralih ke mode live.',
            'payment-id' => 'ID Pembayaran',
            'reference' => 'Referensi Pesanan',
            'status' => 'Status Pembayaran',
            'amount' => 'Jumlah yang Harus Dibayar',
            'choose' => 'Pilih skenario yang ingin Anda uji',
            'no-webhook' => 'Tidak ada webhook yang terdaftar, jadi gerbang simulasi tidak punya apa pun untuk dinotifikasi — persis seperti Tabby yang juga tidak akan punya. Pembayaran ditangkap oleh penangan notifikasi, jadi daftarkan satu di Tabby -> Webhook pada panel admin sebelum menguji alur uang.',
            'settled' => 'Apa yang dicatat oleh gerbang simulasi',
            'captured' => 'Penangkapan Dana',
            'refunded' => 'Pengembalian Dana',
            'deliver' => 'Kirim notifikasi otorisasi sekarang',
            'deliver-info' => 'Mengirim otorisasi yang akan dikirim oleh Tabby, seolah-olah tiba terlambat. Gunakan setelah skenario "notifikasi tidak pernah tiba" untuk memeriksa bahwa pengiriman yang terlambat tidak menangkap dana atau membuat faktur untuk kedua kalinya.',
            'delivered' => 'Notifikasi otorisasi telah dikirim. Periksa log dan pesanan untuk melihat apa yang dilakukan toko dengannya.',
            'tab-closed-done' => 'Pembeli tidak pernah kembali. Tabby telah menotifikasi toko — periksa apakah ada pesanan untuk pembayaran ini.',
            'unknown-payment' => 'Tidak ditemukan pembayaran Tabby simulasi untuk permintaan ini. Mungkin dibuat sebelum cache dibersihkan — mulai checkout lagi.',

            'scenarios' => [
                'approve' => 'Setujui pembayaran',
                'approve-info' => 'Perjalanan biasa: Tabby menotifikasi toko, lalu mengembalikan pembeli melalui URL sukses. Ini adalah urutan yang paling sering terjadi pada pembelian nyata.',
                'approve-tab-closed' => 'Setujui, lalu tutup tab',
                'approve-tab-closed-info' => 'Tabby menotifikasi toko tetapi pembeli tidak pernah kembali. Tabby mendokumentasikan ini sebagai kasus uji yang wajib — pembayaran tetap ditangkap, jadi periksa apakah toko akhirnya memiliki pesanan untuknya.',
                'approve-no-webhook' => 'Setujui, notifikasi tidak pernah tiba',
                'approve-no-webhook-info' => 'Pembeli kembali melalui URL sukses tetapi tidak ada yang dinotifikasi, seperti halnya pengiriman yang tertunda atau hilang. Kembalian browser harus menyelesaikan pembelian itu sendiri.',
                'approve-duplicate-webhook' => 'Setujui, notifikasi dikirim dua kali',
                'approve-duplicate-webhook-info' => 'Tabby memperingatkan bahwa peristiwa yang sama dapat dikirim dua kali. Pengiriman kedua tidak boleh menangkap dana, membuat faktur, atau menagih apa pun untuk kedua kalinya.',
                'reject' => 'Tolak pembayaran',
                'reject-info' => 'Membiarkan pembayaran berstatus REJECTED dan kembali melalui URL kegagalan, sama seperti Tabby menolak pembelian pada langkah OTP.',
                'cancel' => 'Batalkan pembayaran',
                'cancel-info' => 'Membiarkan pembayaran berstatus EXPIRED dan kembali melalui URL pembatalan, sama seperti pembeli yang meninggalkan Tabby dengan tombol kembali.',
                'unauthorized-return' => 'Kembali ke halaman sukses tanpa otorisasi',
                'unauthorized-return-info' => 'Kasus khusus: kembali melalui URL sukses saat pembayaran masih berstatus REJECTED, sehingga penangan sukses dapat diuji terhadap kembalian yang belum dibayar.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'Permintaan API gagal',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Webhook Tabby',
            'generate' => 'Buat Webhook',
            'generate-msg' => 'Webhook berhasil dibuat',
            'generate-error' => 'Pendaftaran webhook gagal. Periksa kunci Tabby dan pastikan URL notifikasi dapat diakses melalui HTTPS.',
            'datagrid' => [
                'id' => 'ID Webhook',
                'url' => 'URL Webhook',
                'code' => 'Kode',
                'env-status' => 'Tipe Webhook',
                'test' => 'Uji',
                'production' => 'Produksi',
                'created-at' => 'Dibuat Pada',
            ],
        ],
    ],
];
