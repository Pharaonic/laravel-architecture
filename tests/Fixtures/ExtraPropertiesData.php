<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class ExtraPropertiesData extends Data
{
    public static string $shared = 'shared';

    public ?string $note = null;

    public string $later;

    protected string $internal = 'internal';

    public function __construct(public string $name, protected string $secret = 'secret')
    {
    }

    public function secret(): string
    {
        return $this->secret;
    }
}
