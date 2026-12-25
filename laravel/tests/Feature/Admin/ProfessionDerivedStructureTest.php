<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\ProfessionNumberService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfessionDerivedStructureTest extends TestCase
{
    use DatabaseTransactions;

    private function superAdmin(): User
    {
        foreach (['admin.access', 'users.update', 'users.reset_password', 'report_cards.view',
                  'system.professions.manage', 'system.roles.manage'] as $code) {
            if (! DB::table('permissions')->where('code', $code)->exists()) {
                DB::table('permissions')->insert([
                    'code' => $code, 'name' => $code, 'module' => str_starts_with($code, 'system.') ? 'system' : 'admin',
                    'is_super_only' => str_starts_with($code, 'system.'), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        foreach ([
            'super_admin' => [100, 1], 'admin_sekolah' => [90, 0], 'siswa' => [10, 0],
            'guru' => [50, 0], 'orang_tua' => [10, 0],
        ] as $code => [$level, $isSuper]) {
            if (! DB::table('roles')->where('code', $code)->exists()) {
                DB::table('roles')->insert([
                    'code' => $code, 'name' => $code, 'level' => $level, 'data_scope' => 'all',
                    'is_system' => 1, 'is_active' => 1, 'is_super' => $isSuper,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        if (! DB::table('account_types')->where('code', 'pegawai')->exists()) {
            DB::table('account_types')->insert(['code' => 'pegawai', 'name' => 'Pegawai', 'created_at' => now(), 'updated_at' => now()]);
        }
        if (! DB::table('account_types')->where('code', 'siswa')->exists()) {
            DB::table('account_types')->insert(['code' => 'siswa', 'name' => 'Siswa', 'created_at' => now(), 'updated_at' => now()]);
        }
        if (! DB::table('professions')->where('code', 'siswa')->exists()) {
            DB::table('professions')->insert([
                'code' => 'siswa', 'name' => 'Siswa', 'is_active' => 1,
                'form_kind' => 'siswa', 'id_prefix' => 'SD', 'id_digits' => 3, 'id_next' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $u = User::create([
            'identifier' => 'SA-TEST-'.uniqid(), 'full_name' => 'Super Admin Test',
            'email' => 'sa-test@example.local', 'password_hash' => Hash::make('Password!2026'),
            'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0,
        ]);
        $roleId = DB::table('roles')->where('code', 'super_admin')->value('id');
        DB::table('user_roles')->insert(['user_id' => $u->id, 'role_id' => $roleId, 'assigned_at' => now()]);
        return $u;
    }

    private function profession(string $code, string $kind, string $prefix): int
    {
        return (int) DB::table('professions')->insertGetId([
            'code' => $code.'_'.uniqid(), 'name' => ucfirst($code), 'is_active' => 1,
            'form_kind' => $kind, 'id_prefix' => $prefix, 'id_digits' => 3,
            'id_next' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function basePayload(int $professionId): array
    {
        return [
            'profession_id' => $professionId,
            'full_name' => 'Pengguna Uji',
            'password' => 'Password!2026',
            'gender' => 'L', 'religion' => 'Islam', 'citizenship' => 'WNI',
            'address' => 'Jl. Uji No. 1', 'is_active' => 1,
        ];
    }

    public function test_next_identifier_increments_and_skips_used(): void
    {
        $this->superAdmin();
        $pid = $this->profession('uji_guru', 'pegawai', 'UJI');
        $svc = app(ProfessionNumberService::class);
        $this->assertSame('UJI001', $svc->nextIdentifier($pid));
        $this->assertSame('UJI002', $svc->nextIdentifier($pid));
        $this->assertSame(3, (int) DB::table('professions')->where('id', $pid)->value('id_next'));
    }

    public function test_adjust_number_rejects_below_used(): void
    {
        $sa = $this->superAdmin();
        $pid = $this->profession('uji_peg', 'pegawai', 'PEG');
        // ada 1 user terpakai
        DB::table('user_professions')->insert(['user_id' => $sa->id, 'profession_id' => $pid, 'is_active' => 1]);
        DB::table('professions')->where('id', $pid)->update(['id_next' => 2]);
        $resp = $this->actingAs($sa)->post("/admin/professions/{$pid}/number", ['delta' => -1]);
        $this->assertSame(302, $resp->getStatusCode(), (string) $resp->getContent());
        $resp->assertSessionHas('flash.type', 'warning');
        $this->assertSame(2, (int) DB::table('professions')->where('id', $pid)->value('id_next'));
    }

    public function test_pegawai_pns_tanpa_kontrak_berhasil_dan_pppk_tanpa_kontrak_ditolak(): void
    {
        $sa = $this->superAdmin();
        $pid = $this->profession('uji_staf', 'pegawai', 'STF');

        $this->actingAs($sa)->post('/admin/users', $this->basePayload($pid) + ['staff_category' => 'pns'])
            ->assertRedirect('/admin/users');
        $this->assertDatabaseHas('staff_profiles', ['staff_category' => 'pns', 'contract_type' => null]);
        $this->assertDatabaseHas('users', ['identifier' => 'STF001']);

        $this->actingAs($sa)->post('/admin/users', $this->basePayload($pid) + [
            'full_name' => 'PPPK Uji', 'staff_category' => 'pppk', 'contract_type' => null,
        ])->assertSessionHasErrors('contract_type');
    }

    public function test_siswa_dengan_kk_baru_dan_kk_existing_terhubung_satu_keluarga(): void
    {
        $sa = $this->superAdmin();
        $pid = (int) DB::table('professions')->where('code', 'siswa')->value('id');
        DB::table('professions')->where('id', $pid)->update(['id_next' => 1, 'id_year' => null]);
        $classId = DB::table('classes')->value('id');
        if (! $classId) {
            $cols = collect(DB::getSchemaBuilder()->getColumnListing('classes'));
            $levelId = DB::table('levels')->value('id');
            if (! $levelId) {
                $levelId = DB::table('levels')->insertGetId(['code' => 'SD', 'name' => 'SD']);
            }
            $ayId = DB::table('academic_years')->value('id');
            if (! $ayId) {
                $ayCols = collect(DB::getSchemaBuilder()->getColumnListing('academic_years'));
                $ay = ['name' => '2026/2027'];
                if ($ayCols->contains('start_date')) { $ay['start_date'] = '2026-07-01'; }
                if ($ayCols->contains('end_date')) { $ay['end_date'] = '2027-06-30'; }
                if ($ayCols->contains('starts_on')) { $ay['starts_on'] = '2026-07-01'; }
                if ($ayCols->contains('ends_on')) { $ay['ends_on'] = '2027-06-30'; }
                if ($ayCols->contains('is_active')) { $ay['is_active'] = 1; }
                $ayId = DB::table('academic_years')->insertGetId($ay);
            }
            $row = ['name' => 'Uji', 'level_id' => $levelId, 'academic_year_id' => $ayId];
            if ($cols->contains('grade_number')) { $row['grade_number'] = 1; }
            if ($cols->contains('section')) { $row['section'] = 'A'; }
            if ($cols->contains('created_at')) { $row['created_at'] = now(); }
            if ($cols->contains('updated_at')) { $row['updated_at'] = now(); }
            $classId = DB::table('classes')->insertGetId($row);
        }
        $kk = '1234567890123456';
        $this->actingAs($sa)->post('/admin/users', $this->basePayload($pid) + [
            'full_name' => 'Siswa Satu', 'no_kk' => $kk, 'class_id' => $classId,
        ])->assertRedirect('/admin/users');
        $family = DB::table('families')->where('no_kk', $kk)->first();
        $this->assertNotNull($family);
        $this->assertDatabaseHas('student_profiles', ['nisn' => null]);
        $this->assertDatabaseHas('user_roles', ['role_id' => DB::table('roles')->where('code', 'siswa')->value('id')]);

        $this->actingAs($sa)->post('/admin/users', $this->basePayload($pid) + [
            'full_name' => 'Siswa Dua', 'no_kk' => $kk, 'class_id' => $classId,
        ])->assertRedirect('/admin/users');
        $this->assertSame(2, (int) DB::table('family_members')->where('family_id', $family->id)->count());
    }

    public function test_lookup_kk_dan_koreksi_kk_beraudit(): void
    {
        $sa = $this->superAdmin();
        $fid = DB::table('families')->insertGetId(['no_kk' => '9876543210987654', 'alamat' => 'Lama', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($sa)->get('/admin/families/lookup?no_kk=9876543210987654')
            ->assertOk()->assertJson(['found' => true]);
        $this->actingAs($sa)->post("/admin/families/{$fid}", [
            'no_kk' => '9876543210987654', 'alamat' => 'Alamat Baru',
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('Alamat Baru', DB::table('families')->where('id', $fid)->value('alamat'));
        $auditCol = collect(DB::getSchemaBuilder()->getColumnListing('audit_logs'))->contains('event_type') ? 'event_type' : 'event';
        $this->assertDatabaseHas('audit_logs', [$auditCol => 'admin.family_updated', 'entity_type' => 'family', 'entity_id' => $fid]);
    }

    public function test_popup_muncul_di_users_dan_tidak_di_professions(): void
    {
        $sa = $this->superAdmin();
        $this->actingAs($sa)->get('/admin/users')->assertOk()
            ->assertSee('+ Tambah Pengguna')->assertSee('id="create-user-modal"', false);
        $this->actingAs($sa)->get('/admin/professions')->assertOk()
            ->assertDontSee('create-user-modal')->assertSee('Contoh ID');
    }
}
