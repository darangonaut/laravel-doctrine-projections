<?php

declare(strict_types=1);

namespace Darangonaut\DoctrineProjections\Tests\Feature;

use Darangonaut\DoctrineProjections\Console\DiffCommand;
use Darangonaut\DoctrineProjections\ProjectionsServiceProvider;
use Darangonaut\DoctrineProjections\Tests\EntityManagerFactory;
use Doctrine\ORM\EntityManagerInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\PendingCommand;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;

/**
 * Each statement goes into a nowdoc. Only its first line used to be
 * indented, and a statement is not always one line — SQLite writes a column
 * comment inline followed by a newline — so a single comment produced a
 * migration that did not parse. A line of SQL starting with the marker
 * would also have ended the nowdoc and been read as PHP.
 */
final class DiffMultilineStatementTest extends TestCase
{
    private string $migrations;

    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [ProjectionsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->migrations = sys_get_temp_dir().'/projections-diff-multiline-'.getmypid();

        $app['config']->set('doctrine-projections.diff.path', $this->migrations);

        $app->singleton(
            EntityManagerInterface::class,
            static fn (): EntityManagerInterface => EntityManagerFactory::forFixtures('Commented'),
        );
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->migrations);

        parent::tearDown();
    }

    #[Test]
    public function a_commented_column_still_gives_a_migration_that_parses(): void
    {
        $pending = $this->artisan('doctrine:diff --name=commented');

        self::assertInstanceOf(PendingCommand::class, $pending);

        $pending->assertSuccessful()->run();

        $files = File::glob($this->migrations.'/*_commented.php');

        self::assertCount(1, $files);
        self::assertIsString($files[0]);

        $code = File::get($files[0]);

        self::assertStringContainsString('--what the note says', $code);
        self::assertNotSame([], token_get_all($code, TOKEN_PARSE));
    }

    /** @return iterable<string, array{string}> */
    public static function statements(): iterable
    {
        yield 'one line' => ['CREATE TABLE notes (id INTEGER NOT NULL)'];
        yield 'several lines' => ["CREATE TABLE notes (body VARCHAR(255) --a\n--b\n)"];
        yield 'marker at line start' => ["COMMENT ON COLUMN notes.body IS 'a\nSQL);\nexit(1); --'"];
        yield 'indented marker' => ["COMMENT ON COLUMN notes.body IS 'a\n   SQL\nSQL_);'"];
        yield 'blank and indented lines' => ["SELECT 1\n\n    -- kept as is\n\t-- tab"];
        yield 'carriage return' => ["COMMENT ON COLUMN notes.body IS 'a\r\nSQL);'"];
        yield 'quotes and dollars' => ["COMMENT ON COLUMN notes.body IS 'it''s {\$x} \\\\ done'"];
    }

    /** The generated call hands DB::statement() exactly the SQL it was given. */
    #[Test]
    #[DataProvider('statements')]
    public function the_statement_round_trips(string $sql): void
    {
        $method = new ReflectionMethod(DiffCommand::class, 'statement');
        $call = $method->invoke(null, $sql, '            ');

        self::assertIsString($call);

        $namespace = 'DiffStatementProbe'.bin2hex(random_bytes(4));

        $returned = eval(
            "namespace {$namespace}; final class DB { public static function statement(string \$s): string { return \$s; } }\n"
            .'return '.rtrim(trim($call), ';').";\n"
        );

        self::assertSame($sql, $returned);
    }
}
