<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SystemBackupService;
use App\Services\SystemHealthService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use ZipArchive;

class SystemBackupAndHealthTest extends TestCase
{
    protected string $testBackupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testBackupDir = 'backups_test_' . uniqid();
        config()->set('backup.directory', $this->testBackupDir);
        config()->set('backup.retention_count', 3);

        foreach (['settings.backups.view', 'settings.backups.manage', 'branches.view_all'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
    }

    protected function tearDown(): void
    {
        Storage::disk('local')->deleteDirectory($this->testBackupDir);
        parent::tearDown();
    }

    protected function createAuthorizedUser(bool $canManage = true): User
    {
        $user = User::factory()->create();
        $perms = ['settings.backups.view', 'branches.view_all'];
        if ($canManage) {
            $perms[] = 'settings.backups.manage';
        }
        $user->givePermissionTo($perms);

        return $user;
    }

    public function test_unauthorized_users_receive_403(): void
    {
        $noPermsUser = User::factory()->create();
        $this->actingAs($noPermsUser)->get('/settings/backups')->assertForbidden();
        $this->actingAs($noPermsUser)->post('/settings/backups')->assertForbidden();

        // Missing branches.view_all
        $branchRestrictedUser = User::factory()->create();
        $branchRestrictedUser->givePermissionTo(['settings.backups.view', 'settings.backups.manage']);
        $this->actingAs($branchRestrictedUser)->get('/settings/backups')->assertForbidden();
        $this->actingAs($branchRestrictedUser)->post('/settings/backups')->assertForbidden();

        // View-only user cannot create/restore/delete
        $viewOnlyUser = $this->createAuthorizedUser(false);
        $this->actingAs($viewOnlyUser)->get('/settings/backups')->assertOk();
        $this->actingAs($viewOnlyUser)->post('/settings/backups')->assertForbidden();
    }

    public function test_create_download_and_delete_backup_with_manifest_and_sha256(): void
    {
        $user = $this->createAuthorizedUser(true);

        $response = $this->actingAs($user)->post('/settings/backups');
        $response->assertRedirect(route('settings.backups.index'));

        $service = app(SystemBackupService::class);
        $backups = $service->listBackups();
        $this->assertCount(1, $backups);

        $backup = $backups[0];
        $filename = $backup['filename'];
        $this->assertMatchesRegularExpression(SystemBackupService::VALID_FILENAME_PATTERN, $filename);
        $this->assertNotEmpty($backup['sha256']);

        $zipPath = $service->resolveBackupPath($filename);
        $this->assertNotNull($zipPath);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $sqlContent = $zip->getFromName('database.sql');
        $manifestJson = $zip->getFromName('manifest.json');
        $zip->close();

        $this->assertNotFalse($sqlContent);
        $this->assertNotEmpty($sqlContent);
        $this->assertNotFalse($manifestJson);

        $manifest = json_decode($manifestJson, true);
        $this->assertSame(hash('sha256', $sqlContent), $manifest['sha256']);

        // Download succeeds
        $this->actingAs($user)
            ->get("/settings/backups/{$filename}/download")
            ->assertOk();

        // Path traversal is rejected
        $this->actingAs($user)
            ->get('/settings/backups/../../.env/download')
            ->assertNotFound();

        $this->actingAs($user)
            ->get('/settings/backups/..%2F..%2F.env/download')
            ->assertNotFound();

        // Restore without RESTORE confirmation fails validation (302/422)
        $this->actingAs($user)
            ->postJson("/settings/backups/{$filename}/restore", ['confirmation' => 'wrong'])
            ->assertStatus(422);

        // Delete succeeds
        $this->actingAs($user)
            ->delete("/settings/backups/{$filename}")
            ->assertRedirect(route('settings.backups.index'));

        $this->assertCount(0, $service->listBackups());
    }

    public function test_system_health_service_and_page_report(): void
    {
        $user = $this->createAuthorizedUser(true);
        $health = app(SystemHealthService::class)->getReport();

        $this->assertArrayHasKey('disk', $health);
        $this->assertArrayHasKey('database', $health);
        $this->assertArrayHasKey('queue', $health);
        $this->assertArrayHasKey('storage', $health);
        $this->assertArrayHasKey('integrity', $health);
        $this->assertArrayHasKey('backups', $health);
        $this->assertTrue($health['database']['connected']);
        $this->assertGreaterThan(0, $health['database']['tables_count']);

        $this->actingAs($user)
            ->get('/settings/backups')
            ->assertOk();
    }

    public function test_artisan_commands_and_retention_pruning(): void
    {
        $service = app(SystemBackupService::class);

        // Create 4 backups when retention_count is 3
        for ($i = 0; $i < 4; $i++) {
            $service->createBackup('scheduled', 'test');
            usleep(10000);
        }

        $this->assertCount(4, $service->listBackups());

        $exitCode = Artisan::call('system:backup', ['--trigger' => 'scheduled']);
        $this->assertSame(0, $exitCode);

        // Should prune down to retention_count = 3
        $this->assertCount(3, $service->listBackups());

        $healthExit = Artisan::call('system:health-check');
        $this->assertSame(0, $healthExit);
    }
}
