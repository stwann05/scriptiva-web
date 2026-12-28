<x-layout title="Kebijakan Privasi" description="Kebijakan privasi Scriptiva tentang pengumpulan, penggunaan, dan perlindungan data klien.">
    <x-page-header title="Kebijakan Privasi" eyebrow="Legal" lead="Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}" />

    <section class="py-16">
        <div class="container-page prose-scriptiva max-w-3xl">
            <p><em>Draf awal — mohon ditinjau oleh penasihat hukum sebelum dipublikasikan, termasuk penyesuaian dengan UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.</em></p>

            <h2>1. Data yang kami kumpulkan</h2>
            <p>Nama, email, nomor WhatsApp, institusi, jenjang studi, serta informasi penelitian yang Anda kirim melalui formulir konsultasi atau saat proses layanan.</p>

            <p>Untuk pendaftaran kelas atau webinar, kami juga mengumpulkan program studi, semester, pilihan paket, riwayat pesanan, persetujuan pemrosesan data, dan bukti transfer yang Anda unggah. Bukti transfer hanya digunakan untuk verifikasi pembayaran dan dapat diakses oleh Super Admin serta Supervisor.</p>

            <p>Untuk statistik kunjungan website, sistem mencatat pengenal sesi dalam bentuk hash serta waktu kunjungan. Statistik ini tidak menyimpan alamat IP, nama, atau nomor WhatsApp pengunjung dan hanya ditampilkan kepada pengguna panel admin yang berwenang.</p>

            <h2>2. Tujuan penggunaan</h2>
            <ul>
                <li>Menghubungi Anda terkait permintaan konsultasi.</li>
                <li>Menjalankan layanan pendampingan sesuai kesepakatan.</li>
                <li>Mengirim informasi administratif (tagihan, jadwal).</li>
                <li>Mengelola pendaftaran webinar, memverifikasi pembayaran, dan menghubungi peserta terkait kelas yang dipilih.</li>
                <li>Menghitung kunjungan website berdasarkan sesi untuk memantau penggunaan website.</li>
            </ul>

            <h2>3. Kerahasiaan naskah & data penelitian</h2>
            <p>Naskah dan data penelitian hanya diakses oleh konsultan yang menangani dan tidak dipublikasikan, dijual, atau dibagikan kepada pihak ketiga.</p>

            <h2>4. Penyimpanan & keamanan</h2>
            <p>Data disimpan pada server dengan akses terbatas dan dihapus atau dianonimkan setelah periode retensi yang wajar setelah layanan selesai.</p>

            <h2>5. Hak Anda</h2>
            <p>Anda dapat meminta akses, koreksi, atau penghapusan data pribadi dengan menghubungi <a href="mailto:{{ config('scriptiva.company.email') }}">{{ config('scriptiva.company.email') }}</a>.</p>

            <h2>6. Testimoni</h2>
            <p>Testimoni hanya ditampilkan dengan izin tertulis klien dan dapat ditarik kembali kapan saja.</p>
        </div>
    </section>
</x-layout>
