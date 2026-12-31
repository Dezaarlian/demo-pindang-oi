<?php

use App\Exceptions\DemoReadOnlyException;
use App\Models\Bidang;
use App\Models\IndikatorJPT;
use App\Models\JenisKegiatan;
use App\Models\Kegiatan;
use App\Models\Pegawai;
use App\Models\RencanaJPT;
use App\Models\Role;
use App\Models\SubKegiatan;
use App\Services\DemoModeService;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    config([
        'demo.enabled' => true,
        'demo.auto_login' => true,
        'demo.default_role' => 'Pimpinan',
        'demo.default_username' => 'sukendrosuryowiguno',
        'demo.allow_role_switch' => true,
        'demo.allow_exports' => true,
        'demo.show_banner' => true,
        'demo.block_developer_guide' => true,
    ]);
    DemoModeService::setForceWriteGuardInTests(false);
});

afterEach(function () {
    DemoModeService::setForceWriteGuardInTests(false);
});

function seedMinimalDemoContext(): array
{
    $pimpinanRole = Role::firstOrCreate(['nama_role' => 'Pimpinan']);
    $adminRole = Role::firstOrCreate(['nama_role' => 'Admin']);
    $ketuaRole = Role::firstOrCreate(['nama_role' => 'Ketua Tim']);

    $pimpinan = Pegawai::factory()->create([
        'nama_pegawai' => 'Demo Pimpinan',
        'username' => 'sukendrosuryowiguno',
        'active_role' => 'Pimpinan',
        'is_active' => true,
    ]);
    $pimpinan->roles()->attach([$pimpinanRole->id, $adminRole->id]);

    $ketua = Pegawai::factory()->create([
        'nama_pegawai' => 'Demo Ketua Tim',
        'username' => 'ketua_demo',
        'active_role' => 'Ketua Tim',
        'is_active' => true,
    ]);
    $ketua->roles()->attach([$ketuaRole->id]);

    $anggota = Pegawai::factory()->create([
        'nama_pegawai' => 'Demo Anggota Tim',
        'username' => 'anggota_demo',
        'active_role' => 'Anggota Tim',
        'is_active' => true,
    ]);

    foreach ([$pimpinan, $ketua, $anggota] as $p) {
        $p->statusPeriods()->create([
            'status' => 'Aktif',
            'start_date' => now()->startOfYear()->toDateString(),
            'end_date' => null,
        ]);
    }

    $bidang = Bidang::create([
        'nama_bidang' => 'Statistik Sosial',
        'slug' => 'statistik-sosial',
        'detail_bidang' => 'Statistik Sosial',
        'urutan' => 1,
    ]);

    $rk = RencanaJPT::create([
        'tahun' => (int) date('Y'),
        'nama_rencana_jpt' => 'RK Demo JPT',
    ]);

    $iki = IndikatorJPT::create([
        'id_rencana_jpt' => $rk->id,
        'nama_indikator_jpt' => 'IKI Demo JPT',
    ]);

    $kegiatan = Kegiatan::create([
        'id_bidang' => $bidang->id_bidang,
        'id_penanggung_jawab' => $ketua->id_pegawai,
        'tahun_kegiatan' => date('Y'),
        'rk_jpt' => $rk->id,
        'iki_jpt' => $iki->id,
        'nama_rk_kegiatan' => 'Kegiatan Demo',
    ]);

    $subKegiatan = $kegiatan->subKegiatans()->create([
        'nama_sub_kegiatan' => 'Sub Kegiatan Demo',
        'target' => 10,
        'satuan_target' => 'Dokumen',
        'tanggal_mulai' => now()->startOfMonth()->toDateString(),
        'tanggal_selesai' => now()->endOfMonth()->toDateString(),
        'status' => 'Berjalan',
    ]);

    $jenis = JenisKegiatan::create([
        'jenis_kegiatan' => 'Pengolahan',
        'kategori' => 'Utama',
    ]);

    return compact('pimpinan', 'ketua', 'anggota', 'bidang', 'rk', 'iki', 'kegiatan', 'subKegiatan', 'jenis');
}

test('guest visitor is auto logged into demo dashboard and can view pages', function () {
    $ctx = seedMinimalDemoContext();

    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('Mode Demo');
    $response->assertSee('Read-Only');
    $this->assertAuthenticatedAs($ctx['pimpinan']);

    $this->get('/master-kegiatan')->assertOk();
    $this->get('/kalender-dl')->assertOk();
    $this->get('/kalender-kegiatan')->assertOk();
    $this->get('/pengumuman')->assertOk();
    $this->get('/panduan-pengguna')->assertOk();
    $this->get('/profile')->assertOk();
    $this->get(route('kegiatan.index', $ctx['bidang']->slug))->assertOk();
    $this->get(route('sub.kegiatan.show', [
        'kegiatan' => $ctx['kegiatan']->id_kegiatan,
        'subKegiatan' => $ctx['subKegiatan']->id_sub_kegiatan,
    ]))->assertOk();
});

test('login page remains accessible to guests and shows demo entry buttons', function () {
    seedMinimalDemoContext();

    $response = $this->get('/login');

    $response->assertOk();
    $response->assertSee('Mode Demo');
    $response->assertSee('Masuk: Pimpinan');
    $response->assertSee('Masuk: Admin');
    $response->assertSee('Masuk: Ketua Tim');
    $response->assertSee('Masuk: Anggota Tim');
});

test('guest can enter demo via demo enter endpoint and switch roles in session without mutating database', function () {
    $ctx = seedMinimalDemoContext();

    $this->post(route('demo.enter'), ['role' => 'Admin'])
        ->assertRedirect(route('dashboard'));

    expect(session(DemoModeService::SESSION_ROLE_KEY))->toBe('Admin');
    expect($ctx['pimpinan']->fresh()->active_role)->toBe('Pimpinan');

    $this->from('/')
        ->post(route('demo.switch-role', 'Ketua Tim'))
        ->assertRedirect(route('dashboard'));

    expect(session(DemoModeService::SESSION_ROLE_KEY))->toBe('Ketua Tim');
    expect(session(DemoModeService::SESSION_USER_ID_KEY))->toBe($ctx['ketua']->id_pegawai);
    expect($ctx['ketua']->fresh()->active_role)->toBe('Ketua Tim');
    expect($ctx['pimpinan']->fresh()->active_role)->toBe('Pimpinan');

    $this->from('/')
        ->post(route('pegawai-role.switchRolePegawai', 'Anggota Tim'))
        ->assertRedirect(route('dashboard'));

    expect(session(DemoModeService::SESSION_ROLE_KEY))->toBe('Anggota Tim');
});

test('logout works in demo mode without modifying remember token in database', function () {
    $ctx = seedMinimalDemoContext();

    $this->get('/')->assertOk();
    $this->assertAuthenticated();

    $originalToken = $ctx['pimpinan']->fresh()->remember_token;

    DemoModeService::setForceWriteGuardInTests(true);

    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();

    expect($ctx['pimpinan']->fresh()->remember_token)->toBe($originalToken);
});

test('all crud routes are blocked for form requests and json requests in demo mode', function () {
    $ctx = seedMinimalDemoContext();

    // Standard form POST blocked with redirect + error flash
    $this->from('/bidang-kerja')
        ->post('/bidang-kerja', [
            'nama_bidang' => 'Bidang Baru',
            'detail_bidang' => 'Detail',
            'urutan' => 99,
        ])
        ->assertRedirect('/bidang-kerja')
        ->assertSessionHas('error');

    expect(Bidang::where('nama_bidang', 'Bidang Baru')->exists())->toBeFalse();

    // Form PUT/PATCH/DELETE blocked
    $this->from('/profile')
        ->put('/profile', [
            'name' => 'Diubah Pengunjung',
            'username' => 'hacked_user',
        ])
        ->assertRedirect('/profile')
        ->assertSessionHas('error');

    expect($ctx['pimpinan']->fresh()->nama_pegawai)->toBe('Demo Pimpinan');

    $this->from('/kegiatan/bidang/' . $ctx['bidang']->slug)
        ->delete('/kegiatan/' . $ctx['kegiatan']->id_kegiatan)
        ->assertRedirect('/kegiatan/bidang/' . $ctx['bidang']->slug)
        ->assertSessionHas('error');

    expect(Kegiatan::whereKey($ctx['kegiatan']->id_kegiatan)->exists())->toBeTrue();

    // JSON/AJAX mutation blocked with 403 JSON
    $this->postJson('/pegawai/' . $ctx['anggota']->id_pegawai . '/send-todo-reminder')
        ->assertStatus(403)
        ->assertJson([
            'success' => false,
            'demo_blocked' => true,
        ]);

    $this->postJson('/push-notifications/subscribe', ['endpoint' => 'https://example.com'])
        ->assertStatus(403)
        ->assertJson(['demo_blocked' => true]);

    // Auth mutations blocked too
    $this->post('/register', [
        'nama_pegawai' => 'Hacker',
        'username' => 'hacker',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHas('error');

    expect(Pegawai::where('username', 'hacker')->exists())->toBeFalse();
});

test('get routes that normally write to database skip writes in demo mode', function () {
    $ctx = seedMinimalDemoContext();

    $notificationId = (string) Str::uuid();
    DatabaseNotification::create([
        'id' => $notificationId,
        'type' => 'App\\Notifications\\GenericWebPushNotification',
        'notifiable_type' => Pegawai::class,
        'notifiable_id' => $ctx['pimpinan']->id_pegawai,
        'data' => ['title' => 'Test', 'body' => 'Body', 'url' => '/'],
        'read_at' => null,
    ]);

    DemoModeService::setForceWriteGuardInTests(true);

    $this->get('/')->assertOk();

    // Notification markAsRead GET route must NOT update read_at
    $this->get(route('notifications.read', $notificationId))
        ->assertRedirect('/');
    expect(DatabaseNotification::find($notificationId)->read_at)->toBeNull();

    // CKP export GET route must NOT insert ckp_download_logs
    $this->post(route('demo.switch-role', 'Anggota Tim'));
    $this->get(route('ckp.pegawai.export', ['bulan' => now()->format('m'), 'tahun' => now()->year]))
        ->assertOk();
    expect(DB::table('ckp_download_logs')->count())->toBe(0);
});

test('eloquent write guard blocks direct model mutations when demo write guard is active', function () {
    seedMinimalDemoContext();

    DemoModeService::setForceWriteGuardInTests(true);

    expect(fn () => Bidang::create([
        'nama_bidang' => 'Bypass Attempt',
        'slug' => 'bypass-attempt',
        'detail_bidang' => 'Bypass',
        'urutan' => 50,
    ]))->toThrow(DemoReadOnlyException::class);
});

test('developer guide is blocked in demo mode when configured', function () {
    seedMinimalDemoContext();

    $this->get('/panduan-developer')->assertStatus(403);
});
