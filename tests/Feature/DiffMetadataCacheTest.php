<?php

declare(strict_types=1);

namespace Darangonaut\DoctrineProjections\Tests\Feature;

use Darangonaut\DoctrineProjections\ProjectionsServiceProvider;
use Darangonaut\DoctrineProjections\Tests\EntityManagerFactory;
use Doctrine\ORM\EntityManagerInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\PendingCommand;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * `doctrine:diff` used to clear the application's metadata cache to get
 * fresh mapping — `--dry` included. That cache is shared with every request
 * in flight, so a dry run on a live server had a side effect it promised not
 * to have. The generator stopped doing this in 0.8; the diff had been missed.
 */
final class DiffMetadataCacheTest extends TestCase
{
    private string $migrations;

    private ArrayAdapter $cache;

    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [ProjectionsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->migrations = sys_get_temp_dir().'/projections-diff-cache-'.getmypid();
        $this->cache = new ArrayAdapter;

        $app['config']->set('doctrine-projections.diff.path', $this->migrations);

        $cache = $this->cache;

        $app->singleton(
            EntityManagerInterface::class,
            static function () use ($cache): EntityManagerInterface {
                $em = EntityManagerFactory::forFixtures('Entities');
                $em->getConfiguration()->setMetadataCache($cache);

                // what the application put there
                $cache->save($cache->getItem('something.the.app.cached')->set('still here?'));

                return $em;
            },
        );
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->migrations);

        parent::tearDown();
    }

    private function command(string $command): PendingCommand
    {
        $pending = $this->artisan($command);

        self::assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }

    #[Test]
    public function a_dry_run_leaves_the_application_cache_alone(): void
    {
        $this->command('doctrine:diff --dry')
            ->expectsOutputToContain('CREATE TABLE')
            ->assertSuccessful();

        self::assertTrue(
            $this->cache->getItem('something.the.app.cached')->isHit(),
            'a dry run threw away what the application had cached',
        );
        self::assertSame([], File::glob($this->migrations.'/*.php'));
    }

    #[Test]
    public function a_real_run_leaves_it_alone_too(): void
    {
        $this->command('doctrine:diff')->assertSuccessful();

        self::assertTrue($this->cache->getItem('something.the.app.cached')->isHit());
        self::assertCount(1, File::glob($this->migrations.'/*.php'));
    }

    #[Test]
    public function the_configured_cache_is_put_back_afterwards(): void
    {
        $this->command('doctrine:diff --dry')->assertSuccessful();

        $em = $this->app?->make(EntityManagerInterface::class);

        self::assertInstanceOf(EntityManagerInterface::class, $em);
        self::assertSame($this->cache, $em->getConfiguration()->getMetadataCache());
    }
}
