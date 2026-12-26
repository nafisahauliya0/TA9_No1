<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Peminjaman\Models\Peminjaman;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create());
});

function dataPeminjaman(array $overrides = []): array
{
    return [
        'nama_peminjam' => 'Budi Santoso',
        'judul_buku' => 'Struktur Data dan Algoritma',
        'tanggal_pinjam' => '2026-11-20',
        'tanggal_kembali' => '2026-11-27',
        'status' => 'Dipinjam',
        ...$overrides,
    ];
}

test('guest is redirected to login from peminjaman page', function () {
    auth()->logout();
    $this->get('/peminjaman')->assertRedirect(route('login'));
});

test('index renders the react page of peminjaman module', function () {
    $this->get('/peminjaman')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Peminjaman::index', false));
});

test('data endpoint returns borrowings as json', function () {
    Peminjaman::factory()->count(3)->create();
    $this->getJson('/peminjaman/data')->assertOk()->assertJsonCount(3);
});

test('store returns 422 when form is empty', function () {
    $this->postJson('/peminjaman', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors([
            'nama_peminjam',
            'judul_buku',
            'tanggal_pinjam',
            'tanggal_kembali',
            'status',
            'berkas',
        ]);
});

test('store saves data and uploaded file via ajax', function () {
    $this->postJson('/peminjaman', dataPeminjaman([
        'berkas' => UploadedFile::fake()->image('bukti_peminjaman.png'),
    ]))->assertOk()->assertJson(['success' => 'Data peminjaman berhasil disimpan.']);

    $peminjaman = Peminjaman::first();
    expect($peminjaman->nama_berkas)->toBe('bukti_peminjaman.png');
    Storage::disk('public')->assertExists($peminjaman->berkas);
});

test('zip file is rejected in upload', function () {
    $this->postJson('/peminjaman', dataPeminjaman([
        'berkas' => UploadedFile::fake()->create('bukti.zip', 100),
    ]))->assertStatus(422)->assertJsonValidationErrors('berkas');
});

test('update replaces old file and keeps data up to date', function () {
    $this->postJson('/peminjaman', dataPeminjaman([
        'berkas' => UploadedFile::fake()->image('bukti_lama.png'),
    ]));

    $peminjaman = Peminjaman::first();
    $oldPath = $peminjaman->berkas;

    $this->postJson("/peminjaman/{$peminjaman->id}", dataPeminjaman([
        '_method' => 'PUT',
        'status' => 'Dikembalikan',
        'berkas' => UploadedFile::fake()->create('bukti_kembali.pdf', 100, 'application/pdf'),
    ]))->assertOk();

    Storage::disk('public')->assertMissing($oldPath);
    expect($peminjaman->fresh()->status)->toBe('Dikembalikan');
});

test('destroy deletes data and its file', function () {
    $this->postJson('/peminjaman', dataPeminjaman([
        'berkas' => UploadedFile::fake()->image('bukti.png'),
    ]));

    $peminjaman = Peminjaman::first();

    $this->deleteJson("/peminjaman/{$peminjaman->id}")->assertOk();
    Storage::disk('public')->assertMissing($peminjaman->berkas);
    $this->assertDatabaseMissing('peminjamen', ['id' => $peminjaman->id]);
});
