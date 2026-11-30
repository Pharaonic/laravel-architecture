<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Action;

class GreetAction extends Action
{
    public function __construct(public Greeter $greeter, public string $suffix = '!')
    {
    }

    public function handle(string $name, string $punctuation = ''): string
    {
        return $this->greeter->greet($name).$punctuation.$this->suffix;
    }
}
