<?php

namespace Tests\Feature;

use App\Models\Loket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoketCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_loket_with_petugas_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.lokets.store'), [
            'nama' => 'Loket PBB',
            'nomor' => 3,
            'jenis_loket' => Loket::JENIS_UMUM,
            'username' => 'petugas_pbb',
            'password' => 'secret123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Tambah loket berhasil.');

        $loket = Loket::query()->where('nomor', 3)->first();

        $this->assertNotNull($loket);
        $this->assertTrue($loket->is_active);
        $this->assertDatabaseHas('users', [
            'username' => 'petugas_pbb',
            'role' => 'petugas',
            'loket_id' => $loket->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_loket_status_to_inactive(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $loket = Loket::query()->create([
            'nama' => 'Loket BPHTB',
            'nomor' => 4,
            'jenis_loket' => Loket::JENIS_BPHTB,
            'is_active' => true,
        ]);
        User::factory()->create([
            'username' => 'petugas_bphtb',
            'role' => 'petugas',
            'loket_id' => $loket->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.lokets.update', $loket), [
            'nama' => 'Loket BPHTB Baru',
            'nomor' => 4,
            'jenis_loket' => Loket::JENIS_BPHTB,
            'username' => 'petugas_bphtb',
            'password' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Loket dinonaktifkan.');

        $this->assertDatabaseHas('lokets', [
            'id' => $loket->id,
            'nama' => 'Loket BPHTB Baru',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'petugas_bphtb',
            'loket_id' => $loket->id,
            'is_active' => false,
        ]);
    }

    public function test_admin_can_update_loket_status_to_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $loket = Loket::query()->create([
            'nama' => 'Loket Nonaktif',
            'nomor' => 6,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => false,
        ]);
        User::factory()->create([
            'username' => 'petugas_nonaktif',
            'role' => 'petugas',
            'loket_id' => $loket->id,
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.lokets.update', $loket), [
            'nama' => 'Loket Nonaktif',
            'nomor' => 6,
            'jenis_loket' => Loket::JENIS_UMUM,
            'username' => 'petugas_nonaktif',
            'password' => '',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Loket diaktifkan.');

        $this->assertDatabaseHas('lokets', [
            'id' => $loket->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'petugas_nonaktif',
            'loket_id' => $loket->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_delete_loket_and_petugas_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $loket = Loket::query()->create([
            'nama' => 'Loket Hapus',
            'nomor' => 5,
            'jenis_loket' => Loket::JENIS_UMUM,
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'loket_id' => $loket->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.lokets.destroy', $loket));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Hapus loket berhasil.');

        $this->assertDatabaseMissing('lokets', ['id' => $loket->id]);
        $this->assertDatabaseMissing('users', ['id' => $petugas->id]);
    }
}
