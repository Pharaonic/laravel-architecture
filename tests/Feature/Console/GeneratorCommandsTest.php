<?php

declare(strict_types=1);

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
beforeEach(function () {
    TestCase::$applicationBase = sys_get_temp_dir().'/architecture-'.bin2hex(random_bytes(6));
    (new Filesystem)->copyDirectory(__DIR__.'/../../../vendor/orchestra/testbench-core/laravel', TestCase::$applicationBase);
    writeComposer(['App\\' => 'app/', 'Modules\\' => 'modules/', 'Domain\\Shared\\' => 'src/Shared']);
    $this->refreshApplication();
});

afterEach(function () {
    (new Filesystem)->deleteDirectory((string) TestCase::$applicationBase);
    TestCase::$applicationBase = null;
});

/**
 * @param  array<string, string|array<int, string>>  $psr4
 */
function writeComposer(array $psr4): void
{
    file_put_contents(TestCase::$applicationBase.'/composer.json', (string) json_encode(['autoload' => ['psr-4' => $psr4]]));
}

/**
 * @param  array<string, mixed>  $parameters
 * @return array{0: int, 1: string}
 */
function runGenerator(string $command, array $parameters): array
{
    $status = Artisan::call($command, $parameters);

    return [$status, Artisan::output()];
}

function generated(string $file): string
{
    test()->assertFileExists(TestCase::$applicationBase.'/'.$file);

    return (string) file_get_contents(TestCase::$applicationBase.'/'.$file);
}

/**
 * Load a generated class, after checking its syntax, and return its name.
 */
function loadGenerated(string $file, string $class): string
{
    $path = TestCase::$applicationBase.'/'.$file;
    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path).' 2>&1', $output, $status);
    test()->assertSame(0, $status, implode("\n", $output));

    require_once $path;
    test()->assertTrue(class_exists($class, false), $class);

    return $class;
}

dataset('generator defaults', [
    'action' => ['make:action', 'app/Actions', 'Action', Action::class],
    'task' => ['make:task', 'app/Tasks', 'Task', Task::class],
    'service' => ['make:service', 'app/Services/Business', 'Service', Service::class],
    'data' => ['make:data', 'app/Data', 'Data', Data::class],
    'context' => ['make:context', 'app/Contexts', 'Context', Context::class],
]);

test('it writes the default destination with the suffix', function (string $command, string $directory, string $suffix, string $base) {
    $unique = 'Sample'.bin2hex(random_bytes(3));
    [$status, $output] = runGenerator($command, ['name' => $unique]);
    $file = $directory.'/'.$unique.$suffix.'.php';
    $namespace = 'App\\'.str_replace('/', '\\', substr($directory, 4));

    $this->assertSame(0, $status);
    $this->assertStringContainsString('['.$file.'] created.', $output);
    $this->assertStringContainsString('namespace '.$namespace.';', generated($file));
    $this->assertTrue(is_subclass_of(loadGenerated($file, $namespace.'\\'.$unique.$suffix), $base));
})->with('generator defaults');

test('it does not duplicate the suffix', function () {
    runGenerator('make:action', ['name' => 'CreateOrderAction']);

    $this->assertFileExists(TestCase::$applicationBase.'/app/Actions/CreateOrderAction.php');
    $this->assertFileDoesNotExist(TestCase::$applicationBase.'/app/Actions/CreateOrderActionAction.php');
});

test('the suffix alone is refused', function () {
    [$status, $output] = runGenerator('make:action', ['name' => 'Action']);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('needs a name before its suffix', $output);
});

test('nested names become directories and namespaces', function () {
    runGenerator('make:action', ['name' => 'Orders/Admin/CreateOrder']);
    runGenerator('make:task', ['name' => 'Orders\\CalculateTotal']);

    $this->assertStringContainsString('namespace App\\Actions\\Orders\\Admin;', generated('app/Actions/Orders/Admin/CreateOrderAction.php'));
    $this->assertStringContainsString('namespace App\\Tasks\\Orders;', generated('app/Tasks/Orders/CalculateTotalTask.php'));
});

test('invalid names are refused', function () {
    foreach (['Orders/1Create', 'Create-Order', ''] as $name) {
        [$status, $output] = runGenerator('make:action', ['name' => $name]);

        $this->assertSame(1, $status, $name);
        $this->assertStringContainsString('is not a valid class name', $output);
    }
});

test('a custom path takes its namespace from composer psr4', function () {
    runGenerator('make:action', ['name' => 'CreateOrder', '--path' => 'modules/Orders/Actions']);
    runGenerator('make:service', ['name' => 'Money', '--path' => 'src/Shared/Services']);
    runGenerator('make:data', ['name' => 'Order', '--path' => TestCase::$applicationBase.'/modules/Orders/Data/']);

    $this->assertStringContainsString('namespace Modules\\Orders\\Actions;', generated('modules/Orders/Actions/CreateOrderAction.php'));
    $this->assertStringContainsString('namespace Domain\\Shared\\Services;', generated('src/Shared/Services/MoneyService.php'));
    $this->assertStringContainsString('namespace Modules\\Orders\\Data;', generated('modules/Orders/Data/OrderData.php'));
});

test('the application namespace is not hardcoded', function () {
    writeComposer(['Acme\\' => 'app/']);

    runGenerator('make:context', ['name' => 'Order']);

    $this->assertStringContainsString('namespace Acme\\Contexts;', generated('app/Contexts/OrderContext.php'));
});

test('the longest mapping wins', function () {
    writeComposer(['App\\' => 'app/', 'Billing\\' => 'app/Billing']);

    runGenerator('make:service', ['name' => 'Stripe', '--path' => 'app/Billing/Services']);

    $this->assertStringContainsString('namespace Billing\\Services;', generated('app/Billing/Services/StripeService.php'));
});

test('an unmapped path is refused', function () {
    [$status, $output] = runGenerator('make:action', ['name' => 'CreateOrder', '--path' => 'elsewhere/Actions']);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('No autoload.psr-4 path of composer.json contains [elsewhere/Actions].', $output);
    $this->assertDirectoryDoesNotExist(TestCase::$applicationBase.'/elsewhere');
});

test('an ambiguous mapping is refused', function () {
    writeComposer(['App\\' => 'app/', 'Other\\' => 'app']);

    [$status, $output] = runGenerator('make:action', ['name' => 'CreateOrder']);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('is ambiguous', $output);
    $this->assertStringContainsString('[App], [Other]', $output);
});

test('a directory that is not a namespace is refused', function () {
    [$status, $output] = runGenerator('make:action', ['name' => 'CreateOrder', '--path' => 'modules/my-orders']);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('is not a valid class name', $output);
});

test('an existing file is kept without force', function () {
    runGenerator('make:action', ['name' => 'CreateOrder']);
    file_put_contents(TestCase::$applicationBase.'/app/Actions/CreateOrderAction.php', 'custom');

    [$status, $output] = runGenerator('make:action', ['name' => 'CreateOrder']);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('[app/Actions/CreateOrderAction.php] already exists. Use --force to overwrite it.', $output);
    $this->assertSame('custom', generated('app/Actions/CreateOrderAction.php'));

    $this->assertSame(0, runGenerator('make:action', ['name' => 'CreateOrder', '--force' => true])[0]);
    $this->assertStringContainsString('class CreateOrderAction extends Action', generated('app/Actions/CreateOrderAction.php'));
});

test('default stubs have an empty handle method', function () {
    runGenerator('make:action', ['name' => 'CreateOrder']);
    runGenerator('make:task', ['name' => 'CalculateTotal']);

    $this->assertStringContainsString('public function handle(): void', generated('app/Actions/CreateOrderAction.php'));
    $this->assertStringContainsString('public function handle(): void', generated('app/Tasks/CalculateTotalTask.php'));
});

test('every stub declares strict types', function () {
    runGenerator('make:action', ['name' => 'CreateOrder']);
    runGenerator('make:task', ['name' => 'CalculateTotal']);
    runGenerator('make:task', ['name' => 'ApplyCoupon', '--pipeline' => true]);
    runGenerator('make:service', ['name' => 'Pricing']);
    runGenerator('make:data', ['name' => 'User']);
    runGenerator('make:context', ['name' => 'Order']);

    foreach ([
        'app/Actions/CreateOrderAction.php',
        'app/Tasks/CalculateTotalTask.php',
        'app/Tasks/ApplyCouponTask.php',
        'app/Services/Business/PricingService.php',
        'app/Data/UserData.php',
        'app/Contexts/OrderContext.php',
    ] as $file) {
        $this->assertStringStartsWith("<?php\n\ndeclare(strict_types=1);\n\nnamespace ", generated($file), $file);
    }
});

test('the pipeline stub is a regular task that works in a pipeline', function () {
    runGenerator('make:task', ['name' => 'PassThroughPipeline', '--pipeline' => true]);
    $file = 'app/Tasks/PassThroughPipelineTask.php';
    $contents = generated($file);

    $this->assertStringContainsString('use Closure;', $contents);
    $this->assertStringContainsString('public function handle(mixed $payload, Closure $next): mixed', $contents);

    $class = loadGenerated($file, 'App\\Tasks\\PassThroughPipelineTask');
    $this->assertSame(Task::class, get_parent_class($class));

    $result = (new \Illuminate\Pipeline\Pipeline($this->app))->send(['a'])->through([$class])->thenReturn();
    $this->assertSame(['a'], $result);
});

test('data and context stubs', function () {
    runGenerator('make:data', ['name' => 'User']);
    runGenerator('make:context', ['name' => 'Order']);

    $this->assertStringContainsString('public function __construct()', generated('app/Data/UserData.php'));
    $this->assertStringNotContainsString('function', generated('app/Contexts/OrderContext.php'));
});

test('service categories choose their directory', function () {
    runGenerator('make:service', ['name' => 'Pricing', '--business' => true]);
    runGenerator('make:service', ['name' => 'Stripe', '--integration' => true]);
    runGenerator('make:service', ['name' => 'Orders', '--boundary' => true]);
    runGenerator('make:service', ['name' => 'Payments', '--boundary' => true, '--path' => 'modules/Payments']);

    $this->assertStringContainsString('namespace App\\Services\\Business;', generated('app/Services/Business/PricingService.php'));
    $this->assertStringContainsString('namespace App\\Services\\Integration;', generated('app/Services/Integration/StripeService.php'));
    $this->assertStringContainsString('namespace App\\Services\\Boundary;', generated('app/Services/Boundary/OrdersService.php'));
    $this->assertStringContainsString('namespace Modules\\Payments;', generated('modules/Payments/PaymentsService.php'));

    foreach (['Business/PricingService', 'Integration/StripeService', 'Boundary/OrdersService'] as $file) {
        $contents = generated('app/Services/'.$file.'.php');
        $this->assertStringContainsString('extends Service', $contents);
        $this->assertStringNotContainsString('function', $contents);
    }
});

test('service categories are mutually exclusive', function () {
    [$status, $output] = runGenerator('make:service', ['name' => 'Pricing', '--business' => true, '--boundary' => true]);

    $this->assertSame(1, $status);
    $this->assertStringContainsString('Choose one of --business, --integration and --boundary.', $output);
    $this->assertDirectoryDoesNotExist(TestCase::$applicationBase.'/app/Services');
});

test('published stubs replace the package stubs', function () {
    Artisan::call('vendor:publish', ['--tag' => 'architecture-stubs']);

    $this->assertFileExists(TestCase::$applicationBase.'/stubs/architecture/action.stub');

    file_put_contents(TestCase::$applicationBase.'/stubs/architecture/action.stub', "<?php\n\nnamespace {{ namespace }};\n\n// Custom\nfinal class {{ class }} extends \\Pharaonic\\Laravel\\Architecture\\Action\n{\n}\n");

    runGenerator('make:action', ['name' => 'CreateOrder']);
    runGenerator('make:task', ['name' => 'CalculateTotal']);

    $this->assertStringContainsString('// Custom', generated('app/Actions/CreateOrderAction.php'));
    $this->assertStringContainsString('final class CreateOrderAction', generated('app/Actions/CreateOrderAction.php'));
    $this->assertStringNotContainsString('// Custom', generated('app/Tasks/CalculateTotalTask.php'));
});

test('a partially published stub directory falls back to the package', function () {
    mkdir(TestCase::$applicationBase.'/stubs/architecture', 0777, true);

    $this->assertSame(0, runGenerator('make:data', ['name' => 'User'])[0]);
    $this->assertStringContainsString('extends Data', generated('app/Data/UserData.php'));
});
