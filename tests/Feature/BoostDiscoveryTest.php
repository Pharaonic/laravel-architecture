<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Laravel\Boost\Install\GuidelineComposer;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Boost\Install\ThirdPartyPackage;
use Laravel\Roster\ProjectManager;
use Laravel\Roster\ProjectScan;

/**
 * Installs the package's Boost resources into a scratch application, as Composer would,
 * and points Boost's project scanner at it.
 */
function boostApplication(): string
{
    $base = sys_get_temp_dir().DIRECTORY_SEPARATOR.'architecture-boost-'.bin2hex(random_bytes(4));
    $files = new Filesystem;

    $files->copyDirectory(__DIR__.'/../../resources/boost', $base.'/vendor/pharaonic/laravel-architecture/resources/boost');
    $files->put($base.'/composer.json', (string) json_encode(['require' => ['pharaonic/laravel-architecture' => '*']]));
    $files->put($base.'/composer.lock', (string) json_encode([
        'packages' => [['name' => 'pharaonic/laravel-architecture', 'version' => '1.0.0']],
        'packages-dev' => [],
    ]));

    $project = new class($base) extends ProjectManager
    {
        public function __construct(private string $base) {}

        public function instance(): ProjectScan
        {
            return ProjectScan::scan($this->base);
        }
    };

    app()->instance(ProjectManager::class, $project);

    return $base;
}

beforeEach(function () {
    if (! class_exists(ThirdPartyPackage::class) || ! class_exists(SkillComposer::class) || ! class_exists(ProjectScan::class)) {
        $this->markTestSkipped('Needs Laravel Boost 2 with Roster 1, which the highest dependencies install.');
    }

    $this->boostBase = boostApplication();
});

afterEach(function () {
    if (isset($this->boostBase)) {
        (new Filesystem)->deleteDirectory($this->boostBase);
    }
});

test('Boost discovers the guideline and the skill', function () {
    $package = ThirdPartyPackage::discover(app(ProjectManager::class))->get('pharaonic/laravel-architecture');

    $this->assertNotNull($package, 'Boost lists the package.');
    $this->assertTrue($package->hasGuidelines);
    $this->assertTrue($package->hasSkills);
});

test('Boost composes the guideline and the skill for the selected package', function () {
    $config = new GuidelineConfig;
    $config->aiGuidelines = ['pharaonic/laravel-architecture'];
    $config->hasSkills = true;

    $guidelines = app(GuidelineComposer::class)->config($config)->guidelines();
    $this->assertTrue($guidelines->has('pharaonic/laravel-architecture/core'), 'Guideline keys: '.$guidelines->keys()->implode(', '));
    $this->assertStringContainsString('Architecture (pharaonic/laravel-architecture)', (string) $guidelines->get('pharaonic/laravel-architecture/core')['content']);

    $skills = app(SkillComposer::class)->config($config)->skills();
    $this->assertTrue($skills->has('architecture-development'), 'Skill keys: '.$skills->keys()->implode(', '));
});
