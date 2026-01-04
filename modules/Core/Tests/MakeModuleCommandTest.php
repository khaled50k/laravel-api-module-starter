<?php

namespace Modules\Core\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MakeModuleCommandTest extends TestCase
{
    protected string $testModulePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testModulePath = base_path('modules/TestModule');
    }

    protected function tearDown(): void
    {
        // Clean up test module
        if (File::exists($this->testModulePath)) {
            File::deleteDirectory($this->testModulePath);
        }
        parent::tearDown();
    }

    public function test_command_creates_basic_module_structure(): void
    {
        $this->artisan('make:module', ['name' => 'TestModule'])
            ->assertSuccessful();

        $this->assertDirectoryExists($this->testModulePath);
        $this->assertDirectoryExists($this->testModulePath . '/Controllers');
        $this->assertDirectoryExists($this->testModulePath . '/Services');
        $this->assertFileExists($this->testModulePath . '/TestModuleServiceProvider.php');
    }

    public function test_command_creates_full_module_with_all_options(): void
    {
        $this->artisan('make:module', [
            'name' => 'TestModule',
            '--full' => true,
        ])->assertSuccessful();

        $this->assertFileExists($this->testModulePath . '/Controllers/TestModuleController.php');
        $this->assertFileExists($this->testModulePath . '/Services/TestModuleService.php');
        $this->assertFileExists($this->testModulePath . '/Routes/api.php');
    }

    public function test_command_creates_migration_when_specified(): void
    {
        $this->artisan('make:module', [
            'name' => 'TestModule',
            '--migration' => true,
        ])->assertSuccessful();

        $this->assertDirectoryExists($this->testModulePath . '/Database/Migrations');
    }

    public function test_command_creates_config_by_default(): void
    {
        $this->artisan('make:module', [
            'name' => 'TestModule',
        ])->assertSuccessful();

        $this->assertDirectoryExists($this->testModulePath . '/Config');
    }

    public function test_service_provider_is_properly_formatted(): void
    {
        $this->artisan('make:module', ['name' => 'TestModule'])
            ->assertSuccessful();

        $content = File::get($this->testModulePath . '/TestModuleServiceProvider.php');

        $this->assertStringContainsString('namespace Modules\\TestModule', $content);
        $this->assertStringContainsString('class TestModuleServiceProvider', $content);
    }

    public function test_routes_file_has_correct_structure(): void
    {
        $this->artisan('make:module', [
            'name' => 'TestModule',
            '--full' => true,
        ])->assertSuccessful();

        $content = File::get($this->testModulePath . '/Routes/api.php');
        $this->assertStringContainsString("Route::middleware(['auth:sanctum'])", $content);
    }

    public function test_controller_extends_base_controller(): void
    {
        $this->artisan('make:module', [
            'name' => 'TestModule',
            '--full' => true,
        ])->assertSuccessful();

        $content = File::get($this->testModulePath . '/Controllers/TestModuleController.php');
        $this->assertStringContainsString('extends BaseController', $content);
    }

    public function test_request_class_extends_base_request(): void
    {
        $this->artisan('make:module', [
            'name' => 'TestModule',
            '--full' => true,
        ])->assertSuccessful();

        $content = File::get($this->testModulePath . '/Requests/CreateTestModuleRequest.php');
        $this->assertStringContainsString('extends BaseRequest', $content);
    }

    public function test_command_fails_for_existing_module(): void
    {
        // Create module first
        $this->artisan('make:module', ['name' => 'TestModule'])
            ->assertSuccessful();

        // Try to create again
        $this->artisan('make:module', ['name' => 'TestModule'])
            ->assertFailed();
    }
}
