<?php

namespace Database\Seeders;

use App\Models\Setting\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! Setting::first()) {
            Setting::create([
                'value' => [
                    'title' => 'TopupWok',
                    'email' => 'support@topupwok.id',
                    'phone' => '+62 812-3456-7890',
                    'logo' => '/favicon.svg',
                    'icon' => '/apple-touch-icon.png',
                    'favicon' => '/favicon.svg',
                    'footer_logo' => '',
                    'privacy_policy' => '<p>Kebijakan privasi akan segera diperbarui.</p>',
                    'terms' => '<p>Syarat dan ketentuan akan segera diperbarui.</p>',
                    'footer_description' => 'Platform top up game terpercaya dengan harga terjangkau dan proses cepat. Layanan 24/7 untuk kepuasan pelanggan.',
                    'cs' => 'https://wa.me/6281234567890',
                    'social_whatsapp' => '',
                    'social_instagram' => '',
                    'social_facebook' => '',
                    'social_x' => '',
                    'template_checkout' => '🎉 Terima kasih telah melakukan pembelian di {app_name}!
🎮 Berikut adalah detail pesanan Anda:
- 🆔 ID Pesanan: *{order_id}*
- 🛒 Produk: *{product}*
- 🧾 Total: *{total}*

Silakan lakukan pembayaran sesuai dengan metode yang Anda pilih melalui tautan berikut:
{link}

Jika Anda memiliki pertanyaan, jangan ragu untuk menghubungi kami di {cs_link}. Kami siap membantu Anda!',
                    'template_payment_confirmation' => '📢 Konfirmasi Pembayaran Diterima!
Halo *{customer_name}*, kami telah menerima konfirmasi pembayaran Anda untuk pesanan *{order_id}*. Terima kasih atas pembelian Anda di {app_name}!
Detail pesanan Anda dapat dilihat pada tautan berikut:
{link}

Pesanan Anda akan segera kami proses. Jika ada pertanyaan, silakan hubungi kami di {cs_link}.',
                    'template_payment_rejected' => '⚠️ Konfirmasi Pembayaran Ditolak
Halo *{customer_name}*, kami menyesal memberitahukan bahwa konfirmasi pembayaran Anda untuk pesanan *{order_id}* telah ditolak.
Silakan periksa kembali detail pembayaran Anda dan coba lagi.
Detail pesanan Anda dapat dilihat pada tautan berikut:
{link}

Jika Anda memerlukan bantuan, jangan ragu untuk menghubungi kami di {cs_link}. Kami siap membantu Anda!',
                    'template_order_completed' => '✅ Pesanan Berhasil Diproses!
Halo *{customer_name}*, pesanan Anda dengan ID *{order_id}* telah berhasil diproses. Terima kasih telah berbelanja di {app_name}!
Detail pesanan Anda dapat dilihat pada tautan berikut:
{link}

Jika Anda memiliki pertanyaan lebih lanjut, silakan hubungi kami di {cs_link}. Kami siap membantu Anda!',
                    'template_order_failed' => '❌ Pesanan Gagal Diproses
Halo *{customer_name}*, kami menyesal memberitahukan bahwa pesanan Anda dengan ID *{order_id}* gagal diproses.
Detail pesanan Anda dapat dilihat pada tautan berikut:
{link}

Silakan coba melakukan pembelian kembali. Jika Anda memerlukan bantuan, jangan ragu untuk menghubungi kami di {cs_link}.',
                    'template_gift_order_admin_friend_request' => '🎁 Permintaan Penambahan Teman untuk Pesanan Hadiah *{order_id}*
Halo *{customer_name}*, untuk memproses pesanan hadiah Anda, kami telah mengirimkan permintaan pertemanan ke akun penerima hadiah.
Silakan konfirmasi penambahan teman tersebut dengan mengirimkan bukti tangkapan layar penerimaan permintaan pertemanan kepada kami di {cs_link}.
Terima kasih atas kerja samanya!',
                    'template_gift_order_user_friend_confirmation' => '✅ Konfirmasi Penambahan Teman untuk Pesanan Hadiah *{order_id}*
Halo *{customer_name}*, terima kasih telah mengonfirmasi penambahan teman pada pesanan hadiah Anda.
Kami akan segera memproses pengiriman hadiah Anda. Silakan tunggu 7 hari kerja untuk pengiriman hadiah Anda.
Jika Anda memiliki pertanyaan lebih lanjut, silakan hubungi kami di {cs_link}. Kami siap membantu Anda!',
                    'template_gift_order_completion' => '🎉 Pesanan Hadiah Selesai!
Halo *{customer_name}*, hadiah untuk pesanan hadiah Anda dengan ID *{order_id}* telah berhasil dikirimkan kepada penerima.
Terima kasih telah mempercayakan pembelian hadiah Anda kepada {app_name}!
Jika Anda memiliki pertanyaan lebih lanjut, silakan hubungi kami di {cs_link}. Kami siap membantu Anda!',
                    'manual_transfer_bank' => 'Bank BCA',
                    'manual_transfer_bank_logo' => '/images/MANDIRI.svg',
                    'manual_transfer_account_name' => 'PT TopupWok Indonesia',
                    'manual_transfer_account_number' => '1234567890',
                    'manual_transfer_type' => 'rekening', // rekening/qris
                    'maintenance_status' => 'inactive',
                    'maintenance_title' => 'Sistem Sedang Dalam Pemeliharaan',
                    'maintenance_description' => '<p>Mohon maaf, saat ini sistem sedang dalam perbaikan rutin. Silakan kembali lagi nanti.</p>',
                    'maintenance_image' => '',
                    'providers' => [
                        'digiflazz' => true,
                        'gift' => true,
                    ],
                ],
            ]);
        }
    }
}
