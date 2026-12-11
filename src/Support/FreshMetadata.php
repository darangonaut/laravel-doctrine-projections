<?php

declare(strict_types=1);

namespace Darangonaut\DoctrineProjections\Support;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * The mapping as it is on disk, read without touching the application's
 * metadata cache.
 *
 * A production metadata cache (APCu, file) survives a deploy, so reading
 * through it would answer with yesterday's mapping. The obvious fix is to
 * clear it — and that was the fix here, until it turned out `--check` and
 * `--dry` went through it too. A command whose whole job is to report
 * without changing anything was emptying a cache shared with every request
 * in flight, on a live server, every time CI ran it.
 *
 * Reading through a cache of our own gets the same fresh metadata without
 * that: the factory finds nothing in it and rebuilds from the mapping
 * files, exactly as it would after a clear.
 *
 * @internal
 */
final class FreshMetadata
{
    /** @return list<ClassMetadata<object>> */
    public static function of(EntityManagerInterface $em): array
    {
        $configuration = $em->getConfiguration();
        $applicationCache = $configuration->getMetadataCache();

        $factory = $em->getMetadataFactory();

        if ($applicationCache === null) {
            return $factory->getAllMetadata();
        }

        $ours = new ArrayAdapter;

        // Both, because the factory copies the pool the first time it
        // initialises: setting it on the Configuration alone would reach
        // only a factory that has not been used yet.
        $configuration->setMetadataCache($ours);
        $factory->setCache($ours);

        try {
            return $factory->getAllMetadata();
        } finally {
            $configuration->setMetadataCache($applicationCache);
            $factory->setCache($applicationCache);
        }
    }
}
