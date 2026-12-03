<?php

namespace Tests\Feature;

use App\Livewire\SecondProcessDefectManager;
use App\Models\Role;
use App\Models\SecondProcessDefectAlias;
use App\Models\SecondProcessDefectCatalog;
use App\Models\SecondProcessNgHourlyDetail;
use App\Models\SecondProcessNgRecord;
use App\Models\SecondProcessReport;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\SecondProcessDefectCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class SecondProcessDefectManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdminUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN']);

        return User::factory()->create([
            'role_id' => $role->id,
        ]);
    }

    protected function createReport(): SecondProcessReport
    {
        return SecondProcessReport::create([
            'date' => '2026-11-04',
            'unit_line' => 'Painting 1',
            'process_prod' => 'Painting',
            'shift' => '1',
            'status' => 'draft',
            'part_number' => 'PART-TEST-NG',
            'part_name' => 'Test Part NG',
            'customer' => 'Customer A',
            'target_per_hour' => 100,
            'jml_input_wip' => 100,
            'repairan' => 0,
            'jumlah_ok' => 90,
            'jumlah_ng' => 10,
            'jumlah_output' => 100,
            'ng_prosentase' => 10.0,
            'sisa_input' => 0,
            'created_by' => 'Tester',
        ]);
    }

    public function test_seeder_populates_canonical_catalogs_and_aliases(): void
    {
        $this->seed(SecondProcessDefectCatalogSeeder::class);

        $this->assertDatabaseHas('second_process_defect_catalogs', ['name' => 'SCRATCH']);
        $this->assertDatabaseHas('second_process_defect_catalogs', ['name' => 'HAIR MARK']);
        $this->assertDatabaseHas('second_process_defect_catalogs', ['name' => 'PEEL OFF']);
        $this->assertDatabaseHas('second_process_defect_catalogs', ['name' => 'ORANGE PEEL']);

        // Check aliases
        $this->assertDatabaseHas('second_process_defect_aliases', ['alias' => 'ORANGE SKIN']);
        $this->assertDatabaseHas('second_process_defect_aliases', ['alias' => 'FEEL OFF']);
        $this->assertDatabaseHas('second_process_defect_aliases', ['alias' => 'HAIRMARK']);
        $this->assertDatabaseHas('second_process_defect_aliases', ['alias' => 'SCRATH']);
    }

    public function test_resolve_canonical_helper_correctly_resolves_aliases(): void
    {
        $this->seed(SecondProcessDefectCatalogSeeder::class);

        // Alias resolves to parent canonical
        $this->assertSame('HAIR MARK', SecondProcessDefectAlias::resolveCanonical('HARI MARK'));
        $this->assertSame('HAIR MARK', SecondProcessDefectAlias::resolveCanonical('hairmark '));
        $this->assertSame('PEEL OFF', SecondProcessDefectAlias::resolveCanonical('FEEL OFF'));
        $this->assertSame('PEEL OFF', SecondProcessDefectAlias::resolveCanonical('fell off'));
        $this->assertSame('ORANGE PEEL', SecondProcessDefectAlias::resolveCanonical('ORANGE SKIN'));
        $this->assertSame('SCRATCH', SecondProcessDefectAlias::resolveCanonical('SCRATH'));

        // Already canonical remains canonical
        $this->assertSame('SCRATCH', SecondProcessDefectAlias::resolveCanonical('SCRATCH'));

        // Unknown text uppercase fallback
        $this->assertSame('UNKNOWN DEFECT', SecondProcessDefectAlias::resolveCanonical('unknown defect'));
        $this->assertNull(SecondProcessDefectAlias::resolveCanonical(''));
    }

    public function test_artisan_command_standardizes_ng_names_in_database(): void
    {
        $this->seed(SecondProcessDefectCatalogSeeder::class);
        $report = $this->createReport();

        $rec1 = SecondProcessNgRecord::create([
            'report_id' => $report->id,
            'ng_name' => 'HARI MARK', // Alias
            'total_ng' => 5,
        ]);

        $rec2 = SecondProcessNgRecord::create([
            'report_id' => $report->id,
            'ng_name' => 'ORANGE SKIN', // Alias
            'total_ng' => 3,
        ]);

        $rec3 = SecondProcessNgRecord::create([
            'report_id' => $report->id,
            'ng_name' => 'SCRATCH', // Already standard
            'total_ng' => 2,
        ]);

        // 1. Dry run should NOT modify DB
        $this->artisan('second-process:standardize-ng-names', ['--dry-run' => true])
            ->expectsOutputToContain('[DRY-RUN]')
            ->assertExitCode(0);

        $this->assertDatabaseHas('second_process_ng_records', [
            'id' => $rec1->id,
            'ng_name' => 'HARI MARK',
        ]);

        // 2. Cancellation should abort
        $this->artisan('second-process:standardize-ng-names')
            ->expectsConfirmation('Are you sure you want to update 2 records in the database?', 'no')
            ->expectsOutputToContain('Operation aborted by user')
            ->assertExitCode(1);

        // 3. Execution with --force should update
        $this->artisan('second-process:standardize-ng-names', ['--force' => true])
            ->expectsOutputToContain('Successfully standardized 2 records in second_process_ng_records')
            ->assertExitCode(0);

        $this->assertDatabaseHas('second_process_ng_records', [
            'id' => $rec1->id,
            'ng_name' => 'HAIR MARK',
        ]);

        $this->assertDatabaseHas('second_process_ng_records', [
            'id' => $rec2->id,
            'ng_name' => 'ORANGE PEEL',
        ]);

        $this->assertDatabaseHas('second_process_ng_records', [
            'id' => $rec3->id,
            'ng_name' => 'SCRATCH',
        ]);

        // 4. Idempotency test
        $this->artisan('second-process:standardize-ng-names', ['--force' => true])
            ->expectsOutputToContain('All second_process_ng_records are already standardized')
            ->assertExitCode(0);
    }

    public function test_controller_auto_resolves_aliases_when_saving_report(): void
    {
        $this->seed(SecondProcessDefectCatalogSeeder::class);
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), [
            'date' => '2026-11-04',
            'unit_line' => 'Painting 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-TEST-STORE',
            'part_name' => 'Test Part Store',
            'customer' => 'N/A',
            'target_per_hour' => 100,
            'jml_input_wip' => 10,
            'repairan' => 0,
            'jml_ng_lebur' => 0,
            'ngs' => [
                [
                    'ng_name' => 'ORANGE SKIN', // Should auto-resolve to ORANGE PEEL
                    'hours' => [1, 0, 0],
                    'total_ng' => 1,
                    'ng_category' => 'NG-PROSES',
                ],
                [
                    'ng_name' => 'FEEL OFF', // Should auto-resolve to PEEL OFF
                    'hours' => [2, 0, 0],
                    'total_ng' => 2,
                    'ng_category' => 'NG-PROSES',
                ],
            ],
        ]);

        $response->assertRedirect();

        // Verify resolved in database
        $this->assertDatabaseHas('second_process_ng_records', [
            'ng_name' => 'ORANGE PEEL',
        ]);
        $this->assertDatabaseHas('second_process_ng_records', [
            'ng_name' => 'PEEL OFF',
        ]);
        $this->assertDatabaseMissing('second_process_ng_records', [
            'ng_name' => 'ORANGE SKIN',
        ]);
    }

    public function test_livewire_defect_manager_crud_and_unmapped_triage(): void
    {
        $this->seed(SecondProcessDefectCatalogSeeder::class);
        $user = $this->createAdminUser();
        $report = $this->createReport();

        // Create an unmapped defect record
        SecondProcessNgRecord::create([
            'report_id' => $report->id,
            'ng_name' => 'RANDOM UNMAPPED DEFECT',
            'total_ng' => 7,
        ]);

        Livewire::actingAs($user)
            ->test(SecondProcessDefectManager::class)
            // 1. Triage queue should detect unmapped defect
            ->assertSee('RANDOM UNMAPPED DEFECT')
            // 2. Can create a new catalog
            ->set('newCatalogName', 'CUSTOM NEW DEFECT')
            ->set('newCatalogDescription', 'Test Description')
            ->call('createCatalog')
            ->assertHasNoErrors()
            // 3. Can add alias
            ->set('selectedCatalogId', SecondProcessDefectCatalog::where('name', 'CUSTOM NEW DEFECT')->first()->id)
            ->set('newAliasInput', 'CUSTOM ALIAS')
            ->call('addAlias')
            ->assertHasNoErrors()
            // 4. Can assign unmapped defect to Scratch
            ->call('assignUnmappedToCatalog', 'RANDOM UNMAPPED DEFECT', SecondProcessDefectCatalog::where('name', 'SCRATCH')->first()->id)
            // 5. Standardize backlog button
            ->call('standardizeBacklog');

        $this->assertDatabaseHas('second_process_defect_catalogs', [
            'name' => 'CUSTOM NEW DEFECT',
        ]);

        $this->assertDatabaseHas('second_process_defect_aliases', [
            'alias' => 'CUSTOM ALIAS',
        ]);

        // Unmapped record should have been standardized to SCRATCH
        $this->assertDatabaseHas('second_process_ng_records', [
            'ng_name' => 'SCRATCH',
            'total_ng' => 7,
        ]);
    }

    public function test_export_csv_downloads_filtered_catalogs_with_aliases_and_formula_protection(): void
    {
        $user = $this->createAdminUser();
        $report = $this->createReport();

        $scratch = SecondProcessDefectCatalog::create([
            'name' => 'SCRATCH',
            'description' => 'Goresan permukaan',
            'is_active' => true,
        ]);
        SecondProcessDefectAlias::create(['defect_catalog_id' => $scratch->id, 'alias' => 'SCRATH']);
        SecondProcessDefectAlias::create(['defect_catalog_id' => $scratch->id, 'alias' => 'BARET']);

        $dented = SecondProcessDefectCatalog::create([
            'name' => 'DENTED',
            'description' => '=SUM(A1:A2)',
            'is_active' => false,
        ]);

        SecondProcessNgRecord::create([
            'report_id' => $report->id,
            'ng_name' => 'SCRATCH',
            'total_ng' => 4,
        ]);
        SecondProcessNgRecord::create([
            'report_id' => $report->id,
            'ng_name' => 'SCRATCH',
            'total_ng' => 2,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-03 15:30:00'));

        try {
            $csvResponse = Livewire::actingAs($user)
                ->test(SecondProcessDefectManager::class)
                ->call('exportCsv');

            $csvResponse->assertFileDownloaded('second-process-defect-catalog-20261203-153000.csv');

            $rawContent = $csvResponse->effects['download']['content'] ?? null;
            $this->assertIsString($rawContent);
            $decoded = base64_decode($rawContent, true);
            $csvText = $decoded !== false ? $decoded : $rawContent;

            $this->assertStringStartsWith("\xEF\xBB\xBF", $csvText);

            $lines = preg_split("/\r\n|\n|\r/", trim(substr($csvText, 3)));
            $rows = array_map(static fn (string $line): array => str_getcsv($line), $lines);

            $this->assertCount(3, $rows);
            $this->assertSame([
                'ID',
                'Nama Standar',
                'Deskripsi',
                'Status',
                'Daftar Alias',
                'Jumlah Alias',
                'Jumlah Record DB',
                'Diperbarui Pada',
            ], $rows[0]);
            $this->assertSame([
                (string) $dented->id,
                'DENTED',
                "'=SUM(A1:A2)",
                'Nonaktif',
                '',
                '0',
                '0',
                $dented->updated_at->format('Y-m-d H:i:s'),
            ], $rows[1]);
            $this->assertSame([
                (string) $scratch->id,
                'SCRATCH',
                'Goresan permukaan',
                'Aktif',
                'BARET; SCRATH',
                '2',
                '2',
                $scratch->updated_at->format('Y-m-d H:i:s'),
            ], $rows[2]);

            // Search filter should carry over to CSV export
            $filteredResponse = Livewire::actingAs($user)
                ->test(SecondProcessDefectManager::class)
                ->set('search', 'BARET')
                ->call('exportCsv');

            $filteredRaw = $filteredResponse->effects['download']['content'] ?? '';
            $filteredDecoded = base64_decode($filteredRaw, true);
            $filteredText = $filteredDecoded !== false ? $filteredDecoded : $filteredRaw;

            $this->assertStringContainsString('SCRATCH', $filteredText);
            $this->assertStringNotContainsString('DENTED', $filteredText);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_combine_catalogs_moves_aliases_registers_source_name_coalesces_records_and_deletes_source(): void
    {
        $user = $this->createAdminUser();
        $report1 = $this->createReport();
        $report2 = $this->createReport();
        $report3 = $this->createReport();

        $source = SecondProcessDefectCatalog::create([
            'name' => 'SANDING',
            'description' => 'Cacat proses amplas',
            'is_active' => true,
        ]);
        SecondProcessDefectAlias::create(['defect_catalog_id' => $source->id, 'alias' => 'AMPLASAN']);
        SecondProcessDefectAlias::create(['defect_catalog_id' => $source->id, 'alias' => 'SANDINGAN']);

        $target = SecondProcessDefectCatalog::create([
            'name' => 'SANDING MARK',
            'description' => null,
            'is_active' => false, // Inactive target should still be eligible
        ]);
        SecondProcessDefectAlias::create(['defect_catalog_id' => $target->id, 'alias' => 'BUFF MARK']);

        // Report 1: matches source name
        SecondProcessNgRecord::create([
            'report_id' => $report1->id,
            'ng_name' => 'SANDING',
            'total_ng' => 4,
        ]);

        // Report 2: matches source alias
        SecondProcessNgRecord::create([
            'report_id' => $report2->id,
            'ng_name' => 'AMPLASAN',
            'total_ng' => 3,
        ]);

        // Report 3: collision case (has both target and source on the same report)
        $existingTargetRec = SecondProcessNgRecord::create([
            'report_id' => $report3->id,
            'ng_name' => 'SANDING MARK',
            'total_ng' => 2,
            'ng_input_item' => '[2] NG-PROSES',
            'ng_input_qty' => 2,
            'remark' => 'Lama',
        ]);
        SecondProcessNgHourlyDetail::create([
            'ng_record_id' => $existingTargetRec->id,
            'hour_ke' => 1,
            'qty' => 2,
        ]);

        $collidingSourceRec = SecondProcessNgRecord::create([
            'report_id' => $report3->id,
            'ng_name' => 'SANDING',
            'total_ng' => 5,
            'ng_input_item' => '[5] NG-PROSES',
            'ng_input_qty' => 5,
            'remark' => 'Baru',
        ]);
        SecondProcessNgHourlyDetail::create([
            'ng_record_id' => $collidingSourceRec->id,
            'hour_ke' => 1,
            'qty' => 3,
        ]);
        SecondProcessNgHourlyDetail::create([
            'ng_record_id' => $collidingSourceRec->id,
            'hour_ke' => 2,
            'qty' => 2,
        ]);

        Livewire::actingAs($user)
            ->test(SecondProcessDefectManager::class)
            ->call('openCombineModal', $source->id)
            ->assertSet('combineSourceId', $source->id)
            ->set('combineTargetId', $target->id)
            ->call('combineCatalogs')
            ->assertHasNoErrors()
            ->assertSet('combineSourceId', null);

        $this->assertDatabaseMissing('second_process_defect_catalogs', ['id' => $source->id]);
        $this->assertDatabaseHas('second_process_defect_catalogs', [
            'id' => $target->id,
            'name' => 'SANDING MARK',
            'description' => 'Cacat proses amplas',
        ]);

        foreach (['AMPLASAN', 'SANDINGAN', 'SANDING', 'BUFF MARK'] as $expectedAlias) {
            $this->assertDatabaseHas('second_process_defect_aliases', [
                'defect_catalog_id' => $target->id,
                'alias' => $expectedAlias,
            ]);
        }

        $this->assertSame('SANDING MARK', SecondProcessDefectAlias::resolveCanonical('SANDING'));
        $this->assertSame('SANDING MARK', SecondProcessDefectAlias::resolveCanonical('AMPLASAN'));

        $this->assertDatabaseHas('second_process_ng_records', [
            'report_id' => $report1->id,
            'ng_name' => 'SANDING MARK',
            'total_ng' => 4,
        ]);
        $this->assertDatabaseHas('second_process_ng_records', [
            'report_id' => $report2->id,
            'ng_name' => 'SANDING MARK',
            'total_ng' => 3,
        ]);

        // Report 3 should be coalesced into a single SANDING MARK record
        $report3Records = SecondProcessNgRecord::where('report_id', $report3->id)
            ->where('ng_name', 'SANDING MARK')
            ->get();
        $this->assertCount(1, $report3Records);
        $mergedRec = $report3Records->first();
        $this->assertSame(7, (int) $mergedRec->total_ng);
        $this->assertSame(7, (int) $mergedRec->ng_input_qty);
        $this->assertSame('[2] NG-PROSES | [5] NG-PROSES', $mergedRec->ng_input_item);
        $this->assertSame('Lama | Baru', $mergedRec->remark);
        $this->assertDatabaseHas('second_process_ng_hourly_details', [
            'ng_record_id' => $mergedRec->id,
            'hour_ke' => 1,
            'qty' => 5,
        ]);
        $this->assertDatabaseHas('second_process_ng_hourly_details', [
            'ng_record_id' => $mergedRec->id,
            'hour_ke' => 2,
            'qty' => 2,
        ]);
    }

    public function test_combine_catalogs_validates_target_and_preserves_existing_target_description(): void
    {
        $user = $this->createAdminUser();

        $source = SecondProcessDefectCatalog::create([
            'name' => 'SOURCE DEFECT',
            'description' => 'Source desc',
            'is_active' => true,
        ]);
        $target = SecondProcessDefectCatalog::create([
            'name' => 'TARGET DEFECT',
            'description' => 'Existing target desc',
            'is_active' => true,
        ]);
        // Edge case: source has an alias identical to target name
        SecondProcessDefectAlias::create([
            'defect_catalog_id' => $source->id,
            'alias' => 'TARGET DEFECT',
        ]);

        Livewire::actingAs($user)
            ->test(SecondProcessDefectManager::class)
            ->call('openCombineModal', $source->id)
            ->call('combineCatalogs')
            ->assertHasErrors(['combineTargetId'])
            ->set('combineTargetId', $source->id)
            ->call('combineCatalogs')
            ->assertHasErrors(['combineTargetId'])
            ->set('combineTargetId', $target->id)
            ->call('combineCatalogs')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('second_process_defect_catalogs', ['id' => $source->id]);
        $this->assertDatabaseHas('second_process_defect_catalogs', [
            'id' => $target->id,
            'description' => 'Existing target desc',
        ]);
        $this->assertDatabaseMissing('second_process_defect_aliases', [
            'defect_catalog_id' => $target->id,
            'alias' => 'TARGET DEFECT',
        ]);
        $this->assertDatabaseHas('second_process_defect_aliases', [
            'defect_catalog_id' => $target->id,
            'alias' => 'SOURCE DEFECT',
        ]);
    }

    public function test_unmapped_search_empty_results_keeps_triage_visible_and_unauthorized_user_is_forbidden(): void
    {
        $admin = $this->createAdminUser();
        $report = $this->createReport();

        SecondProcessNgRecord::create([
            'report_id' => $report->id,
            'ng_name' => 'VARIASI ANEH',
            'total_ng' => 2,
        ]);

        Livewire::actingAs($admin)
            ->test(SecondProcessDefectManager::class)
            ->set('unmappedSearch', 'TIDAKADA')
            ->assertSee('Triage: 1 Variasi Defect Belum Terpetakan')
            ->assertSee('Tidak ada variasi belum terpetakan yang cocok dengan kata kunci "TIDAKADA".', false);

        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $operator = User::factory()->create(['role_id' => $operatorRole->id]);

        Livewire::actingAs($operator)
            ->test(SecondProcessDefectManager::class)
            ->assertForbidden();
    }

    public function test_combine_catalogs_supports_deferred_modal_close_for_step_animation(): void
    {
        $user = $this->createAdminUser();

        $source = SecondProcessDefectCatalog::create(['name' => 'OLD DEFECT', 'is_active' => true]);
        $target = SecondProcessDefectCatalog::create(['name' => 'NEW DEFECT', 'is_active' => true]);

        Livewire::actingAs($user)
            ->test(SecondProcessDefectManager::class)
            ->call('openCombineModal', $source->id)
            ->set('combineTargetId', $target->id)
            ->call('combineCatalogs', true)
            ->assertHasNoErrors()
            ->assertSet('combineSourceId', null)
            ->assertSet('combineCompletedSummary.sourceName', 'OLD DEFECT')
            ->assertSet('combineCompletedSummary.targetName', 'NEW DEFECT')
            ->assertSee('Gabungkan Katalog Defect')
            ->assertSee('Dampak penggabungan:')
            ->call('closeCombineModal')
            ->assertSet('combineCompletedSummary', null);
    }

    public function test_last_synced_at_updates_when_standardizing_backlog_or_command_runs(): void
    {
        $user = $this->createAdminUser();
        $this->seed(SecondProcessDefectCatalogSeeder::class);
        Cache::forget(SecondProcessDefectCatalog::LAST_SYNCED_CACHE_KEY);

        try {
            // Initially never synced
            Livewire::actingAs($user)
                ->test(SecondProcessDefectManager::class)
                ->assertSee('Belum pernah disinkronkan');

            // Dry-run artisan command should NOT update last_synced_at
            $this->artisan('second-process:standardize-ng-names', ['--dry-run' => true])
                ->assertExitCode(0);
            $this->assertNull(SecondProcessDefectCatalog::lastSyncedAt());

            // Livewire standardizeBacklog updates last_synced_at
            Carbon::setTestNow(Carbon::parse('2026-12-03 15:35:00', 'Asia/Jakarta'));
            Livewire::actingAs($user)
                ->test(SecondProcessDefectManager::class)
                ->call('standardizeBacklog')
                ->assertSee('03 Dec 2026, 15:35 WIB');

            $this->assertNotNull(SecondProcessDefectCatalog::lastSyncedAt());
            $this->assertSame(
                '2026-12-03 15:35:00',
                SecondProcessDefectCatalog::lastSyncedAt()->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s')
            );

            // Non-dry-run artisan command updates last_synced_at
            Carbon::setTestNow(Carbon::parse('2026-12-03 16:00:00', 'Asia/Jakarta'));
            $this->artisan('second-process:standardize-ng-names', ['--force' => true])
                ->assertExitCode(0);

            $this->assertSame(
                '2026-12-03 16:00:00',
                SecondProcessDefectCatalog::lastSyncedAt()->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s')
            );
        } finally {
            Carbon::setTestNow();
            Cache::forget(SecondProcessDefectCatalog::LAST_SYNCED_CACHE_KEY);
        }
    }
}
