<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;

/**
 * Writes one class from a stub into a directory whose namespace comes from the
 * application's composer.json PSR-4 mapping.
 *
 * @internal
 */
abstract class GeneratorCommand extends Command
{
    /**
     * The suffix added to the class name when it is missing, e.g. "Action".
     */
    abstract protected function suffix(): string;

    /**
     * The default directory, relative to the application path, e.g. "Actions".
     */
    abstract protected function directory(): string;

    /**
     * The stub file name, e.g. "action.stub".
     */
    abstract protected function stub(): string;

    /**
     * Refuse the command's options before anything is written.
     *
     * @return string|null The reason, or null.
     */
    protected function refuse(): ?string
    {
        return null;
    }

    public function handle(Filesystem $files): int
    {
        try {
            if (($reason = $this->refuse()) !== null) {
                throw new RuntimeException($reason);
            }

            [$directory, $segments] = $this->target();
            $class = (string) array_pop($segments);
            $namespace = implode('\\', array_filter([$this->namespaceFor($directory), ...$segments]));
            $file = $directory.'/'.implode('/', [...$segments, $class]).'.php';

            if ($files->exists($file) && ! $this->option('force')) {
                throw new RuntimeException(sprintf('[%s] already exists. Use --force to overwrite it.', $this->relative($file)));
            }

            $files->ensureDirectoryExists(dirname($file));
            $files->put($file, strtr($this->stubContents($files), [
                '{{ namespace }}' => $namespace,
                '{{ class }}' => $class,
            ]));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return 1;
        }

        $this->info(sprintf('[%s] created.', $this->relative($file)));

        return 0;
    }

    /**
     * The destination directory and the class path segments (nested directories, then the class).
     *
     * @return array{0: string, 1: array<int, string>}
     */
    private function target(): array
    {
        $name = $this->argument('name');
        $segments = explode('/', trim(str_replace('\\', '/', is_string($name) ? $name : ''), '/'));

        foreach ($segments as $segment) {
            $this->assertIdentifier($segment, is_string($name) ? $name : '');
        }

        $class = (string) array_pop($segments);

        if ($class === $this->suffix()) {
            throw new RuntimeException(sprintf('[%s] needs a name before its suffix, e.g. Example%1$s.', $class));
        }

        if (! str_ends_with($class, $this->suffix())) {
            $class .= $this->suffix();
        }

        $path = $this->option('path');
        $directory = is_string($path) && $path !== ''
            ? $this->absolute($path)
            : $this->normalize(app_path($this->directory()));

        return [rtrim($directory, '/'), [...$segments, $class]];
    }

    private function assertIdentifier(string $segment, string $name): void
    {
        if (preg_match('/^[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*$/', $segment) !== 1) {
            throw new RuntimeException(sprintf('[%s] is not a valid class name.', $name));
        }
    }

    /**
     * The namespace of a directory, from the longest autoload.psr-4 path of composer.json that contains it.
     */
    private function namespaceFor(string $directory): string
    {
        $composer = $this->laravel->basePath('composer.json');
        $json = is_file($composer) ? json_decode((string) file_get_contents($composer), true) : null;
        $autoload = is_array($json) ? ($json['autoload'] ?? null) : null;
        $mappings = is_array($autoload) && is_array($autoload['psr-4'] ?? null) ? $autoload['psr-4'] : [];
        $matches = [];

        foreach ($mappings as $prefix => $paths) {
            foreach ((array) $paths as $path) {
                if (! is_string($path)) {
                    continue;
                }

                $root = rtrim($this->absolute($path), '/');

                if ($this->same($directory, $root) || $this->same(substr($directory, 0, strlen($root) + 1), $root.'/')) {
                    $matches[strlen($root)][(string) $prefix] = substr($directory, strlen($root) + 1);
                }
            }
        }

        if ($matches === []) {
            throw new RuntimeException(sprintf('No autoload.psr-4 path of composer.json contains [%s].', $this->relative($directory)));
        }

        krsort($matches);
        $longest = reset($matches);

        if (count($longest) > 1) {
            throw new RuntimeException(sprintf(
                'The namespace of [%s] is ambiguous: composer.json maps it to [%s].',
                $this->relative($directory),
                implode('], [', array_map(static fn ($prefix): string => rtrim((string) $prefix, '\\'), array_keys($longest)))
            ));
        }

        $prefix = (string) array_key_first($longest);
        $rest = (string) reset($longest);
        $segments = $rest === '' ? [] : explode('/', $rest);

        foreach ($segments as $segment) {
            $this->assertIdentifier($segment, $this->relative($directory));
        }

        return implode('\\', array_filter([rtrim($prefix, '\\'), ...$segments]));
    }

    private function stubContents(Filesystem $files): string
    {
        $custom = $this->laravel->basePath('stubs/architecture/'.$this->stub());
        $stub = is_file($custom) ? $custom : dirname(__DIR__, 2).'/stubs/'.$this->stub();

        return $files->get($stub);
    }

    /**
     * An absolute path with "/" separators; a relative path is relative to the base path.
     */
    private function absolute(string $path): string
    {
        $path = str_replace('\\', '/', $path);

        if (! str_starts_with($path, '/') && preg_match('#^[A-Za-z]:/#', $path) !== 1) {
            $path = str_replace('\\', '/', $this->laravel->basePath()).'/'.$path;
        }

        return $this->normalize($path);
    }

    /**
     * Collapse "." and ".." segments and use "/" separators.
     */
    private function normalize(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $parts = [];

        foreach (explode('/', $path) as $index => $part) {
            if ($part === '..' && $parts !== [] && end($parts) !== '') {
                array_pop($parts);
            } elseif (($part !== '' || $index === 0) && $part !== '.') {
                $parts[] = $part;
            }
        }

        return implode('/', $parts);
    }

    private function same(string $first, string $second): bool
    {
        return PHP_OS_FAMILY === 'Windows' ? strcasecmp($first, $second) === 0 : $first === $second;
    }

    private function relative(string $path): string
    {
        $base = rtrim(str_replace('\\', '/', $this->laravel->basePath()), '/').'/';

        return $this->same(substr($path, 0, strlen($base)), $base) ? substr($path, strlen($base)) : $path;
    }
}
