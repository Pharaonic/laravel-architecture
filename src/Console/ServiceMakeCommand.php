<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Console;

/**
 * @internal
 */
final class ServiceMakeCommand extends GeneratorCommand
{
    private const CATEGORIES = ['business' => 'Business', 'integration' => 'Integration', 'boundary' => 'Boundary'];

    /**
     * @var string
     */
    protected $signature = 'make:service {name : The class name, e.g. Pricing}
        {--path= : The destination directory, relative to the base path}
        {--force : Overwrite the class if it exists}
        {--business : A business service, in app/Services/Business (the default)}
        {--integration : An integration service, in app/Services/Integration}
        {--boundary : A boundary service, in app/Services/Boundary}';

    /**
     * @var string
     */
    protected $description = 'Create a new service class';

    protected function refuse(): ?string
    {
        return count($this->categories()) > 1
            ? 'Choose one of --business, --integration and --boundary.'
            : null;
    }

    protected function suffix(): string
    {
        return 'Service';
    }

    protected function directory(): string
    {
        return 'Services/'.self::CATEGORIES[$this->categories()[0] ?? 'business'];
    }

    protected function stub(): string
    {
        return 'service.stub';
    }

    /**
     * @return array<int, string>
     */
    private function categories(): array
    {
        return array_values(array_filter(array_keys(self::CATEGORIES), fn (string $category): bool => (bool) $this->option($category)));
    }
}
