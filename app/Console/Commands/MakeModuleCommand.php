<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class MakeModuleCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'make:module 
                            {name : The name of the module (e.g., Product, Order)}
                            {--model= : Create a model with the module}
                            {--migration : Create a migration for the model}
                            {--seed : Create a seeder for the module}
                            {--full : Create all components (controller, service, repository, requests, resource, routes)}
                            {--api : Create API-specific components only}';

    /**
     * The console command description.
     */
    protected $description = 'Create a new module with all necessary files';

    /**
     * The filesystem instance.
     */
    protected Filesystem $files;

    /**
     * Module name.
     */
    protected string $moduleName;

    /**
     * Module path.
     */
    protected string $modulePath;

    /**
     * Create a new command instance.
     */
    public function __construct(Filesystem $files)
    {
        parent::__construct();
        $this->files = $files;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->moduleName = Str::studly($this->argument('name'));
        $this->modulePath = base_path("modules/{$this->moduleName}");

        if ($this->files->isDirectory($this->modulePath)) {
            $this->error("Module [{$this->moduleName}] already exists!");

            return self::FAILURE;
        }

        $this->info("Creating module: {$this->moduleName}");
        $this->newLine();

        // Create directory structure
        $this->createDirectories();

        // Create base files
        $this->createServiceProvider();
        $this->createConfig();
        $this->createRoutes();

        // Full module option
        if ($this->option('full') || $this->option('api')) {
            $modelName = $this->option('model') ?: $this->moduleName;
            
            $this->createController($modelName);
            $this->createService($modelName);
            $this->createRepository($modelName);
            $this->createModel($modelName);
            $this->createRequests($modelName);
            $this->createResource($modelName);

            if ($this->option('migration') || $this->option('full')) {
                $this->createMigration($modelName);
            }

            if ($this->option('seed') || $this->option('full')) {
                $this->createSeeder($modelName);
            }
        }

        // Register in modules config
        $this->info("✓ Module [{$this->moduleName}] created successfully!");
        $this->newLine();
        
        $this->warn("Don't forget to:");
        $this->line("  1. Register the service provider in AppServiceProvider");
        $this->line("  2. Run migrations if you created any: php artisan migrate");
        $this->line("  3. Run seeders if needed: php artisan db:seed");

        return self::SUCCESS;
    }

    /**
     * Create module directories.
     */
    protected function createDirectories(): void
    {
        $directories = [
            'Config',
            'Controllers',
            'Database/Migrations',
            'Database/Seeders',
            'Models',
            'Repositories',
            'Requests',
            'Resources',
            'Routes',
            'Services',
            'Tests/Feature',
            'Tests/Unit',
        ];

        foreach ($directories as $directory) {
            $this->files->makeDirectory("{$this->modulePath}/{$directory}", 0755, true);
        }

        $this->info('✓ Created directory structure');
    }

    /**
     * Create the service provider.
     */
    protected function createServiceProvider(): void
    {
        $stub = $this->getStub('service-provider');
        $content = $this->replacePlaceholders($stub);

        $this->files->put(
            "{$this->modulePath}/{$this->moduleName}ServiceProvider.php",
            $content
        );

        $this->info('✓ Created service provider');
    }

    /**
     * Create the config file.
     */
    protected function createConfig(): void
    {
        $stub = $this->getStub('config');
        $content = $this->replacePlaceholders($stub);

        $this->files->put(
            "{$this->modulePath}/Config/{$this->getModuleSlug()}.php",
            $content
        );

        $this->info('✓ Created config file');
    }

    /**
     * Create the routes file.
     */
    protected function createRoutes(): void
    {
        $stub = $this->getStub('routes');
        $content = $this->replacePlaceholders($stub);

        $this->files->put(
            "{$this->modulePath}/Routes/api.php",
            $content
        );

        $this->info('✓ Created routes file');
    }

    /**
     * Create a controller.
     */
    protected function createController(string $modelName): void
    {
        $stub = $this->getStub('controller');
        $content = $this->replacePlaceholders($stub, $modelName);

        $this->files->put(
            "{$this->modulePath}/Controllers/{$modelName}Controller.php",
            $content
        );

        $this->info("✓ Created controller: {$modelName}Controller");
    }

    /**
     * Create a service.
     */
    protected function createService(string $modelName): void
    {
        $stub = $this->getStub('service');
        $content = $this->replacePlaceholders($stub, $modelName);

        $this->files->put(
            "{$this->modulePath}/Services/{$modelName}Service.php",
            $content
        );

        $this->info("✓ Created service: {$modelName}Service");
    }

    /**
     * Create a repository.
     */
    protected function createRepository(string $modelName): void
    {
        $stub = $this->getStub('repository');
        $content = $this->replacePlaceholders($stub, $modelName);

        $this->files->put(
            "{$this->modulePath}/Repositories/{$modelName}Repository.php",
            $content
        );

        $this->info("✓ Created repository: {$modelName}Repository");
    }

    /**
     * Create a model.
     */
    protected function createModel(string $modelName): void
    {
        $stub = $this->getStub('model');
        $content = $this->replacePlaceholders($stub, $modelName);

        $this->files->put(
            "{$this->modulePath}/Models/{$modelName}.php",
            $content
        );

        $this->info("✓ Created model: {$modelName}");
    }

    /**
     * Create request classes.
     */
    protected function createRequests(string $modelName): void
    {
        foreach (['Create', 'Update'] as $type) {
            $stub = $this->getStub('request');
            $content = $this->replacePlaceholders($stub, $modelName, ['TYPE' => $type]);

            $this->files->put(
                "{$this->modulePath}/Requests/{$type}{$modelName}Request.php",
                $content
            );
        }

        $this->info("✓ Created request classes");
    }

    /**
     * Create a resource.
     */
    protected function createResource(string $modelName): void
    {
        $stub = $this->getStub('resource');
        $content = $this->replacePlaceholders($stub, $modelName);

        $this->files->put(
            "{$this->modulePath}/Resources/{$modelName}Resource.php",
            $content
        );

        $this->info("✓ Created resource: {$modelName}Resource");
    }

    /**
     * Create a migration.
     */
    protected function createMigration(string $modelName): void
    {
        $stub = $this->getStub('migration');
        $tableName = Str::snake(Str::pluralStudly($modelName));
        $content = $this->replacePlaceholders($stub, $modelName, ['TABLE' => $tableName]);

        $timestamp = date('Y_m_d_His');
        $filename = "{$timestamp}_create_{$tableName}_table.php";

        $this->files->put(
            "{$this->modulePath}/Database/Migrations/{$filename}",
            $content
        );

        $this->info("✓ Created migration: {$filename}");
    }

    /**
     * Create a seeder.
     */
    protected function createSeeder(string $modelName): void
    {
        $stub = $this->getStub('seeder');
        $content = $this->replacePlaceholders($stub, $modelName);

        $this->files->put(
            "{$this->modulePath}/Database/Seeders/{$modelName}Seeder.php",
            $content
        );

        $this->info("✓ Created seeder: {$modelName}Seeder");
    }

    /**
     * Get a stub file content.
     */
    protected function getStub(string $name): string
    {
        $stubPath = base_path("stubs/module/{$name}.stub");

        if ($this->files->exists($stubPath)) {
            return $this->files->get($stubPath);
        }

        // Return inline stub if file doesn't exist
        return $this->getInlineStub($name);
    }

    /**
     * Get inline stub content.
     */
    protected function getInlineStub(string $name): string
    {
        return match ($name) {
            'service-provider' => $this->getServiceProviderStub(),
            'config' => $this->getConfigStub(),
            'routes' => $this->getRoutesStub(),
            'controller' => $this->getControllerStub(),
            'service' => $this->getServiceStub(),
            'repository' => $this->getRepositoryStub(),
            'model' => $this->getModelStub(),
            'request' => $this->getRequestStub(),
            'resource' => $this->getResourceStub(),
            'migration' => $this->getMigrationStub(),
            'seeder' => $this->getSeederStub(),
            default => '',
        };
    }

    /**
     * Replace placeholders in stub content.
     */
    protected function replacePlaceholders(string $content, ?string $modelName = null, array $extra = []): string
    {
        $replacements = [
            '{{MODULE}}' => $this->moduleName,
            '{{MODULE_SLUG}}' => $this->getModuleSlug(),
            '{{MODULE_LOWER}}' => Str::lower($this->moduleName),
            '{{MODEL}}' => $modelName ?? $this->moduleName,
            '{{MODEL_LOWER}}' => Str::lower($modelName ?? $this->moduleName),
            '{{MODEL_PLURAL}}' => Str::pluralStudly($modelName ?? $this->moduleName),
            '{{MODEL_PLURAL_LOWER}}' => Str::lower(Str::pluralStudly($modelName ?? $this->moduleName)),
        ];

        foreach ($extra as $key => $value) {
            $replacements["{{{$key}}}"] = $value;
        }

        return str_replace(array_keys($replacements), array_values($replacements), $content);
    }

    /**
     * Get module slug (kebab-case).
     */
    protected function getModuleSlug(): string
    {
        return Str::kebab($this->moduleName);
    }

    // ========== INLINE STUBS ==========

    protected function getServiceProviderStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

namespace Modules\{{MODULE}};

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class {{MODULE}}ServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/Config/{{MODULE_SLUG}}.php', 'modules.{{MODULE_SLUG}}');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadRoutes();
        $this->loadMigrations();

        $this->publishes([
            __DIR__ . '/Config/{{MODULE_SLUG}}.php' => config_path('modules/{{MODULE_SLUG}}.php'),
        ], '{{MODULE_SLUG}}-config');
    }

    /**
     * Load module routes.
     */
    protected function loadRoutes(): void
    {
        Route::middleware(['api', 'force.json'])
            ->prefix('api/v1')
            ->group(__DIR__ . '/Routes/api.php');
    }

    /**
     * Load module migrations.
     */
    protected function loadMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');
    }
}

STUB;
    }

    protected function getConfigStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | {{MODULE}} Module Configuration
    |--------------------------------------------------------------------------
    */

    // Add your module configuration here
];

STUB;
    }

    protected function getRoutesStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\{{MODULE}}\Controllers\{{MODEL}}Controller;

/*
|--------------------------------------------------------------------------
| {{MODULE}} Module API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('{{MODEL_PLURAL_LOWER}}', {{MODEL}}Controller::class);
});

STUB;
    }

    protected function getControllerStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

namespace Modules\{{MODULE}}\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Abstracts\BaseController;
use Modules\{{MODULE}}\Requests\Create{{MODEL}}Request;
use Modules\{{MODULE}}\Requests\Update{{MODEL}}Request;
use Modules\{{MODULE}}\Resources\{{MODEL}}Resource;
use Modules\{{MODULE}}\Services\{{MODEL}}Service;

class {{MODEL}}Controller extends BaseController
{
    public function __construct(
        protected {{MODEL}}Service $service
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $items = $this->service->getAll($request->all());

        if ($items instanceof \Illuminate\Pagination\LengthAwarePaginator) {
            return $this->paginated($items, {{MODEL}}Resource::class);
        }

        return $this->success(
            {{MODEL}}Resource::collection($items),
            '{{MODEL_PLURAL}} retrieved successfully'
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Create{{MODEL}}Request $request): JsonResponse
    {
        $item = $this->service->store($request->validated());

        return $this->created(
            new {{MODEL}}Resource($item),
            '{{MODEL}} created successfully'
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $item = $this->service->getById($id);

        if (! $item) {
            return $this->notFound('{{MODEL}} not found');
        }

        return $this->success(
            new {{MODEL}}Resource($item),
            '{{MODEL}} retrieved successfully'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Update{{MODEL}}Request $request, string $id): JsonResponse
    {
        $item = $this->service->getById($id);

        if (! $item) {
            return $this->notFound('{{MODEL}} not found');
        }

        $item = $this->service->update($id, $request->validated());

        return $this->success(
            new {{MODEL}}Resource($item),
            '{{MODEL}} updated successfully'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $item = $this->service->getById($id);

        if (! $item) {
            return $this->notFound('{{MODEL}} not found');
        }

        $this->service->destroy($id);

        return $this->deleted('{{MODEL}} deleted successfully');
    }
}

STUB;
    }

    protected function getServiceStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

namespace Modules\{{MODULE}}\Services;

use Modules\Core\Abstracts\BaseService;
use Modules\{{MODULE}}\Repositories\{{MODEL}}Repository;

class {{MODEL}}Service extends BaseService
{
    protected {{MODEL}}Repository $repository;

    public function __construct({{MODEL}}Repository $repository)
    {
        parent::__construct($repository);
        $this->repository = $repository;
    }

    // Add custom service methods here
}

STUB;
    }

    protected function getRepositoryStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

namespace Modules\{{MODULE}}\Repositories;

use Modules\Core\Abstracts\BaseRepository;
use Modules\{{MODULE}}\Models\{{MODEL}};

class {{MODEL}}Repository extends BaseRepository
{
    public function __construct({{MODEL}} $model)
    {
        parent::__construct($model);
    }

    // Add custom repository methods here
}

STUB;
    }

    protected function getModelStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

namespace Modules\{{MODULE}}\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class {{MODEL}} extends Model
{
    use HasFactory;
    use HasUuids;
    use LogsActivity;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        // Add your fillable attributes here
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Add your casts here
        ];
    }

    /**
     * Configure activity logging.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}

STUB;
    }

    protected function getRequestStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

namespace Modules\{{MODULE}}\Requests;

use Modules\Core\Abstracts\BaseRequest;

class {{TYPE}}{{MODEL}}Request extends BaseRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Add authorization logic
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // Add your validation rules here
        ];
    }
}

STUB;
    }

    protected function getResourceStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

namespace Modules\{{MODULE}}\Resources;

use Illuminate\Http\Request;
use Modules\Core\Abstracts\BaseResource;

class {{MODEL}}Resource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // Add your resource fields here
            ...$this->getCommonAttributes(),
        ];
    }
}

STUB;
    }

    protected function getMigrationStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('{{TABLE}}', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            // Add your columns here
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('{{TABLE}}');
    }
};

STUB;
    }

    protected function getSeederStub(): string
    {
        return <<<'STUB'
<?php

declare(strict_types=1);

namespace Modules\{{MODULE}}\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\{{MODULE}}\Models\{{MODEL}};

class {{MODEL}}Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Add your seeding logic here
        // {{MODEL}}::factory()->count(10)->create();
    }
}

STUB;
    }
}
