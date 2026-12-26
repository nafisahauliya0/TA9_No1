<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Buku\Models\Buku;

test('guest is redirected to login from buku page', function () {
    $this->get('/buku')->assertRedirect(route('login'));
});

test('user can view buku index without admin action buttons', function () {
    Buku::factory()->create(['judul' => 'Pemrograman Web Modern']);

    $this->actingAs(User::factory()->create())
        ->get('/buku')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Buku::index', false)
            ->has('bukus.data', 1));
});

test('user cannot open create buku page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/buku/create')
        ->assertForbidden();
});

test('admin can open create buku page', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/buku/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Buku::create', false));
});

test('admin can create a new book', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post('/buku', [
            'judul' => 'Belajar Laravel React',
            'penulis' => 'Taylor Otwell',
            'penerbit' => 'Informatika Press',
            'tahun_terbit' => 2025,
            'stok' => 15,
        ])
        ->assertRedirect('/buku')
        ->assertSessionHas('success');

    $this->assertDatabaseHas('bukus', [
        'judul' => 'Belajar Laravel React',
        'penulis' => 'Taylor Otwell',
    ]);
});

test('admin can update a book', function () {
    $buku = Buku::factory()->create(['judul' => 'Judul Lama']);

    $this->actingAs(User::factory()->admin()->create())
        ->put("/buku/{$buku->id}", [
            'judul' => 'Judul Baru Diperbarui',
            'penulis' => $buku->penulis,
            'penerbit' => $buku->penerbit,
            'tahun_terbit' => $buku->tahun_terbit,
            'stok' => 25,
        ])
        ->assertRedirect('/buku')
        ->assertSessionHas('success');

    expect($buku->fresh()->judul)->toBe('Judul Baru Diperbarui');
    expect($buku->fresh()->stok)->toBe(25);
});

test('admin can delete a book', function () {
    $buku = Buku::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete("/buku/{$buku->id}")
        ->assertRedirect('/buku')
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('bukus', ['id' => $buku->id]);
});
