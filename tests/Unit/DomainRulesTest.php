<?php

namespace Tests\Unit;

use App\Models\Lead;
use App\Models\Opportunity;
use App\Support\Permissions;
use App\Support\Roles;
use PHPUnit\Framework\TestCase;

/**
 * Pure domain rules (no framework boot, no database).
 */
class DomainRulesTest extends TestCase
{
    public function test_lead_workflow_transitions(): void
    {
        $lead = new Lead;
        $lead->status = 'new';

        $this->assertTrue($lead->canTransitionTo('contacted'));
        $this->assertTrue($lead->canTransitionTo('new'));
        $this->assertFalse($lead->canTransitionTo('qualified'));
        $this->assertFalse($lead->canTransitionTo('converted'));

        $lead->status = 'converted';
        $this->assertFalse($lead->canTransitionTo('new'), 'Converted leads are final');
    }

    public function test_opportunity_approval_threshold_and_net_amount(): void
    {
        $opp = new Opportunity;
        $opp->amount = 10000;
        $opp->discount_percent = Opportunity::APPROVAL_THRESHOLD;
        $this->assertFalse($opp->requiresApproval());

        $opp->discount_percent = Opportunity::APPROVAL_THRESHOLD + 0.5;
        $this->assertTrue($opp->requiresApproval());

        $opp->discount_percent = 25;
        $this->assertSame(7500.0, $opp->netAmount());
        $this->assertLessThanOrEqual(100, Opportunity::MAX_DISCOUNT);
    }

    public function test_permission_matrix_follows_least_privilege(): void
    {
        $this->assertSame(Permissions::ALL, Permissions::forRole(Roles::SUPER_ADMIN));
        $this->assertNotContains('system.reset', Permissions::forRole(Roles::ORG_ADMIN));
        $this->assertNotContains('organizations.manage', Permissions::forRole(Roles::ORG_ADMIN));

        foreach (Permissions::forRole(Roles::AUDITOR) as $permission) {
            $this->assertMatchesRegularExpression('/\.(view|view-own|organization)$/', $permission, "Auditor must be read-only: {$permission}");
        }

        $this->assertNotContains('leads.view', Permissions::forRole(Roles::SUPPORT));
        $this->assertNotContains('users.manage', Permissions::forRole(Roles::MANAGER));
        $this->assertNotContains('opportunities.approve', Permissions::forRole(Roles::SALES));
        $this->assertNotContains('opportunities.approve', Permissions::forRole(Roles::PENTESTER));

        foreach (Roles::LABELS as $role => $label) {
            $this->assertEmpty(array_diff(Permissions::forRole($role), Permissions::ALL), "{$role} references unknown permissions");
        }
    }

    public function test_org_admins_cannot_assign_super_admin(): void
    {
        $this->assertNotContains(Roles::SUPER_ADMIN, Roles::ORG_ASSIGNABLE);
    }
}
