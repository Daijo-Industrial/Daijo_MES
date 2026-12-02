<?php

namespace Tests\Feature;

use App\Models\OperatorUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperatorUserIdCardTest extends TestCase
{
    use DatabaseTransactions;

    private function getAdminUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN']);

        return User::firstOrCreate(
            ['email' => 'admin_op_test@daijo.co.id'],
            [
                'name' => 'Admin Operator Tester',
                'username' => 'adminoptester',
                'password' => bcrypt('password'),
                'role_id' => $role->id,
                'is_active' => true,
            ]
        );
    }

    public function test_operator_users_index_renders_search_filters_and_print_links(): void
    {
        $user = $this->getAdminUser();
        $op = OperatorUser::create([
            'name' => 'Budi Santoso Test',
            'password' => 'secret123',
            'department' => '390',
            'position' => 'Operator',
        ]);

        $response = $this->actingAs($user)->get(route('operator.index'));

        $response->assertOk()
            ->assertSee('Operator Users')
            ->assertSee('Budi Santoso Test')
            ->assertSee('Plastic Injection')
            ->assertSee(route('operator.id-card'))
            ->assertSee(route('operator.id-card', ['operator_id' => $op->id]));
    }

    public function test_id_card_operator_renders_with_print_controls_even_when_jpayroll_api_fails(): void
    {
        Http::fake([
            '*/API_View_Master_Employee.php' => Http::response(['error' => 'Timeout'], 500),
        ]);
        cache()->forget('jpayroll_operator_nik_map');

        $user = $this->getAdminUser();
        $op = OperatorUser::create([
            'name' => 'Siti Aminah Test',
            'password' => 'pass456',
            'department' => '351',
            'position' => 'Adjuster',
        ]);

        $response = $this->actingAs($user)->get('/id-card/operator?operator_id=' . $op->id);

        $response->assertOk()
            ->assertSee('Siti Aminah Test')
            ->assertSee('Maintenance Tool & Machine')
            ->assertSee('Print Kartu Ini')
            ->assertSee('Pilih Semua Tampil')
            ->assertSee('checked', false);
    }

    public function test_id_card_operator_maps_latest_nik_from_jpayroll_api(): void
    {
        Http::fake([
            '*/API_View_Master_Employee.php' => Http::response([
                'data' => [
                    ['Name' => 'Agus Wijaya Test', 'NIK' => 'OLD-001', 'StartDate' => '01/01/2020'],
                    ['Name' => 'Agus Wijaya Test', 'NIK' => 'NEW-999', 'StartDate' => '15/06/2025'],
                ],
            ], 200),
        ]);
        cache()->forget('jpayroll_operator_nik_map');

        $user = $this->getAdminUser();
        OperatorUser::create([
            'name' => 'Agus Wijaya Test',
            'password' => 'pass789',
            'department' => '390',
            'position' => 'Operator',
        ]);

        $response = $this->actingAs($user)->get('/id-card/operator');

        $response->assertOk()
            ->assertSee('Agus Wijaya Test')
            ->assertSee('NIK: 390-NEW-999');
    }

    public function test_update_profile_picture_stores_file_and_updates_operator(): void
    {
        Storage::fake('public');
        $user = $this->getAdminUser();

        $op = OperatorUser::create([
            'name' => 'Photo Operator Test',
            'password' => 'pass000',
            'department' => '390',
            'position' => 'Operator',
        ]);

        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);

        $response = $this->actingAs($user)->put(route('operator.updateProfilePicture'), [
            'user_id' => $op->id,
            'profile_picture' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $op->refresh();
        $this->assertNotNull($op->profile_picture);
        Storage::disk('public')->assertExists($op->profile_picture);
    }

    public function test_soft_delete_and_restore_operator_user(): void
    {
        Http::fake([
            '*/API_View_Master_Employee.php' => Http::response(['data' => []], 200),
        ]);

        $user = $this->getAdminUser();
        $op = OperatorUser::create([
            'name' => 'Resigned Adjuster Test',
            'password' => 'pass111',
            'department' => '390',
            'position' => 'Adjuster',
        ]);

        // Soft delete
        $delResponse = $this->actingAs($user)->delete(route('operator.destroy', $op->id));
        $delResponse->assertRedirect();
        $delResponse->assertSessionHas('success');

        $this->assertSoftDeleted('operator_user', ['id' => $op->id]);

        // Excluded from active ID Card list & shows in resigned section on /operator-users
        $this->actingAs($user)->get(route('operator.id-card'))
            ->assertOk()
            ->assertDontSee('Resigned Adjuster Test');

        $this->actingAs($user)->get(route('operator.index'))
            ->assertOk()
            ->assertSee('Operator Nonaktif / Resign')
            ->assertSee('Pulihkan');

        // Restore
        $restoreResponse = $this->actingAs($user)->post(route('operator.restore', $op->id));
        $restoreResponse->assertRedirect();
        $restoreResponse->assertSessionHas('success');

        $this->assertNotSoftDeleted('operator_user', ['id' => $op->id]);

        $this->actingAs($user)->get(route('operator.id-card'))
            ->assertOk()
            ->assertSee('Resigned Adjuster Test');
    }
}
