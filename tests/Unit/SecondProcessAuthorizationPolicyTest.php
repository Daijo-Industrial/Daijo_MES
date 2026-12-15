<?php

namespace Tests\Unit;

use App\Models\FirstPieceInspection;
use App\Models\IpqcInspection;
use App\Models\Role;
use App\Models\SecondProcessReport;
use App\Models\SpWorkOrder;
use App\Models\User;
use App\Policies\FirstPieceInspectionPolicy;
use App\Policies\IpqcInspectionPolicy;
use App\Policies\SecondProcessReportPolicy;
use App\Policies\SpWorkOrderPolicy;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SecondProcessAuthorizationPolicyTest extends TestCase
{
    private function createMockUser(string $roleName, array $permissions = []): User
    {
        $user = new User;
        $user->id = rand(100, 999);
        $user->name = "Test {$roleName}";

        $role = new Role;
        $role->name = $roleName;
        $role->permissions_configured = true;
        $role->setRelation('permissions', collect());
        $user->setRelation('role', $role);

        // Bind mock permissions to Gate for test isolation
        Gate::before(function ($u, $ability) use ($user, $roleName, $permissions) {
            if ($u->id === $user->id) {
                if ($roleName === 'SUPER-ADMIN') {
                    return true;
                }
                if (in_array($ability, $permissions, true)) {
                    return true;
                }
            }
        });

        return $user;
    }

    public function test_sp_work_order_policy_allows_authorized_users_and_denies_unauthorized()
    {
        $policy = new SpWorkOrderPolicy;

        $authorizedUser = $this->createMockUser('LEADER', [
            'second-process-work-orders.view',
            'second-process-work-orders.create',
            'second-process-work-orders.update',
            'second-process-work-orders.release',
            'second-process-work-orders.revert',
            'second-process-work-orders.delete',
        ]);
        $viewOnlyUser = $this->createMockUser('PE', ['second-process-work-orders.view']);
        $unauthorizedUser = $this->createMockUser('OPERATOR', []);

        $draftWo = new SpWorkOrder(['status' => 'draft']);
        $draftWo->setRelation('sessions', collect());

        $plannedWo = new SpWorkOrder(['status' => 'planned']);
        $plannedWo->setRelation('sessions', collect());

        // viewAny & create
        $this->assertTrue($policy->viewAny($authorizedUser));
        $this->assertTrue($policy->viewAny($viewOnlyUser));
        $this->assertFalse($policy->viewAny($unauthorizedUser));
        $this->assertTrue($policy->create($authorizedUser));
        $this->assertFalse($policy->create($viewOnlyUser));
        $this->assertFalse($policy->create($unauthorizedUser));

        // update: draft allowed, planned denied
        $this->assertTrue($policy->update($authorizedUser, $draftWo)->allowed());
        $this->assertTrue($policy->update($authorizedUser, $plannedWo)->denied());
        $this->assertTrue($policy->update($unauthorizedUser, $draftWo)->denied());

        // release: draft allowed
        $this->assertTrue($policy->release($authorizedUser, $draftWo)->allowed());
        $this->assertTrue($policy->release($authorizedUser, $plannedWo)->denied());
        $this->assertTrue($policy->release($unauthorizedUser, $draftWo)->denied());

        // revertToDraft: planned allowed, draft denied
        $this->assertTrue($policy->revertToDraft($authorizedUser, $plannedWo)->allowed());
        $this->assertTrue($policy->revertToDraft($authorizedUser, $draftWo)->denied());
        $this->assertTrue($policy->revertToDraft($unauthorizedUser, $plannedWo)->denied());

        // delete: draft & planned allowed, completed denied, WO with sessions denied
        $completedWo = new SpWorkOrder(['status' => 'completed']);
        $this->assertTrue($policy->delete($authorizedUser, $draftWo)->allowed());
        $this->assertTrue($policy->delete($authorizedUser, $plannedWo)->allowed());
        $this->assertTrue($policy->delete($authorizedUser, $completedWo)->denied());
        $this->assertTrue($policy->delete($unauthorizedUser, $draftWo)->denied());

        $plannedWoWithSessions = new SpWorkOrder(['status' => 'planned']);
        $plannedWoWithSessions->setRelation('sessions', collect([new SecondProcessReport]));
        $this->assertTrue($policy->delete($authorizedUser, $plannedWoWithSessions)->denied());
    }

    public function test_first_piece_inspection_policy_enforces_qc_signatures()
    {
        $policy = new FirstPieceInspectionPolicy;

        $qcUser = $this->createMockUser('QUALITY', [
            'second-process-first-piece.view',
            'second-process-first-piece.sign',
        ]);
        $operatorUser = $this->createMockUser('OPERATOR', [
            'second-process-first-piece.view',
            'second-process-first-piece.sign',
        ]);
        $unauthorizedUser = $this->createMockUser('STORE', []);

        $inspection = new FirstPieceInspection(['checked_at' => null]);

        $this->assertTrue($policy->viewAny($qcUser));
        $this->assertFalse($policy->viewAny($unauthorizedUser));

        // Operator can sign 'prepared', but cannot sign 'checked'
        $this->assertTrue($policy->sign($operatorUser, $inspection, 'prepared')->allowed());
        $this->assertTrue($policy->sign($operatorUser, $inspection, 'checked')->denied());

        // Quality can sign 'checked'
        $this->assertTrue($policy->sign($qcUser, $inspection, 'checked')->allowed());

        // Approval requires prior checked_at
        $this->assertTrue($policy->sign($qcUser, $inspection, 'approved')->denied());
        $inspection->checked_at = now();
        $this->assertTrue($policy->sign($qcUser, $inspection, 'approved')->allowed());
    }

    public function test_ipqc_inspection_policy_guards_completed_inspections()
    {
        $policy = new IpqcInspectionPolicy;

        $qcUser = $this->createMockUser('QUALITY', [
            'second-process-ipqc.view',
            'second-process-ipqc.update',
        ]);
        $unauthorizedUser = $this->createMockUser('OPERATOR', []);

        $ongoing = new IpqcInspection(['status' => 'ongoing']);
        $completed = new IpqcInspection(['status' => 'completed']);

        $this->assertTrue($policy->viewAny($qcUser));
        $this->assertFalse($policy->viewAny($unauthorizedUser));

        $this->assertTrue($policy->update($qcUser, $ongoing)->allowed());
        $this->assertTrue($policy->update($qcUser, $completed)->denied());
    }

    public function test_second_process_report_policy_requires_feature_permission()
    {
        $policy = new SecondProcessReportPolicy;

        $reportUser = $this->createMockUser('LEADER', [
            'second-process-reports.view',
            'second-process-reports.create',
            'second-process-reports.update',
        ]);
        $unauthorizedUser = $this->createMockUser('OPERATOR', []);

        $draftReport = new SecondProcessReport(['status' => 'draft']);

        $this->assertTrue($policy->viewAny($reportUser));
        $this->assertFalse($policy->viewAny($unauthorizedUser));

        $this->assertTrue($policy->create($reportUser));
        $this->assertFalse($policy->create($unauthorizedUser));

        $this->assertTrue($policy->update($reportUser, $draftReport)->allowed());
        $this->assertTrue($policy->update($unauthorizedUser, $draftReport)->denied());
    }

    public function test_standardized_roles_fallback_permissions()
    {
        $checker = new Role(['name' => 'CHECKER']);
        $this->assertTrue($checker->defaultPermissionFallback('second-process-reports'));
        $this->assertTrue($checker->defaultPermissionFallback('second-process-dashboard'));
        $this->assertFalse($checker->defaultPermissionFallback('second-process-work-orders'));

        $leader = new Role(['name' => 'LEADER']);
        $this->assertTrue($leader->defaultPermissionFallback('second-process-reports'));
        $this->assertTrue($leader->defaultPermissionFallback('second-process-work-orders'));
        $this->assertTrue($leader->defaultPermissionFallback('second-process-approvals'));
        $this->assertTrue($leader->defaultPermissionFallback('second-process-sessions'));
        $this->assertTrue($leader->defaultPermissionFallback('second-process-analytics'));
        $this->assertFalse($leader->defaultPermissionFallback('second-process-delete'));

        $supervisor = new Role(['name' => 'SUPERVISOR']);
        $this->assertTrue($supervisor->defaultPermissionFallback('second-process-reports'));
        $this->assertTrue($supervisor->defaultPermissionFallback('second-process-work-orders'));
        $this->assertTrue($supervisor->defaultPermissionFallback('second-process-delete'));

        $quality = new Role(['name' => 'QUALITY']);
        $this->assertTrue($quality->defaultPermissionFallback('second-process-first-piece'));
        $this->assertTrue($quality->defaultPermissionFallback('second-process-ipqc'));
        $this->assertTrue($quality->defaultPermissionFallback('second-process-reports'));
        $this->assertTrue($quality->defaultPermissionFallback('second-process-defects'));

        $production = new Role(['name' => 'PRODUCTION']);
        $this->assertTrue($production->defaultPermissionFallback('second-process-reports'));
        $this->assertTrue($production->defaultPermissionFallback('second-process-sessions'));
        $this->assertFalse($production->defaultPermissionFallback('second-process-defects'));
        $this->assertFalse($checker->defaultPermissionFallback('second-process-defects'));

        // Canonical alias resolution
        $this->assertEquals('second-process-defects', Role::canonicalizePermissionName('second-process-defect-manager'));
        $this->assertEquals('second-process-defects', Role::canonicalizePermissionName('manage-second-process-defects'));
    }
}
