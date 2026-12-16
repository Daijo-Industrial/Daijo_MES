<?php

namespace Tests\Unit;

use App\Models\Role;
use Tests\TestCase;

class RoleCanonicalPermissionUnitTest extends TestCase
{
    public function test_canonicalize_permission_name_normalizes_legacy_aliases(): void
    {
        $this->assertEquals('second-process-work-orders.view', Role::canonicalizePermissionName('view-second-process-work-orders'));
        $this->assertEquals('second-process-work-orders.update', Role::canonicalizePermissionName('manage-sp-work-orders'));
        $this->assertEquals('second-process-reports.view', Role::canonicalizePermissionName('view-second-process-reports'));
        $this->assertEquals('second-process-reports.update', Role::canonicalizePermissionName('manage-second-process-reports'));
        $this->assertEquals('second-process-approvals', Role::canonicalizePermissionName('view-second-process-approvals'));
        $this->assertEquals('second-process-approvals', Role::canonicalizePermissionName('approve-sp-sessions'));
        $this->assertEquals('second-process-dashboard', Role::canonicalizePermissionName('view-second-process-dashboard'));
        $this->assertEquals('second-process-dashboard', Role::canonicalizePermissionName('view-second-process-ops'));

        // Unknown or custom permission passes through unchanged
        $this->assertEquals('custom-feature-xyz', Role::canonicalizePermissionName('custom-feature-xyz'));
    }

    public function test_signing_capabilities_returns_configured_slots(): void
    {
        $checker = new Role(['name' => 'CHECKER']);
        $this->assertContains('second_process: checker', $checker->signingCapabilities());
        $this->assertContains('first_piece: prepared', $checker->signingCapabilities());

        $ppic = new Role(['name' => 'PPIC']);
        $this->assertEmpty($ppic->signingCapabilities());
    }
}
