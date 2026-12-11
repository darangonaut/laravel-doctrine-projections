<?php

declare(strict_types=1);

namespace Darangonaut\DoctrineProjections\Tests\Unit;

use Darangonaut\DoctrineProjections\Generation\ProjectionGenerator;
use Darangonaut\DoctrineProjections\Generation\RenderedProjection;
use Darangonaut\DoctrineProjections\Tests\EntityManagerFactory;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Names from the mapping used to be pasted between single quotes as they
 * were. A table called `it's` produced a file that did not parse, and a
 * column name could end the string and carry on as code. The Hostile
 * fixtures put a quote, a backslash, a `$` and a docblock terminator into
 * every name the generator writes: table, columns, key, join columns, join
 * table, discriminator column and values, ordering — and the connection.
 */
final class GeneratedSourceEscapingTest extends TestCase
{
    private const string BREAKOUT = "x */ \\exit(1); /* '); \\exit(1); ('";

    /** @return array<string, RenderedProjection> */
    private function generate(string $namespace): array
    {
        return (new ProjectionGenerator(
            EntityManagerFactory::forFixtures('Hostile'),
            $namespace,
            connection: "it's",
        ))->generate();
    }

    #[Test]
    public function every_generated_file_parses_and_runs_nothing_it_should_not(): void
    {
        foreach ($this->generate('HostileProjections') as $name => $projection) {
            $tokens = \PhpToken::tokenize($projection->code, TOKEN_PARSE);

            $exits = array_filter($tokens, static fn (\PhpToken $t): bool => $t->is(T_EXIT));

            self::assertSame([], $exits, $name.': a name escaped its string and became code');
        }
    }

    #[Test]
    public function the_names_reach_the_model_exactly_as_mapped(): void
    {
        $namespace = 'HostileProjections'.getmypid();
        $rendered = $this->generate($namespace);

        // Loaded from disk, as the application would: Label and Owner first,
        // the others reference them by class name.
        $dir = sys_get_temp_dir().'/'.$namespace;
        @mkdir($dir);

        foreach (['Label', 'Owner', 'Entry', 'SpecialEntry', 'OtherEntry'] as $class) {
            file_put_contents($dir.'/'.$class.'.php', $rendered[$class]->code);
            require $dir.'/'.$class.'.php';
            unlink($dir.'/'.$class.'.php');
        }

        rmdir($dir);

        $entry = new ($namespace.'\\Entry');
        self::assertInstanceOf(Model::class, $entry);

        self::assertSame("it's\\entries", $entry->getTable());
        self::assertSame("i'd", $entry->getKeyName());
        self::assertSame("it's", $entry->getConnectionName());
        self::assertSame(
            ["i'd", "o'clock", 'back\\slash\\', '{$dollar}', self::BREAKOUT],
            array_keys($entry->getCasts()),
        );
    }

    #[Test]
    public function relations_scopes_and_ordering_carry_the_names_as_literals(): void
    {
        $rendered = $this->generate('HostileProjections');

        $entry = $rendered['Entry']->code;
        self::assertStringContainsString("\$this->belongsTo(Owner::class, 'own\\'er_id')", $entry);
        self::assertStringContainsString(
            "\$this->belongsToMany(Label::class, 'entry\\'s_labels', 'ent\\'ry_id', 'la\\\\bel_id')",
            $entry,
        );

        self::assertStringContainsString(
            "\$query->whereIn('k\\'ind', ['it\\'s', 'o\\\\\\'ne']);",
            $rendered['SpecialEntry']->code,
        );
        self::assertStringContainsString(
            "\$query->where('k\\'ind', 'o\\\\\\'ne');",
            $rendered['OtherEntry']->code,
        );

        self::assertStringContainsString("->orderBy('o\\'clock', 'desc')", $rendered['Owner']->code);
    }

    /**
     * A docblock cannot quote, so a name that would close it is left out
     * of the `@property` lines rather than written. Everything else is
     * still documented.
     */
    #[Test]
    public function a_name_that_would_end_the_docblock_is_not_documented(): void
    {
        $code = $this->generate('HostileProjections')['Entry']->code;
        $docblock = substr($code, (int) strpos($code, '/**'), (int) strpos($code, '*/') - (int) strpos($code, '/**'));

        self::assertStringNotContainsString('exit', $docblock);
        self::assertStringContainsString("@property int \$o'clock", $docblock);
        self::assertStringContainsString('@property int|null $own\'er_id', $docblock);
    }
}
