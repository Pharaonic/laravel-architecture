<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Feature\Console;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Pharaonic\Laravel\Architecture\Action;
use Pharaonic\Laravel\Architecture\Context;
use Pharaonic\Laravel\Architecture\Data;
use Pharaonic\Laravel\Architecture\Service;
use Pharaonic\Laravel\Architecture\Task;
use Pharaonic\Laravel\Architecture\Tests\TestCase;

/**
 * Every test writes into its own copy of the Testbench skeleton.
 */
final class GeneratorCommandsTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir().'/architecture-'.bin2hex(random_bytes(6));
        (new Filesystem)->copyDirectory(__DIR__.'/../../../vendor/orchestra/testbench-core/laravel', $this->base);
        $this->composer(['App\\' => 'app/', 'Modules\\' => 'modules/', 'Domain\\Shared\\' => 'src/Shared']);

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        (new Filesystem)->deleteDirectory($this->base);
    }

    protected function getBasePath()
    {
        return $this->base;
    }

    /**
     * @param  array<string, string|array<int, string>>  $psr4
     */
    private function composer(array $psr4): void
    {
        file_put_contents($this->base.'/composer.json', (string) json_encode(['autoload' => ['psr-4' => $psr4]]));
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array{0: int, 1: string}
     */
    private function make(string $command, array $parameters): array
    {
        $status = Artisan::call($command, $parameters);

        return [$status, Artisan::output()];
    }

    private function contents(string $file): string
    {
        $this->assertFileExists($this->base.'/'.$file);

        return (string) file_get_contents($this->base.'/'.$file);
    }

    /**
     * Load a generated class, after checking its syntax, and return its name.
     */
    private function load(string $file, string $class): string
    {
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($this->base.'/'.$file).' 2>&1', $output, $status);
        $this->assertSame(0, $status, implode("\n", $output));

        require_once $this->base.'/'.$file;
        $this->assertTrue(class_exists($class, false), $class);

        return $class;
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: class-string}>
     */
    public function defaults(): array
    {
        return [
            'action' => ['make:action', 'app/Actions', 'Action', Action::class],
            'task' => ['make:task', 'app/Tasks', 'Task', Task::class],
            'service' => ['make:service', 'app/Services/Business', 'Service', Service::class],
            'data' => ['make:data', 'app/Data', 'Data', Data::class],
            'context' => ['make:context', 'app/Contexts', 'Context', Context::class],
        ];
    }

    /**
     * @dataProvider defaults
     *
     * @param  class-string  $base
     */
    public function test_it_writes_the_default_destination_with_the_suffix(string $command, string $directory, string $suffix, string $base): void
    {
        $unique = 'Sample'.bin2hex(random_bytes(3));
        [$status, $output] = $this->make($command, ['name' => $unique]);
        $file = $directory.'/'.$unique.$suffix.'.php';
        $namespace = 'App\\'.str_replace('/', '\\', substr($directory, 4));

        $this->assertSame(0, $status);
        $this->assertStringContainsString('['.$file.'] created.', $output);
        $this->assertStringContainsString('namespace '.$namespace.';', $this->contents($file));
        $this->assertTrue(is_subclass_of($this->load($file, $namespace.'\\'.$unique.$suffix), $base));
    }

    public function test_it_does_not_duplicate_the_suffix(): void
    {
        $this->make('make:action', ['name' => 'CreateOrderAction']);

        $this->assertFileExists($this->base.'/app/Actions/CreateOrderAction.php');
        $this->assertFileDoesNotExist($this->base.'/app/Actions/CreateOrderActionAction.php');
    }

    public function test_the_suffix_alone_is_refused(): void
    {
        [$status, $output] = $this->make('make:action', ['name' => 'Action']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('needs a name before its suffix', $output);
    }

    public function test_nested_names_become_directories_and_namespaces(): void
    {
        $this->make('make:action', ['name' => 'Orders/Admin/CreateOrder']);
        $this->make('make:task', ['name' => 'Orders\\CalculateTotal']);

        $this->assertStringContainsString('namespace App\\Actions\\Orders\\Admin;', $this->contents('app/Actions/Orders/Admin/CreateOrderAction.php'));
        $this->assertStringContainsString('namespace App\\Tasks\\Orders;', $this->contents('app/Tasks/Orders/CalculateTotalTask.php'));
    }

    public function test_invalid_names_are_refused(): void
    {
        foreach (['Orders/1Create', 'Create-Order', ''] as $name) {
            [$status, $output] = $this->make('make:action', ['name' => $name]);

            $this->assertSame(1, $status, $name);
            $this->assertStringContainsString('is not a valid class name', $output);
        }
    }

    public function test_a_custom_path_takes_its_namespace_from_composer_psr4(): void
    {
        $this->make('make:action', ['name' => 'CreateOrder', '--path' => 'modules/Orders/Actions']);
        $this->make('make:service', ['name' => 'Money', '--path' => 'src/Shared/Services']);
        $this->make('make:data', ['name' => 'Order', '--path' => $this->base.'/modules/Orders/Data/']);

        $this->assertStringContainsString('namespace Modules\\Orders\\Actions;', $this->contents('modules/Orders/Actions/CreateOrderAction.php'));
        $this->assertStringContainsString('namespace Domain\\Shared\\Services;', $this->contents('src/Shared/Services/MoneyService.php'));
        $this->assertStringContainsString('namespace Modules\\Orders\\Data;', $this->contents('modules/Orders/Data/OrderData.php'));
    }

    public function test_the_application_namespace_is_not_hardcoded(): void
    {
        $this->composer(['Acme\\' => 'app/']);

        $this->make('make:context', ['name' => 'Order']);

        $this->assertStringContainsString('namespace Acme\\Contexts;', $this->contents('app/Contexts/OrderContext.php'));
    }

    public function test_the_longest_mapping_wins(): void
    {
        $this->composer(['App\\' => 'app/', 'Billing\\' => 'app/Billing']);

        $this->make('make:service', ['name' => 'Stripe', '--path' => 'app/Billing/Services']);

        $this->assertStringContainsString('namespace Billing\\Services;', $this->contents('app/Billing/Services/StripeService.php'));
    }

    public function test_an_unmapped_path_is_refused(): void
    {
        [$status, $output] = $this->make('make:action', ['name' => 'CreateOrder', '--path' => 'elsewhere/Actions']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('No autoload.psr-4 path of composer.json contains [elsewhere/Actions].', $output);
        $this->assertDirectoryDoesNotExist($this->base.'/elsewhere');
    }

    public function test_an_ambiguous_mapping_is_refused(): void
    {
        $this->composer(['App\\' => 'app/', 'Other\\' => 'app']);

        [$status, $output] = $this->make('make:action', ['name' => 'CreateOrder']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('is ambiguous', $output);
        $this->assertStringContainsString('[App], [Other]', $output);
    }

    public function test_a_directory_that_is_not_a_namespace_is_refused(): void
    {
        [$status, $output] = $this->make('make:action', ['name' => 'CreateOrder', '--path' => 'modules/my-orders']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('is not a valid class name', $output);
    }

    public function test_an_existing_file_is_kept_without_force(): void
    {
        $this->make('make:action', ['name' => 'CreateOrder']);
        file_put_contents($this->base.'/app/Actions/CreateOrderAction.php', 'custom');

        [$status, $output] = $this->make('make:action', ['name' => 'CreateOrder']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('[app/Actions/CreateOrderAction.php] already exists. Use --force to overwrite it.', $output);
        $this->assertSame('custom', $this->contents('app/Actions/CreateOrderAction.php'));

        $this->assertSame(0, $this->make('make:action', ['name' => 'CreateOrder', '--force' => true])[0]);
        $this->assertStringContainsString('class CreateOrderAction extends Action', $this->contents('app/Actions/CreateOrderAction.php'));
    }

    public function test_default_stubs_have_an_empty_handle_method(): void
    {
        $this->make('make:action', ['name' => 'CreateOrder']);
        $this->make('make:task', ['name' => 'CalculateTotal']);

        $this->assertStringContainsString('public function handle(): void', $this->contents('app/Actions/CreateOrderAction.php'));
        $this->assertStringContainsString('public function handle(): void', $this->contents('app/Tasks/CalculateTotalTask.php'));
    }

    public function test_every_stub_declares_strict_types(): void
    {
        $this->make('make:action', ['name' => 'CreateOrder']);
        $this->make('make:task', ['name' => 'CalculateTotal']);
        $this->make('make:task', ['name' => 'ApplyCoupon', '--pipeline' => true]);
        $this->make('make:service', ['name' => 'Pricing']);
        $this->make('make:data', ['name' => 'User']);
        $this->make('make:context', ['name' => 'Order']);

        foreach ([
            'app/Actions/CreateOrderAction.php',
            'app/Tasks/CalculateTotalTask.php',
            'app/Tasks/ApplyCouponTask.php',
            'app/Services/Business/PricingService.php',
            'app/Data/UserData.php',
            'app/Contexts/OrderContext.php',
        ] as $file) {
            $this->assertStringStartsWith("<?php\n\ndeclare(strict_types=1);\n\nnamespace ", $this->contents($file), $file);
        }
    }

    public function test_the_pipeline_stub_is_a_regular_task_that_works_in_a_pipeline(): void
    {
        $this->make('make:task', ['name' => 'PassThroughPipeline', '--pipeline' => true]);
        $file = 'app/Tasks/PassThroughPipelineTask.php';
        $contents = $this->contents($file);

        $this->assertStringContainsString('use Closure;', $contents);
        $this->assertStringContainsString('public function handle(mixed $payload, Closure $next): mixed', $contents);

        $class = $this->load($file, 'App\\Tasks\\PassThroughPipelineTask');
        $this->assertSame(Task::class, get_parent_class($class));

        $result = (new \Illuminate\Pipeline\Pipeline($this->app))->send(['a'])->through([$class])->thenReturn();
        $this->assertSame(['a'], $result);
    }

    public function test_data_and_context_stubs(): void
    {
        $this->make('make:data', ['name' => 'User']);
        $this->make('make:context', ['name' => 'Order']);

        $this->assertStringContainsString('public function __construct()', $this->contents('app/Data/UserData.php'));
        $this->assertStringNotContainsString('function', $this->contents('app/Contexts/OrderContext.php'));
    }

    public function test_service_categories_choose_their_directory(): void
    {
        $this->make('make:service', ['name' => 'Pricing', '--business' => true]);
        $this->make('make:service', ['name' => 'Stripe', '--integration' => true]);
        $this->make('make:service', ['name' => 'Orders', '--boundary' => true]);
        $this->make('make:service', ['name' => 'Payments', '--boundary' => true, '--path' => 'modules/Payments']);

        $this->assertStringContainsString('namespace App\\Services\\Business;', $this->contents('app/Services/Business/PricingService.php'));
        $this->assertStringContainsString('namespace App\\Services\\Integration;', $this->contents('app/Services/Integration/StripeService.php'));
        $this->assertStringContainsString('namespace App\\Services\\Boundary;', $this->contents('app/Services/Boundary/OrdersService.php'));
        $this->assertStringContainsString('namespace Modules\\Payments;', $this->contents('modules/Payments/PaymentsService.php'));

        foreach (['Business/PricingService', 'Integration/StripeService', 'Boundary/OrdersService'] as $file) {
            $contents = $this->contents('app/Services/'.$file.'.php');
            $this->assertStringContainsString('extends Service', $contents);
            $this->assertStringNotContainsString('function', $contents);
        }
    }

    public function test_service_categories_are_mutually_exclusive(): void
    {
        [$status, $output] = $this->make('make:service', ['name' => 'Pricing', '--business' => true, '--boundary' => true]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('Choose one of --business, --integration and --boundary.', $output);
        $this->assertDirectoryDoesNotExist($this->base.'/app/Services');
    }

    public function test_published_stubs_replace_the_package_stubs(): void
    {
        Artisan::call('vendor:publish', ['--tag' => 'architecture-stubs']);

        $this->assertFileExists($this->base.'/stubs/architecture/action.stub');

        file_put_contents($this->base.'/stubs/architecture/action.stub', "<?php\n\nnamespace {{ namespace }};\n\n// Custom\nfinal class {{ class }} extends \\Pharaonic\\Laravel\\Architecture\\Action\n{\n}\n");

        $this->make('make:action', ['name' => 'CreateOrder']);
        $this->make('make:task', ['name' => 'CalculateTotal']);

        $this->assertStringContainsString('// Custom', $this->contents('app/Actions/CreateOrderAction.php'));
        $this->assertStringContainsString('final class CreateOrderAction', $this->contents('app/Actions/CreateOrderAction.php'));
        $this->assertStringNotContainsString('// Custom', $this->contents('app/Tasks/CalculateTotalTask.php'));
    }

    public function test_a_partially_published_stub_directory_falls_back_to_the_package(): void
    {
        mkdir($this->base.'/stubs/architecture', 0777, true);

        $this->assertSame(0, $this->make('make:data', ['name' => 'User'])[0]);
        $this->assertStringContainsString('extends Data', $this->contents('app/Data/UserData.php'));
    }
}
