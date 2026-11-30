<?php

declare(strict_types=1);

use Pharaonic\Laravel\Architecture\Tests\Fixtures\FailingTask;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\InvokablePipe;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\OrderContext;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\RunTasksAction;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\StepTask;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\StopTask;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\UserData;

/**
 * @param  array<int, mixed>  $tasks
 */
function runTasks(mixed $payload, array $tasks): mixed
{
    return RunTasksAction::make()->handle($payload, $tasks);
}

test('an empty pipeline returns its input', function () {
    $object = new stdClass;

    $this->assertSame($object, runTasks($object, []));
    $this->assertNull(runTasks(null, []));
    $this->assertSame(5, runTasks(5, []));
});

test('tasks run in order and replace the payload', function () {
    $this->assertSame(['a', 'b', 'c'], runTasks([], [
        new StepTask('a'),
        new StepTask('b'),
        new StepTask('c'),
    ]));
});

test('class names are resolved through the container', function () {
    $this->app->bind(StepTask::class, fn (): StepTask => new StepTask('bound'));

    $this->assertSame(['bound'], runTasks([], [StepTask::class]));
});

test('parameterized pipe strings are supported', function () {
    $this->assertSame(['x,y'], runTasks([], [StepTask::class.':x,y']));
});

test('closures and invokable objects are supported', function () {
    $closure = fn (mixed $payload, Closure $next): mixed => $next(array_merge((array) $payload, ['closure']));

    $this->assertSame(['closure', 'invokable'], runTasks([], [$closure, new InvokablePipe]));
});

test('a context is shared and mutated', function () {
    $context = new OrderContext('Ahmed');

    $result = runTasks($context, [new StepTask('validate'), new StepTask('total')]);

    $this->assertSame($context, $result);
    $this->assertSame(['validate', 'total'], $context->steps);
});

test('arbitrary payload types pass through', function () {
    $data = new UserData('Ahmed', 'ahmed@example.com');
    $pass = fn (mixed $payload, Closure $next): mixed => $next($payload);

    $this->assertSame($data, runTasks($data, [$pass]));
    $this->assertSame('text', runTasks('text', [$pass]));
    $this->assertNull(runTasks(null, [$pass]));
});

test('a task can short circuit', function () {
    $this->assertSame('stopped', runTasks([], [new StopTask, new StepTask('never')]));
});

test('null from a pipe does not continue', function () {
    $this->assertNull(runTasks([], [fn (): mixed => null, new StepTask('never')]));
});

test('exceptions propagate', function () {
    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('Task failed.');

    runTasks([], [new FailingTask, new StepTask('never')]);
});
