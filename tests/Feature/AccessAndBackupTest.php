<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\BackupService;
use ZipArchive;
use Tests\TestCase;

class AccessAndBackupTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_salesperson_cannot_open_settings_or_treasury(): void
    {
        $user = User::query()->create(['name' => 'Vendeur', 'username' => 'vendeur', 'password' => 'secret123',
            'role_id' => Role::query()->where('key', 'salesperson')->value('id'), 'is_active' => true]);
        $this->actingAs($user);
        $this->get(route('settings.index'))->assertForbidden();
        $this->get(route('treasury.index'))->assertForbidden();
        $this->get(route('backups.index'))->assertForbidden();
        $this->get(route('pos'))->assertOk();
    }

    public function test_admin_pages_render(): void
    {
        foreach (['dashboard', 'customers.index', 'suppliers.index', 'products.index', 'inventory.stock', 'pos', 'invoices.index',
            'receipts.index', 'purchases.index', 'expenses.index', 'treasury.index', 'reports.index', 'settings.index', 'backups.index', 'users.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('inventory.index'))->assertOk()->assertSee(route('inventory.movements'));
        $this->get(route('reports.index'))->assertSee(route('reports.index', ['report' => 'vat']));
        $this->get(route('reports.index', ['report' => 'vat']))->assertOk()->assertSee(route('reports.index'));
    }

    public function test_backup_creates_verifiable_archive(): void
    {
        $log = app(BackupService::class)->create('manual');
        $this->assertSame('success', $log->status, (string) $log->message);
        [$ok] = app(BackupService::class)->verify($log);
        $this->assertTrue($ok);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($log->path) === true);
        $this->assertNotFalse($zip->locateName('database.sql'));
        $zip->close();
        @unlink($log->path);
    }
}
