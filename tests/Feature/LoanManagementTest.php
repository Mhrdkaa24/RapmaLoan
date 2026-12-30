<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\loan;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanManagementTest extends TestCase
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
            'ikon' => '🔊',
            'deskripsi' => 'Deskripsi '.$nama,
            'stok_total' => $stok,
            'stok_tersedia' => $stok,
            'kondisi' => 'baik',
        ]);
    }

    private function dataPinjam(int $jumlah = 2): array
    {
        return [
            'mulai' => now()->addDay()->toDateString(),
            'selesai' => now()->addDays(3)->toDateString(),
            'jumlah' => $jumlah,
            'keperluan' => 'Acara kampus',
        ];
    }

    public function test_katalog_dan_detail_menggunakan_data_dari_database(): void
    {
        $item = $this->buatBarang();
        $itemLain = $this->buatBarang(2, 'Proyektor', 'RAPMA-002');

        $this->get('/')->assertOk()->assertSee('Speaker');
        $this->get('/katalog')->assertOk()->assertSee('Speaker')->assertSee('Proyektor');
        $this->get('/katalog?cari=Proyektor')->assertOk()->assertSee('Proyektor')->assertDontSee('RAPMA-001');
        $this->get('/katalog?kategori=Audio')->assertOk()->assertSee('Proyektor');
        $this->get(route('detail', $itemLain->id))->assertOk()->assertSee('Proyektor')->assertSee('RAPMA-002');
    }

    public function test_admin_dan_developer_tidak_dapat_mengajukan_peminjaman(): void
    {
        $item = $this->buatBarang(5);

        foreach (['admin', 'developer'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $token = $this->tokenFor($user);

            $this->withToken($token)->get(route('pinjam', $item->id))->assertForbidden();
            $this->withToken($token)->post(route('pinjam.kirim', $item->id), $this->dataPinjam())->assertForbidden();
        }

        $this->assertSame(0, loan::count());
        $this->assertSame(5, $item->fresh()->stok_tersedia);
    }

    public function test_tamu_harus_login_sebelum_mengisi_form_pinjam(): void
    {
        $item = $this->buatBarang();

        $this->get(route('pinjam', $item->id))->assertRedirect(route('masuk', ['lanjut' => $item->id]));
        $this->post(route('pinjam.kirim', $item->id), $this->dataPinjam())
            ->assertRedirect(route('masuk', ['lanjut' => $item->id]));
    }

    public function test_peminjam_dapat_menyimpan_pengajuan_dan_diarahkan_ke_whatsapp(): void
    {
        config(['rapma.admin_wa' => '081234567890']);
        $item = $this->buatBarang(5);
        $user = User::factory()->create([
            'role' => 'peminjam',
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'no_hp' => '081298765432',
        ]);

        $response = $this->withToken($this->tokenFor($user))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));

        $response->assertRedirectContains('https://wa.me/6281234567890?text=');
        $location = $response->headers->get('Location');

        $this->assertStringContainsString(rawurlencode('Andi Wijaya (andi@example.com, 081298765432)'), $location);
        $this->assertStringContainsString(rawurlencode('Speaker (RAPMA-001) x2'), $location);
        $this->assertStringContainsString(rawurlencode('Keperluan: Acara kampus'), $location);
        $this->assertStringContainsString(rawurlencode(now()->addDay()->toDateString()), $location);

        $loan = loan::with('details')->first();
        $this->assertNotNull($loan);
        $this->assertSame($user->id, $loan->user_id);
        $this->assertSame('pending', $loan->status);
        $this->assertSame('Acara kampus', $loan->keperluan);
        $this->assertCount(1, $loan->details);
        $this->assertSame($item->id, $loan->details->first()->item_id);
        $this->assertSame(2, $loan->details->first()->jumlah_pinjam);
        $this->assertSame('baik', $loan->details->first()->kondisi_awal);
        $this->assertSame(3, $item->fresh()->stok_tersedia);
    }

    public function test_pengajuan_ditolak_bila_stok_tidak_cukup_atau_tanggal_salah(): void
    {
        $item = $this->buatBarang(2);
        $user = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($user);

        $this->withToken($token)
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(5))
            ->assertSessionHasErrors('jumlah');

        $this->withToken($token)
            ->post(route('pinjam.kirim', $item->id), [
                'mulai' => now()->addDays(3)->toDateString(),
                'selesai' => now()->addDay()->toDateString(),
                'jumlah' => 1,
                'keperluan' => 'Acara',
            ])
            ->assertSessionHasErrors('selesai');

        $this->assertDatabaseCount('loans', 0);
        $this->assertSame(2, $item->fresh()->stok_tersedia);
    }

    public function test_admin_dapat_melihat_semua_dan_detail_peminjaman(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create([
            'role' => 'peminjam',
            'name' => 'Budi Santoso',
        ]);
        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));

        $loan = loan::first();
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $this->withToken($token)
            ->getJson('/admin/peminjaman')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Budi Santoso')
            ->assertJsonPath('data.0.details.0.item.nama_barang', 'Speaker')
            ->assertJsonPath('data.0.status', 'pending');

        $this->withToken($token)
            ->getJson('/admin/peminjaman?status=selesai')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($token)
            ->getJson("/admin/peminjaman/{$loan->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $loan->id)
            ->assertJsonPath('data.keperluan', 'Acara kampus');
    }

    public function test_peminjam_tidak_boleh_mengakses_manajemen_peminjaman(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($peminjam);

        $this->withToken($token)->post(route('pinjam.kirim', $item->id), $this->dataPinjam(1));
        $loan = loan::first();

        $this->withToken($token)->getJson('/admin/peminjaman')->assertForbidden();
        $this->withToken($token)->getJson("/admin/peminjaman/{$loan->id}")->assertForbidden();
        $this->withToken($token)->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'disetujui'])->assertForbidden();
        $this->withToken($token)->deleteJson("/admin/peminjaman/{$loan->id}")->assertForbidden();
    }

    public function test_admin_dapat_memperbarui_status_dan_stok_barang_menyesuaikan(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));

        $loan = loan::first();
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $this->assertSame(3, $item->fresh()->stok_tersedia);

        // pending -> disetujui: stok tetap dikurangi.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'disetujui'])
            ->assertOk()
            ->assertJsonPath('data.status', 'disetujui');
        $this->assertSame(3, $item->fresh()->stok_tersedia);

        // disetujui -> selesai: barang kembali, stok pulih dan tanggal aktual terisi.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", [
                'status' => 'selesai',
                'catatan_admin' => 'Sudah dikembalikan lengkap.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('data.catatan_admin', 'Sudah dikembalikan lengkap.');
        $this->assertSame(5, $item->fresh()->stok_tersedia);
        $this->assertNotNull($loan->fresh()->tanggal_kembali_aktual);

        // selesai -> ditolak: stok tetap.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'ditolak'])
            ->assertOk();
        $this->assertSame(5, $item->fresh()->stok_tersedia);
    }

    public function test_admin_tidak_dapat_mengaktifkan_kembali_peminjaman_bila_stok_tidak_cukup(): void
    {
        $item = $this->buatBarang(1);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(1));
        $loan = loan::first();

        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        // Selesaikan peminjaman pertama -> stok kembali 1.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'selesai'])
            ->assertOk();

        // Peminjam lain memakai stok tersebut.
        $peminjam2 = User::factory()->create(['role' => 'peminjam']);
        $this->withToken($this->tokenFor($peminjam2))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(1));
        $this->assertSame(0, $item->fresh()->stok_tersedia);

        // Peminjaman pertama tidak bisa diaktifkan kembali karena stok habis.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'pending'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->assertSame(0, $item->fresh()->stok_tersedia);
    }

    public function test_admin_dapat_menghapus_peminjaman_dan_stok_kembali(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));

        $loan = loan::first();
        $this->assertSame(3, $item->fresh()->stok_tersedia);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->withToken($this->tokenFor($admin))
            ->deleteJson("/admin/peminjaman/{$loan->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Peminjaman berhasil dihapus.');

        $this->assertDatabaseMissing('loans', ['id' => $loan->id]);
        $this->assertDatabaseCount('loan_details', 0);
        $this->assertSame(5, $item->fresh()->stok_tersedia);
    }

    public function test_peminjam_dapat_melihat_detail_dan_membatalkan_pengajuan_pending(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($peminjam);

        $this->withToken($token)->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));
        $loan = loan::firstOrFail();
        $this->assertSame(3, $item->fresh()->stok_tersedia);

        $this->withToken($token)->get(route('profil.peminjaman.show', $loan->id))
            ->assertOk()
            ->assertSee('Detail Peminjaman')
            ->assertSee('Acara kampus')
            ->assertSee('Batalkan Pengajuan');

        $this->withToken($token)->post(route('profil.peminjaman.cancel', $loan->id))
            ->assertRedirect(route('profil.peminjaman.show', $loan->id))
            ->assertSessionHas('status', 'Pengajuan peminjaman berhasil dibatalkan.');

        $loan->refresh();
        $this->assertSame('dibatalkan', $loan->status);
        $this->assertNotNull($loan->dibatalkan_pada);
        $this->assertSame(5, $item->fresh()->stok_tersedia);
        $this->assertDatabaseHas('loan_status_histories', [
            'loan_id' => $loan->id,
            'status_dari' => 'pending',
            'status_ke' => 'dibatalkan',
            'user_id' => $peminjam->id,
            'catatan' => 'Dibatalkan oleh peminjam.',
        ]);

        // Pengajuan yang sudah dibatalkan tidak dapat dibatalkan lagi.
        $this->from(route('profil.peminjaman.show', $loan->id))
            ->withToken($token)
            ->post(route('profil.peminjaman.cancel', $loan->id))
            ->assertSessionHasErrors('status');
    }

    public function test_peminjam_tidak_dapat_membatalkan_pengajuan_yang_sudah_disetujui_atau_milik_orang_lain(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $lain = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($peminjam);
        $tokenLain = $this->tokenFor($lain);

        $this->withToken($token)->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));
        $loan = loan::firstOrFail();

        // User lain tidak boleh melihat atau membatalkan.
        $this->withToken($tokenLain)->get(route('profil.peminjaman.show', $loan->id))->assertForbidden();
        $this->withToken($tokenLain)->post(route('profil.peminjaman.cancel', $loan->id))->assertForbidden();

        $loan->update(['status' => 'disetujui']);

        $this->from(route('profil.peminjaman.show', $loan->id))
            ->withToken($token)
            ->post(route('profil.peminjaman.cancel', $loan->id))
            ->assertSessionHasErrors('status');

        $this->assertSame('disetujui', $loan->fresh()->status);
        $this->assertSame(3, $item->fresh()->stok_tersedia);
    }

    public function test_admin_dapat_mengisi_kondisi_kembali_dan_catatan_detail(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));
        $loan = loan::with('details')->firstOrFail();
        $detail = $loan->details->first();

        $admin = User::factory()->create(['role' => 'admin']);

        $this->withToken($this->tokenFor($admin))
            ->putJson("/admin/peminjaman/{$loan->id}", [
                'status' => 'selesai',
                'details' => [
                    [
                        'id' => $detail->id,
                        'kondisi_kembali' => 'rusak_ringan',
                        'catatan' => 'Ada lecet di bodi speaker.',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('data.details.0.kondisi_kembali', 'rusak_ringan')
            ->assertJsonPath('data.details.0.catatan', 'Ada lecet di bodi speaker.');

        $this->assertDatabaseHas('loan_details', [
            'id' => $detail->id,
            'kondisi_kembali' => 'rusak_ringan',
            'catatan' => 'Ada lecet di bodi speaker.',
        ]);

        // Detail milik peminjaman lain ditolak.
        $this->withToken($this->tokenFor($admin))
            ->putJson("/admin/peminjaman/{$loan->id}", [
                'details' => [
                    ['id' => 999999, 'kondisi_kembali' => 'baik'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('details');
    }

    public function test_peminjaman_terlambat_ditandai_dapat_difilter_dan_diekspor_csv(): void
    {
        $item = $this->buatBarang(10);
        $terlambat = User::factory()->create(['role' => 'peminjam', 'name' => 'User Terlambat']);
        $tepat = User::factory()->create(['role' => 'peminjam', 'name' => 'User Tepat']);

        $loanTerlambat = loan::create([
            'user_id' => $terlambat->id,
            'tanggal_pinjam' => now()->subDays(5),
            'tanggal_kembali_rencana' => now()->subDays(2),
            'status' => 'disetujui',
            'keperluan' => 'Keperluan terlambat',
        ]);
        $loanTerlambat->details()->create([
            'item_id' => $item->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'baik',
        ]);

        $loanTepat = loan::create([
            'user_id' => $tepat->id,
            'tanggal_pinjam' => now(),
            'tanggal_kembali_rencana' => now()->addDays(3),
            'status' => 'disetujui',
            'keperluan' => 'Keperluan tepat waktu',
        ]);
        $loanTepat->details()->create([
            'item_id' => $item->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'baik',
        ]);

        $this->assertTrue($loanTerlambat->fresh()->isOverdue());
        $this->assertSame(2, $loanTerlambat->fresh()->overdueDays());
        $this->assertFalse($loanTepat->fresh()->isOverdue());

        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $this->withToken($token)->get(route('panel.peminjaman.index', ['terlambat' => 1]))
            ->assertOk()
            ->assertSee('User Terlambat')
            ->assertDontSee('User Tepat');

        $this->withToken($token)->get(route('panel.peminjaman.index', ['dari' => now()->subDay()->toDateString()]))
            ->assertOk()
            ->assertSee('User Tepat')
            ->assertDontSee('User Terlambat');

        $response = $this->withToken($token)
            ->get(route('panel.peminjaman.export', ['terlambat' => 1]));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('User Terlambat', $csv);
        $this->assertStringNotContainsString('User Tepat', $csv);
        $this->assertStringContainsString('Keperluan terlambat', $csv);
    }
}
