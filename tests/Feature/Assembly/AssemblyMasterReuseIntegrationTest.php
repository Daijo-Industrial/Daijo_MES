<?php

namespace Tests\Feature\Assembly;

use App\Models\AssemblyDailyReport;
use App\Models\AssemblyJobNgDetail;
use App\Models\AssemblyReportJob;
use App\Models\MasterBom;
use App\Models\MasterListItem;
use App\Models\SecondProcessDefectCatalog;
use App\Services\AssemblyReportCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssemblyMasterReuseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_reuses_master_list_item_master_bom_and_defect_catalog(): void
    {
        $item = MasterListItem::create([
            'item_code' => '76911C021P',
            'item_name' => 'GARNISH ASSY PREMIUM RH 5J45',
            'customer_code' => 'IKUYO',
        ]);

        MasterBom::create([
            'parent_item' => '76911C021P',
            'parent_description' => 'GARNISH ASSY PREMIUM RH 5J45',
            'component_item' => '401-76911C021',
            'component_description' => 'GARNISH RH SEMI',
            'quantity' => 1.0,
            'uom' => 'PCS',
            'is_active' => true,
        ]);

        MasterBom::create([
            'parent_item' => '76911C021P',
            'parent_description' => 'GARNISH ASSY PREMIUM RH 5J45',
            'component_item' => 'PLCOMTAPE0001',
            'component_description' => 'TAPE ADHESIVE',
            'quantity' => 2.0,
            'uom' => 'PCS',
            'is_active' => true,
        ]);

        $defect = SecondProcessDefectCatalog::create([
            'name' => 'GAS MARK',
            'is_active' => true,
        ]);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        $job = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => $item->item_code,
            'part_name' => $item->item_name,
            'customer_name' => $item->customer_code,
            'plan_qty' => 120,
        ]);

        $this->assertSame('GARNISH ASSY PREMIUM RH 5J45', $job->masterItem->item_name);

        $calculator = new AssemblyReportCalculator;
        $materials = $calculator->mapBomToMaterials($job->part_no, $job->plan_qty);

        $this->assertCount(2, $materials);
        $this->assertSame('401-76911C021', $materials[0]['component_part_no']);
        $this->assertSame(120.0, $materials[0]['plan_qty']);
        $this->assertSame('PLCOMTAPE0001', $materials[1]['component_part_no']);
        $this->assertSame(240.0, $materials[1]['plan_qty']);

        $ng = AssemblyJobNgDetail::create([
            'job_id' => $job->id,
            'part_no' => '401-200606/1',
            'defect_catalog_id' => $defect->id,
            'qty' => 1,
        ]);

        $this->assertSame('GAS MARK', $ng->defect->name);
        $this->assertSame('401-200606/1', $ng->part_no);
    }
}
