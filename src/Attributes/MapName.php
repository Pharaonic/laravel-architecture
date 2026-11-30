<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Attributes;

use Attribute;

/**
 * The external field name of a Data property, used to hydrate it and to serialize it.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class MapName
{
    public function __construct(public string $name)
    {
    }
}
