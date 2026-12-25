<?php

namespace Tests\Feature\Lab;

use App\Lab\Lab;
use App\Lab\LabGuard;
use App\Lab\Registry\VulnerabilityRegistry;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/**
 * Deployment safeguards and registry integrity.
 */
#[Group('lab')]
class LabGuardTest extends TestCase
{
    public function test_vulnerable_mode_is_refused_in_production(): void
    {
        config(['securecrm.lab_mode' => 'vulnerable']);
        $this->app['env'] = 'production';

        try {
            $this->expectException(RuntimeException::class);
            LabGuard::assertSafeEnvironment();
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_lab_is_never_enabled_in_production(): void
    {
        config(['securecrm.lab_mode' => 'vulnerable']);
        $this->app['env'] = 'production';
        $enabled = Lab::enabled();
        $this->app['env'] = 'testing';

        $this->assertFalse($enabled);
    }

    public function test_safe_mode_passes_guard_in_production(): void
    {
        config(['securecrm.lab_mode' => 'safe']);
        $this->app['env'] = 'production';
        LabGuard::assertSafeEnvironment();
        $this->app['env'] = 'testing';

        $this->assertFalse(Lab::enabled());
    }

    public function test_only_private_networks_are_allowed(): void
    {
        $this->assertTrue(LabGuard::clientAllowed('127.0.0.1'));
        $this->assertTrue(LabGuard::clientAllowed('10.1.2.3'));
        $this->assertTrue(LabGuard::clientAllowed('172.20.0.5'));
        $this->assertTrue(LabGuard::clientAllowed('::1'));
        $this->assertFalse(LabGuard::clientAllowed('8.8.8.8'));
        $this->assertFalse(LabGuard::clientAllowed(null));
    }

    public function test_registry_entries_are_complete_and_unique(): void
    {
        $entries = VulnerabilityRegistry::all();
        $this->assertGreaterThanOrEqual(40, count($entries));
        $this->assertSame(count($entries), count(array_unique(array_column($entries, 'id'))));

        foreach ($entries as $v) {
            foreach (['id', 'category', 'title', 'module', 'endpoint', 'severity', 'impact', 'objective', 'remediation', 'owasp', 'status'] as $field) {
                $this->assertNotEmpty($v[$field], "{$v['id']} missing {$field}");
            }
            $this->assertArrayHasKey($v['category'], VulnerabilityRegistry::CATEGORIES);
            $this->assertContains($v['severity'], ['Low', 'Medium', 'High', 'Critical']);
            $this->assertSame('Fixed (safe mode)', $v['status']);
        }
    }
}
