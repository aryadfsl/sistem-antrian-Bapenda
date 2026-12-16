<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LoketController extends Controller
{
    public function index()
    {
        return view('admin.lokets.index', [
            'lokets' => Loket::query()->with('petugas')->orderBy('nomor')->paginate(10),
            'jenisLoketOptions' => Loket::jenisOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            $loket = Loket::query()->create($this->loketPayload($data));
            $this->createPetugasAccount($loket, $data);
        });

        return back()->with('status', 'Tambah loket berhasil.');
    }

    public function update(Request $request, Loket $loket)
    {
        $data = $this->validated($request, $loket);
        $wasActive = $loket->is_active;

        DB::transaction(function () use ($loket, $data) {
            $loket->update($this->loketPayload($data));
            $this->syncPetugasAccount($loket, $data);
        });

        return back()->with('status', $this->statusMessage($wasActive, $data['is_active']));
    }

    public function destroy(Loket $loket)
    {
        DB::transaction(function () use ($loket) {
            $loket->petugas()->delete();
            $loket->delete();
        });

        return back()->with('status', 'Hapus loket berhasil.');
    }

    private function validated(Request $request, ?Loket $loket = null): array
    {
        $petugasId = $loket?->petugas?->id;

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nomor' => ['required', 'integer', 'min:1', 'unique:lokets,nomor,'.($loket?->id ?? 'NULL')],
            'jenis_loket' => ['required', Rule::in(array_keys(Loket::jenisOptions()))],
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($petugasId),
            ],
            'password' => [$loket ? 'nullable' : 'required', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', $loket === null);

        return $data;
    }

    private function loketPayload(array $data): array
    {
        return [
            'nama' => $data['nama'],
            'nomor' => $data['nomor'],
            'jenis_loket' => $data['jenis_loket'],
            'is_active' => $data['is_active'],
        ];
    }

    private function syncPetugasAccount(Loket $loket, array $data): void
    {
        $payload = [
            'name' => 'Petugas '.$loket->nama,
            'username' => $data['username'],
            'email' => null,
            'role' => 'petugas',
            'loket_id' => $loket->id,
            'is_active' => $data['is_active'],
        ];

        if (! blank($data['password'] ?? null)) {
            $payload['password'] = $data['password'];
        }

        $petugas = $loket->petugas;

        if ($petugas) {
            $petugas->update($payload);

            return;
        }

        User::query()->create($payload);
    }

    private function createPetugasAccount(Loket $loket, array $data): void
    {
        User::query()->create([
            'name' => 'Petugas '.$loket->nama,
            'username' => $data['username'],
            'email' => null,
            'role' => 'petugas',
            'loket_id' => $loket->id,
            'is_active' => $data['is_active'],
            'password' => $data['password'],
        ]);
    }

    private function statusMessage(bool $wasActive, bool $isActive): string
    {
        if (! $wasActive && $isActive) {
            return 'Loket diaktifkan.';
        }

        if ($wasActive && ! $isActive) {
            return 'Loket dinonaktifkan.';
        }

        return 'Loket berhasil diperbarui.';
    }
}
