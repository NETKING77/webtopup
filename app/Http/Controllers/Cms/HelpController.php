<?php

namespace App\Http\Controllers\Cms;

use App\Actions\Cms\Help\SaveHelpInternalNotesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\UpdateHelpInternalNotesRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HelpController extends Controller
{
    public function index(Request $request): Response
    {
        $setting = getSetting();
        $settingData = is_array($setting) ? $setting : [];
        $adminHelp = is_array($settingData['admin_help'] ?? null)
            ? $settingData['admin_help']
            : [];

        $isSuperadmin = $request->user()?->hasRole('superadmin') ?? false;

        $guides = array_values(array_filter(
            $this->guides(),
            fn (array $guide): bool => $isSuperadmin || ! $guide['superadmin_only'],
        ));

        return Inertia::render('cms/help/Index', [
            'isSuperadmin' => $isSuperadmin,
            'storeSupport' => [
                'title' => (string) ($settingData['title'] ?? ''),
                'email' => (string) ($settingData['email'] ?? ''),
                'phone' => (string) ($settingData['phone'] ?? ''),
                'cs' => (string) ($settingData['cs'] ?? ''),
            ],
            'internalSupport' => [
                'pic_name' => (string) ($adminHelp['pic_name'] ?? ''),
                'pic_role' => (string) ($adminHelp['pic_role'] ?? ''),
                'pic_phone' => (string) ($adminHelp['pic_phone'] ?? ''),
                'pic_email' => (string) ($adminHelp['pic_email'] ?? ''),
                'operational_hours' => (string) ($adminHelp['operational_hours'] ?? ''),
                'team_notes' => (string) ($adminHelp['team_notes'] ?? ''),
                'updated_at' => $adminHelp['updated_at'] ?? null,
                'updated_by' => $adminHelp['updated_by'] ?? null,
            ],
            'guides' => $guides,
            'technicalTools' => $isSuperadmin ? [
                [
                    'title' => 'Log Aplikasi (Read-Only)',
                    'description' => 'Periksa log error server, callback payment, dan proses provider dalam mode baca-saja.',
                    'url' => route('cms.logs'),
                    'external' => true,
                    'icon' => 'FileText',
                ],
                [
                    'title' => 'Pengaturan Website',
                    'description' => 'Ubah informasi toko, kontak CS publik, template WhatsApp, rekening manual, dan mode pemeliharaan.',
                    'url' => route('cms.setting.index'),
                    'external' => false,
                    'icon' => 'Settings',
                ],
            ] : [],
        ]);
    }

    public function updateInternalNotes(
        UpdateHelpInternalNotesRequest $request,
        SaveHelpInternalNotesAction $action,
    ): RedirectResponse {
        $action->handle($request->validated(), $request->user());

        return back();
    }

    /**
     * Structured built-in SOP guides aligned with GGstore CMS modules.
     *
     * @return array<int, array{
     *     id: string,
     *     category: string,
     *     title: string,
     *     summary: string,
     *     keywords: array<int, string>,
     *     steps: array<int, string>,
     *     superadmin_only: bool,
     * }>
     */
    private function guides(): array
    {
        return [
            [
                'id' => 'topup-orders',
                'category' => 'Pesanan',
                'title' => 'Menangani Pesanan Top Up & Validasi Pembayaran',
                'summary' => 'Alur pemeriksaan pesanan top up otomatis, validasi bukti transfer manual, dan pengarsipan pesanan selesai.',
                'keywords' => ['order', 'topup', 'validasi', 'bukti bayar', 'transfer', 'arsip', 'payment'],
                'steps' => [
                    'Buka menu Pesanan Top Up atau pantau tabel antrean di Dasbor untuk melihat pesanan yang menunggu verifikasi.',
                    'Untuk pembayaran transfer manual, buka detail pesanan lalu periksa nominal dan bukti pembayaran sebelum menekan validasi.',
                    'Jika bukti bayar valid, setujui pembayaran agar pesanan diproses; jika tidak sesuai, tolak agar pelanggan menerima notifikasi penolakan.',
                    'Arsipkan pesanan yang sudah tuntas secara berkala agar daftar pesanan aktif tetap ringkas (tetap dapat dilihat di Arsip Pesanan).',
                ],
                'superadmin_only' => false,
            ],
            [
                'id' => 'gift-orders',
                'category' => 'Pesanan',
                'title' => 'Alur Pengelolaan Pesanan Hadiah (Gift Order)',
                'summary' => 'Tahapan validasi pembayaran, pengiriman pertemanan, pembaruan progres, dan notifikasi pelanggan untuk pesanan hadiah.',
                'keywords' => ['gift', 'hadiah', 'pertemanan', 'progres', 'notifikasi', 'whatsapp'],
                'steps' => [
                    'Buka menu Pesanan Hadiah dan periksa pesanan baru yang berstatus menunggu verifikasi pembayaran.',
                    'Validasi bukti pembayaran terlebih dahulu melalui halaman detail atau validasi pembayaran.',
                    'Perbarui progres pengiriman (permintaan pertemanan, konfirmasi pelanggan, hingga pengiriman hadiah) di kartu progres detail pesanan.',
                    'Gunakan fitur kirim notifikasi pada halaman detail pesanan untuk memberi kabar terbaru ke pelanggan sesuai tahap progres.',
                ],
                'superadmin_only' => false,
            ],
            [
                'id' => 'live-chat-cs',
                'category' => 'Layanan Pelanggan',
                'title' => 'Operasional Live Chat CS & Balasan Cepat',
                'summary' => 'Panduan menangani chat pelanggan yang diteruskan dari asisten AI dan menjaga respons tim tetap konsisten.',
                'keywords' => ['chat', 'cs', 'live chat', 'pelanggan', 'template', 'ai', 'balasan'],
                'steps' => [
                    'Buka menu Live Chat CS untuk melihat daftar percakapan pelanggan yang membutuhkan penanganan admin.',
                    'Verifikasi ID Pesanan/Invoice pelanggan sebelum memberikan status transaksi atau tindak lanjut.',
                    'Manfaatkan template balasan cepat untuk pertanyaan berulang agar respon lebih cepat dan seragam.',
                    'Perbarui status percakapan setelah kendala pelanggan selesai ditangani.',
                ],
                'superadmin_only' => false,
            ],
            [
                'id' => 'web-content',
                'category' => 'Konten Web',
                'title' => 'Mengelola Banner, FAQ, dan Voucher Promo',
                'summary' => 'Cara memperbarui tampilan promosi, daftar pertanyaan umum pelanggan, dan kode voucher di menu Web.',
                'keywords' => ['web', 'banner', 'slider', 'faq', 'voucher', 'promo', 'diskon'],
                'steps' => [
                    'Gunakan menu Web → Banner untuk mengganti atau menjadwalkan gambar promo di halaman utama toko.',
                    'Tambahkan atau perbarui jawaban kendala umum pelanggan pada menu Web → FAQ agar pelanggan mudah menemukan informasi.',
                    'Buat dan kelola kode diskon melalui menu Web → Voucher, lalu pastikan status aktif dan batas penggunaannya sesuai promo.',
                ],
                'superadmin_only' => false,
            ],
            [
                'id' => 'team-escalation',
                'category' => 'SOP Tim',
                'title' => 'Prosedur Eskalasi Kendala ke PIC / Teknis',
                'summary' => 'Daftar informasi wajib yang perlu disiapkan admin sebelum menghubungi pemilik atau PIC teknis.',
                'keywords' => ['eskalasi', 'lapor', 'error', 'gagal', 'pic', 'teknis', 'kendala', 'sop'],
                'steps' => [
                    'Catat Nomor/Referensi Pesanan, nama produk, nominal transaksi, dan waktu kejadian.',
                    'Sertakan metode pembayaran yang digunakan serta tangkapan layar bukti bayar atau pesan error yang muncul.',
                    'Pastikan apakah kendala terjadi pada satu pesanan saja atau berdampak ke banyak pesanan sekaligus.',
                    'Kirim laporan ringkas ke kontak PIC / Teknis Internal yang tercantum di bagian atas halaman ini.',
                ],
                'superadmin_only' => false,
            ],
            [
                'id' => 'manual-topup-and-ppob',
                'category' => 'Operasional Lanjutan',
                'title' => 'Pesanan Top Up Manual & Sinkronisasi Katalog PPOB',
                'summary' => 'Pengelolaan pesanan top up manual, kategori/merek/produk PPOB, serta impor katalog Digiflazz.',
                'keywords' => ['manual', 'ppob', 'digiflazz', 'migrasi', 'produk', 'merek', 'kategori', 'harga'],
                'steps' => [
                    'Gunakan menu Pesanan Top Up Manual untuk memperbarui progres dan mengirim notifikasi pada pesanan yang diproses manual.',
                    'Kelola struktur katalog melalui menu PPOB (Kategori, Merek, dan Produk) serta periksa margin/harga jual secara berkala.',
                    'Gunakan menu PPOB → Migrasi Produk saat perlu menyinkronkan atau mengimpor produk baru dari Digiflazz.',
                ],
                'superadmin_only' => true,
            ],
            [
                'id' => 'settings-and-access',
                'category' => 'Teknis & Sistem',
                'title' => 'Pengaturan Website, Mode Pemeliharaan & Manajemen Akses',
                'summary' => 'Panduan konfigurasi identitas toko, template pesan, mode pemeliharaan, serta pengaturan peran pengguna CMS.',
                'keywords' => ['pengaturan', 'setting', 'maintenance', 'pemeliharaan', 'role', 'peran', 'hak akses', 'user'],
                'steps' => [
                    'Buka menu Pengaturan untuk memperbarui identitas toko, kontak CS publik, template WhatsApp, dan detail rekening transfer manual.',
                    'Aktifkan tab Pemeliharaan hanya saat perbaikan besar sedang berlangsung, lalu nonaktifkan kembali segera setelah selesai.',
                    'Gunakan menu Manajemen (Pengguna, Peran, Hak Akses, Menu) untuk membatasi akses admin sesuai tugas operasional.',
                ],
                'superadmin_only' => true,
            ],
            [
                'id' => 'application-logs',
                'category' => 'Teknis & Sistem',
                'title' => 'Pemeriksaan Log Aplikasi & Tindak Lanjut Error',
                'summary' => 'Cara memeriksa error sistem, callback pembayaran, atau respons provider melalui Log Viewer khusus Superadmin.',
                'keywords' => ['log', 'error', 'callback', 'exception', 'debug', 'server', 'superadmin'],
                'steps' => [
                    'Buka menu Log di bagian bawah sidebar (atau lewat kartu Akses Teknis di halaman ini) untuk meninjau catatan error terbaru.',
                    'Filter berdasarkan tanggal dan waktu kejadian yang dilaporkan admin untuk menemukan pesan error yang relevan.',
                    'Log Viewer berjalan dalam mode baca-saja untuk keamanan; pembersihan atau rotasi file log dilakukan langsung dari server/cPanel.',
                ],
                'superadmin_only' => true,
            ],
        ];
    }
}
