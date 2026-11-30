<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Action;

class RunTasksAction extends Action
{
    /**
     * @param  array<int, mixed>  $tasks
     */
    public function handle(mixed $payload, array $tasks): mixed
    {
        return $this->tasks($payload, $tasks);
    }
}
