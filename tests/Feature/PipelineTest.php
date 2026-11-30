<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Feature;

use Closure;
use LogicException;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\FailingTask;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\InvokablePipe;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\OrderContext;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\RunTasksAction;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\StepTask;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\StopTask;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\UserData;
use Pharaonic\Laravel\Architecture\Tests\TestCase;
use stdClass;

final class PipelineTest extends TestCase
{
    /**
     * @param  array<int, mixed>  $tasks
     */
    private function runTasks(mixed $payload, array $tasks): mixed
    {
        return RunTasksAction::make()->handle($payload, $tasks);
    }

    public function test_an_empty_pipeline_returns_its_input(): void
    {
        $object = new stdClass;

        $this->assertSame($object, $this->runTasks($object, []));
        $this->assertNull($this->runTasks(null, []));
        $this->assertSame(5, $this->runTasks(5, []));
    }

    public function test_tasks_run_in_order_and_replace_the_payload(): void
    {
        $this->assertSame(['a', 'b', 'c'], $this->runTasks([], [
            new StepTask('a'),
            new StepTask('b'),
            new StepTask('c'),
        ]));
    }

    public function test_class_names_are_resolved_through_the_container(): void
    {
        $this->app->bind(StepTask::class, fn (): StepTask => new StepTask('bound'));

        $this->assertSame(['bound'], $this->runTasks([], [StepTask::class]));
    }

    public function test_parameterized_pipe_strings_are_supported(): void
    {
        $this->assertSame(['x,y'], $this->runTasks([], [StepTask::class.':x,y']));
    }

    public function test_closures_and_invokable_objects_are_supported(): void
    {
        $closure = fn (mixed $payload, Closure $next): mixed => $next(array_merge((array) $payload, ['closure']));

        $this->assertSame(['closure', 'invokable'], $this->runTasks([], [$closure, new InvokablePipe]));
    }

    public function test_a_context_is_shared_and_mutated(): void
    {
        $context = new OrderContext('Ahmed');

        $result = $this->runTasks($context, [new StepTask('validate'), new StepTask('total')]);

        $this->assertSame($context, $result);
        $this->assertSame(['validate', 'total'], $context->steps);
    }

    public function test_arbitrary_payload_types_pass_through(): void
    {
        $data = new UserData('Ahmed', 'ahmed@example.com');
        $pass = fn (mixed $payload, Closure $next): mixed => $next($payload);

        $this->assertSame($data, $this->runTasks($data, [$pass]));
        $this->assertSame('text', $this->runTasks('text', [$pass]));
        $this->assertNull($this->runTasks(null, [$pass]));
    }

    public function test_a_task_can_short_circuit(): void
    {
        $this->assertSame('stopped', $this->runTasks([], [new StopTask, new StepTask('never')]));
    }

    public function test_null_from_a_pipe_does_not_continue(): void
    {
        $this->assertNull($this->runTasks([], [fn (): mixed => null, new StepTask('never')]));
    }

    public function test_exceptions_propagate(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Task failed.');

        $this->runTasks([], [new FailingTask, new StepTask('never')]);
    }
}
