<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class NusantaraPlateTest extends TestCase
{
    public function test_public_pages_render_ok(): void
    {
        foreach (['/', '/resep', '/resep/1', '/peta-rasa', '/galeri', '/tentang', '/kontak', '/login', '/register'] as $uri) {
            $res = $this->get($uri);
            $res->assertStatus(200);
        }

        $this->get('/resep')
            ->assertStatus(200)
            ->assertSee('data-skeleton-grid="recipe"', false);

        $this->get('/galeri')
            ->assertStatus(200)
            ->assertSee('data-skeleton-grid="gallery"', false);

        $this->get('/peta-rasa')
            ->assertStatus(200)
            ->assertSee('id="petaIndonesiaSvg"', false)
            ->assertSee('id="btnResetPeta"', false)
            ->assertSee('0° Khatulistiwa')
            ->assertSee('Karedok Sunda Bumbu Kencur')
            ->assertSee('Papeda Ikan Kuah Kuning');

        $this->get('/resep/1')
            ->assertStatus(200)
            ->assertSee('ingredient-checklist', false)
            ->assertSee('js-copy-link', false)
            ->assertSee('/kontributor/', false);

        $this->get('/kontributor/elise_zakaria')
            ->assertStatus(200)
            ->assertSee('Elise Zakaria')
            ->assertSee('Resep karya Elise Zakaria');

        $this->get('/kontributor/tidak_ada_user_xyz')
            ->assertStatus(404);

        $this->get('/halaman-tidak-ditemukan-xyz')
            ->assertStatus(404)
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_api_captcha_and_placeholder_work(): void
    {
        $this->get('/api/cek?field=username&value=elise_zakaria')
            ->assertStatus(200)
            ->assertJson(['taken' => true]);

        $this->get('/api/cek?field=username&value=belum_ada_user_xyz')
            ->assertStatus(200)
            ->assertJson(['taken' => false]);

        $cap = $this->get('/api/captcha?baru=1');
        $cap->assertStatus(200);
        $this->assertStringStartsWith("\x89PNG", $cap->getContent());

        $svg = $this->get('/placeholder?avatar=1&t=Elise+Zakaria');
        $svg->assertStatus(200);
        $this->assertStringContainsString('<svg', $svg->getContent());
    }

    public function test_guest_is_redirected_from_protected_areas(): void
    {
        $this->get('/user')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_user_can_access_contributor_panel_but_blocked_from_admin(): void
    {
        $user = User::where('email', 'zakaria_elise@example.com')->firstOrFail();

        foreach (['/peta-rasa', '/user', '/user/resep', '/user/resep/buat', '/user/galeri', '/user/galeri/buat', '/user/favorit', '/user/profil', '/user/password'] as $uri) {
            $this->actingAs($user)->get($uri)->assertStatus(200);
        }

        $this->actingAs($user)->get('/admin')
            ->assertStatus(403)
            ->assertSee('Akses terbatas');
    }

    public function test_admin_can_access_all_admin_pages_and_exports(): void
    {
        $admin = User::where('email', 'admin@nusantaraplate.test')->firstOrFail();

        foreach ([
            '/admin',
            '/admin/users',
            '/admin/users/buat',
            '/admin/resep',
            '/admin/resep/buat',
            '/admin/galeri',
            '/admin/galeri/buat',
            '/admin/pesan',
            '/admin/export?data=users&format=excel',
            '/admin/export?data=articles&format=pdf',
        ] as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }
    }

    public function test_login_redirects_correctly_for_user_and_admin(): void
    {
        $this->post('/login', [
            'email'    => 'anyabutler06@example.com',
            'password' => 'user12345',
        ])->assertRedirect('/user');

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email'    => 'admin@nusantaraplate.test',
            'password' => 'admin12345',
        ])->assertRedirect('/admin');

        $this->post('/logout')->assertRedirect('/');
    }
}
