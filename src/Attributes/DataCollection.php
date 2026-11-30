<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Attributes;

use Attribute;

/**
 * The Data class of the elements of an array or Illuminate\Support\Collection property.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class DataCollection
{
    /**
     * @param  class-string<\Pharaonic\Laravel\Architecture\Data>  $class
     */
    public function __construct(public string $class)
    {
    }
}
