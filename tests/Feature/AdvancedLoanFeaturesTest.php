<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\loan;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdvancedLoanFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return app(JwtService::class)->issueTokenPair($user)['access_token'];
    }

    private function buatBarang(int $stok = 5, string $nama = 'Speaker', string $kode = 'RAPMA-001'): Item
    {
        $category = Category::firstOrCreate(['nama_kategori' => 'Audio']);

        return Item::create([
            'category_id' => $category->id,
            'kode_barang' => $kode,
            'nama_barang' => $nama,
            'stok_total' => $stok,
            'stok_tersedia' => $stok,
            'kondisi' => 'baik',
        ]);
    }

    public function test_peminjam_dapat_mengajukan_beberapa_barang_sekaligus(): void
    {
        $speaker = $this->buatBarang(5, 'Speaker', 'RAPMA-001');
        $proyektor = $this->buatBarang(3, 'Proyektor', 'RAPMA-002');
        $peminjam = User::factory()->create(['role' => 'peminjam']);

        $response = $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $speaker->id), [
                'mulai' => now()->addDay()->toDateString(),
                'selesai' => now()->addDays(3)->toDateString(),
                'keperluan' => 'Acara besar',
                'items' => [
                    ['item_id' => $speaker->id, 'jumlah' => 2],
                    ['item_id' => $proyektor->id, 'jumlah' => 1],
                ],
            ]);

        $response->assertRedirectContains('https://wa.me/');
        $loan = loan::with('details')->firstOrFail();
        $this->assertCount(2, $loan->details);
        $this->assertSame(3, $speaker->fresh()->stok_tersedia);
        $this->assertSame(2, $proyektor->fresh()->stok_tersedia);
        $this->assertDatabaseHas('loan_status_histories', [
            'loan_id' => $loan->id,
            'status_ke' => 'pending',
        ]);
    }

    public function test_pengajuan_multi_barang_ditolak_bila_salah_satu_stok_kurang(): void
    {
        $speaker = $this->buatBarang(5, 'Speaker', 'RAPMA-001');
        $proyektor = $this->buatBarang(1, 'Proyektor', 'RAPMA-002');
        $peminjam = User::factory()->create(['role' => 'peminjam']);

        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $speaker->id), [
                'mulai' => now()->addDay()->toDateString(),
                'selesai' => now()->addDays(3)->toDateString(),
                'keperluan' => 'Acara besar',
                'items' => [
                    ['item_id' => $speaker->id, 'jumlah' => 2],
                    ['item_id' => $proyektor->id, 'jumlah' => 2],
                ],
            ])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('loans', 0);
        $this->assertSame(5, $speaker->fresh()->stok_tersedia);
        $this->assertSame(1, $proyektor->fresh()->stok_tersedia);
    }

    public function test_command_kedaluwarsa_membatalkan_pengajuan_pending_dan_mengembalikan_stok(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);

        $lama = loan::create([
            'user_id' => $peminjam->id,
            'tanggal_pinjam' => now()->addDay(),
            'tanggal_kembali_rencana' => now()->addDays(3),
            'status' => 'pending',
            'keperluan' => 'Lama',
        ]);
        $lama->details()->create(['item_id' => $item->id, 'jumlah_pinjam' => 2, 'kondisi_awal' => 'baik']);
        $item->decrement('stok_tersedia', 2);
        \Illuminate\Support\Facades\DB::table('loans')
            ->where('id', $lama->id)
            ->update(['created_at' => now()->subDays(5)]);

        $baru = loan::create([
            'user_id' => $peminjam->id,
            'tanggal_pinjam' => now()->addDay(),
            'tanggal_kembali_rencana' => now()->addDays(3),
            'status' => 'pending',
            'keperluan' => 'Baru',
        ]);
        $baru->details()->create(['item_id' => $item->id, 'jumlah_pinjam' => 1, 'kondisi_awal' => 'baik']);
        $item->decrement('stok_tersedia', 1);

        Artisan::call('loans:expire-pending', ['--days' => 3]);

        $this->assertSame('dibatalkan', $lama->fresh()->status);
        $this->assertNotNull($lama->fresh()->dibatalkan_pada);
        $this->assertSame('pending', $baru->fresh()->status);
        $this->assertSame(4, $item->fresh()->stok_tersedia);
        $this->assertDatabaseHas('loan_status_histories', [
            'loan_id' => $lama->id,
            'status_ke' => 'dibatalkan',
            'user_id' => null,
        ]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $peminjam->id]);
    }

    public function test_command_pengingat_mengirim_notifikasi_terlambat_sekali_sehari(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $loan = loan::create([
            'user_id' => $peminjam->id,
            'tanggal_pinjam' => now()->subDays(5),
            'tanggal_kembali_rencana' => now()->subDays(2),
            'status' => 'disetujui',
            'keperluan' => 'Telat',
        ]);
        $loan->details()->create(['item_id' => $item->id, 'jumlah_pinjam' => 1, 'kondisi_awal' => 'baik']);

        Artisan::call('loans:send-overdue-reminders');

        $this->assertNotNull($loan->fresh()->overdue_reminded_at);
        $this->assertDatabaseCount('notifications', 1);

        Artisan::call('loans:send-overdue-reminders');
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_alur_pengembalian_dua_arah_denda_kondisi_dan_notifikasi(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $admin = User::factory()->create(['role' => 'admin']);
        $tokenPeminjam = $this->tokenFor($peminjam);
        $tokenAdmin = $this->tokenFor($admin);

        $this->withToken($tokenPeminjam)->post(route('pinjam.kirim', $item->id), [
            'mulai' => now()->toDateString(),
            'selesai' => now()->addDay()->toDateString(),
            'jumlah' => 1,
            'keperluan' => 'Acara',
        ]);
        $loan = loan::firstOrFail();
        $this->withToken($tokenAdmin)
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'disetujui'])
            ->assertOk();

        // Buat peminjaman melewati jatuh tempo.
        $loan->update([
            'tanggal_pinjam' => now()->subDays(5),
            'tanggal_kembali_rencana' => now()->subDays(2),
        ]);

        // Peminjam mengajukan pengembalian.
        $this->withToken($tokenPeminjam)
            ->post(route('profil.peminjaman.kembalikan', $loan->id), ['catatan_pengembalian' => 'Sudah kembali'])
            ->assertRedirect();
        $this->assertNotNull($loan->fresh()->pengembalian_diajukan_pada);
        $this->assertSame('Sudah kembali', $loan->fresh()->catatan_pengembalian);

        // Peminjam mengajukan perpanjangan.
        $this->withToken($tokenPeminjam)
            ->post(route('profil.peminjaman.perpanjang', $loan->id), [
                'tanggal_kembali_diminta' => now()->addDays(2)->toDateString(),
                'alasan_perpanjangan' => 'Acara berlanjut',
            ])
            ->assertRedirect();
        $this->assertNotNull($loan->fresh()->perpanjangan_diajukan_pada);

        $detail = $loan->details()->firstOrFail();
        $this->withToken($tokenAdmin)
            ->putJson("/admin/peminjaman/{$loan->id}", [
                'status' => 'selesai',
                'tanggal_kembali_aktual' => now()->toDateTimeString(),
                'details' => [
                    ['id' => $detail->id, 'kondisi_kembali' => 'rusak_berat', 'catatan' => 'Pecah'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $loan->refresh();
        $this->assertNotNull($loan->tanggal_kembali_aktual);
        $this->assertGreaterThan(0, $loan->denda);
        $this->assertSame('rusak_berat', $item->fresh()->kondisi);
        $this->assertSame(5, $item->fresh()->stok_tersedia);
        $this->assertDatabaseHas('loan_status_histories', [
            'loan_id' => $loan->id,
            'status_ke' => 'selesai',
            'user_id' => $admin->id,
        ]);
        // Notifikasi status untuk peminjam (disetujui + selesai).
        $this->assertGreaterThanOrEqual(2, $peminjam->notifications()->count());
    }

    public function test_laporan_peminjaman_dan_export_excel_dapat_dibuka(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam', 'name' => 'Andi Wijaya']);
        $admin = User::factory()->create(['role' => 'admin']);
        $loan = loan::create([
            'user_id' => $peminjam->id,
            'tanggal_pinjam' => now(),
            'tanggal_kembali_rencana' => now()->addDays(2),
            'status' => 'disetujui',
            'keperluan' => 'Acara kampus',
        ]);
        $loan->details()->create(['item_id' => $item->id, 'jumlah_pinjam' => 2, 'kondisi_awal' => 'baik']);

        $token = $this->tokenFor($admin);

        $this->withToken($token)->get(route('panel.peminjaman.report'))
            ->assertOk()
            ->assertSee('Laporan Peminjaman')
            ->assertSee('Andi Wijaya')
            ->assertSee('Speaker');

        $excel = $this->withToken($token)
            ->get(route('panel.peminjaman.export', ['format' => 'excel']));
        $excel->assertOk();
        $this->assertStringContainsString('Andi Wijaya', $excel->streamedContent());
    }

    public function test_upload_gambar_barang_dan_export_user_csv(): void
    {
        $category = Category::create(['nama_kategori' => 'Audio']);
        $admin = User::factory()->create(['role' => 'admin']);
        $peminjam = User::factory()->create(['role' => 'peminjam', 'name' => 'Budi Santoso']);
        $token = $this->tokenFor($admin);

        // PNG 1x1 valid agar lolos validasi image tanpa butuh ekstensi GD.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('speaker.png', $png);

        $response = $this->withToken($token)->post('/admin/barang', [
            'category_id' => $category->id,
            'kode_barang' => 'RAPMA-099',
            'nama_barang' => 'Speaker Baru',
            'stok_total' => 2,
            'stok_tersedia' => 2,
            'kondisi' => 'baik',
            'gambar' => $file,
        ]);

        $response->assertCreated()->assertJsonPath('data.nama_barang', 'Speaker Baru');
        $item = Item::where('kode_barang', 'RAPMA-099')->firstOrFail();
        $this->assertNotNull($item->gambar);
        $path = public_path('uploads/'.$item->gambar);
        $this->assertFileExists($path);

        $csv = $this->withToken($token)->get(route('panel.user.export'));
        $csv->assertOk();
        $this->assertStringContainsString('Budi Santoso', $csv->streamedContent());

        @unlink($path);
    }

    public function test_mutasi_stok_tercatat_dan_halaman_riwayat_stok_dapat_dibuka(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $admin = User::factory()->create(['role' => 'admin']);
        $tokenPeminjam = $this->tokenFor($peminjam);

        $this->withToken($tokenPeminjam)->post(route('pinjam.kirim', $item->id), [
            'mulai' => now()->addDay()->toDateString(),
            'selesai' => now()->addDays(3)->toDateString(),
            'jumlah' => 2,
            'keperluan' => 'Acara',
        ]);
        $loan = loan::firstOrFail();

        $this->assertDatabaseHas('stock_movements', [
            'item_id' => $item->id,
            'loan_id' => $loan->id,
            'tipe' => 'keluar',
            'stok_sebelum' => 5,
            'stok_sesudah' => 3,
            'jumlah' => -2,
        ]);

        $this->withToken($tokenPeminjam)->post(route('profil.peminjaman.cancel', $loan->id));

        $this->assertDatabaseHas('stock_movements', [
            'item_id' => $item->id,
            'loan_id' => $loan->id,
            'tipe' => 'masuk',
            'stok_sebelum' => 3,
            'stok_sesudah' => 5,
            'jumlah' => 2,
        ]);

        $this->withToken($this->tokenFor($admin))
            ->get(route('panel.stok.index'))
            ->assertOk()
            ->assertSee('Riwayat Stok Barang')
            ->assertSee('Speaker')
            ->assertSee('Dibatalkan oleh peminjam');
    }

    public function test_notifikasi_dapat_dibaca_dan_ditandai(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->withToken($this->tokenFor($peminjam))->post(route('pinjam.kirim', $item->id), [
            'mulai' => now()->addDay()->toDateString(),
            'selesai' => now()->addDays(2)->toDateString(),
            'jumlah' => 1,
            'keperluan' => 'Acara',
        ]);
        $loan = loan::firstOrFail();

        $this->withToken($this->tokenFor($admin))
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'disetujui'])
            ->assertOk();

        $notification = $peminjam->notifications()->firstOrFail();

        $this->withToken($this->tokenFor($peminjam))
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Status Peminjaman Diperbarui');

        $this->withToken($this->tokenFor($peminjam))
            ->post(route('notifikasi.baca', $notification->id))
            ->assertRedirect(route('profil.peminjaman.show', $loan->id));

        $this->assertNotNull($notification->fresh()->read_at);

        $this->withToken($this->tokenFor($peminjam))
            ->post(route('notifikasi.baca-semua'))
            ->assertRedirect();
    }
}
