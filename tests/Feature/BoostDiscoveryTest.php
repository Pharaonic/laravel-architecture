<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;
use Laravel\Boost\Install\GuidelineComposer;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Support\Composer;
use Laravel\Roster\Roster;

/**
 * Installs the package's Boost resources into a scratch application, as Composer would,
 * and points Boost at it. On Laravel 10 only Boost 1 installs, and it has no package skills.
 */
function boostApplication(): string
{
    $base = sys_get_temp_dir().DIRECTORY_SEPARATOR.'architecture-boost-'.bin2hex(random_bytes(4));
    $files = new Filesystem;

    $files->ensureDirectoryExists($base.'/app');
    $files->copyDirectory(__DIR__.'/../../resources/boost', $base.'/vendor/pharaonic/laravel-architecture/resources/boost');
    $files->put($base.'/composer.json', (string) json_encode(['require' => ['pharaonic/laravel-architecture' => '*']]));
    $files->put($base.'/composer.lock', (string) json_encode([
        'packages' => [['name' => 'pharaonic/laravel-architecture', 'version' => '1.0.0']],
        'packages-dev' => [],
    ]));

    app()->setBasePath($base);
    app()->instance(Roster::class, Roster::scan($base));

    return $base;
}

beforeEach(function () {
    // The documented floor: Boost 1.8 installs package guidelines on Laravel 10.
    if (! InstalledVersions::isInstalled('laravel/boost') || version_compare((string) InstalledVersions::getVersion('laravel/boost'), '1.8.0', '<')) {
        $this->markTestSkipped('Needs Laravel Boost 1.8, which the highest dependencies install.');
    }

    $this->boostBase = boostApplication();
});

afterEach(function () {
    if (isset($this->boostBase)) {
        (new Filesystem)->deleteDirectory($this->boostBase);
    }
});

test('Boost discovers the guideline', function () {
    $this->assertArrayHasKey('pharaonic/laravel-architecture', Composer::packagesDirectoriesWithBoostGuidelines());
});

test('Boost composes the guideline for the selected package', function () {
    $config = new GuidelineConfig;
    $config->aiGuidelines = ['pharaonic/laravel-architecture'];

    $guidelines = app(GuidelineComposer::class)->config($config)->guidelines();
    $this->assertTrue($guidelines->has('pharaonic/laravel-architecture'), 'Guideline keys: '.$guidelines->keys()->implode(', '));
    $this->assertStringContainsString('Architecture (pharaonic/laravel-architecture)', (string) $guidelines->get('pharaonic/laravel-architecture')['content']);
});
