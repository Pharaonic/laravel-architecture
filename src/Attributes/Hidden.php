<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Attributes;

use Attribute;

/**
 * Leaves a Data property out of toArray(), toJson() and jsonSerialize().
 * It does not affect hydration, property access or with().
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class Hidden
{
}
