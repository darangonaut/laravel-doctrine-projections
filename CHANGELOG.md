# Changelog

All notable changes to this package are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Fixed

- A test that ran `doctrine:diff` twice "in the same second" failed when
  the two runs straddled a second boundary. The migration timestamp now
  comes from Laravel's `Date` facade, so the test freezes the clock.
  `doctrine:diff` itself behaves as before.

- The changelog's version headings from 0.8.0 on were not links.

## [0.9.2] — 2026-12-11

### Fixed

- **Ordered relations crashed on Doctrine ORM 3.8.** The ORM now hands
  `orderBy` directions over as PHP's `SortDirection` enum instead of a
  string; the generator reads both.
- **`doctrine:diff --dry` emptied the application's metadata cache.** The
  0.8 fix for `--check` and `--dry` covered the generator and missed the
  diff command, which still cleared the cache to read fresh mapping. It
  now reads past the cache the same way the generator does, so neither a
  dry run nor a real one touches it.

- **A quote or backslash in a mapped name broke the generated model.**
  Table, column, join table, discriminator and connection names were
  pasted between single quotes as they were, so `it's` produced a file
  that did not parse and a crafted name could end the string and continue
  as code. Every name is now written with `var_export()`, and a column
  whose name would close the docblock is left out of the `@property`
  lines.

- **A column comment on SQLite made `doctrine:diff` write a migration that
  did not parse.** SQLite puts the comment inline, so the statement spans
  several lines, and only the first was indented inside the nowdoc. Every
  line is indented now, and a SQL line that starts with the nowdoc marker
  no longer ends it early — the marker grows until it is unique.

- **`symfony/cache` was a dev dependency the package needs at runtime.**
  Reading fresh metadata goes through Symfony's `ArrayAdapter` whenever
  the application has a metadata cache, so an application that configured
  one from another PSR-6 library got "class not found" from
  `doctrine:projections`. It is now in `require`.

## [0.9.1] — 2026-07-31

A fourth list of forty-five scenarios, aimed at the same Laravel side as
the third — the area that had produced twelve findings. It produced one,
and that one is in the test suite rather than the package. Nothing about
how the package behaves changed; this is tests and documentation.

### Fixed

- **The test suite had no event dispatcher.** Capsule installs none, so
  for three rounds not a single model event fired — including the four
  this package registers as a layer of its write lock. That layer looked
  exercised and was not. With a dispatcher in place: read events fire and
  observers see `retrieved`, and write events never fire because `save()`
  and `delete()` refuse before Eloquent gets as far as dispatching one.

- **`ReadOnlyModel`'s docblock claimed three layers "each covering what
  the others miss".** The events cover nothing today. It now says what is
  actually true, and why the listeners stay anyway.

### Documented

Five things that cannot be fixed in code, each measured first:

- `Auth::login($user, remember: true)` writes a token to the user's row
  and is refused. Plain login and policies both work.
- `Model::factory()` on a projection is a `BadMethodCallException`.
- A projection's class name does not belong in a morph column — the
  namespace is a config value and the file is build output. Use
  `Relation::enforceMorphMap()`.
- `RefreshDatabase` rolls back Laravel's connection; Doctrine on its own
  connection is untouched, so its writes survive into the next test. One
  connection for both — `SharedPdoDriver` — is the answer.
- A projection and an entity model with the same short name resolve to
  the same policy class.

### Verified, unchanged

Policy discovery, nested route binding, `withoutGlobalScope()`,
`retrieved` and observers, `replicate()`, JSON column operators,
`cursor()`, `withCount`/`has`/`doesntHave`/`with`, pagination totals, a
custom collection, `$appends`, two subclasses of one projection at once,
`$table` and `booted()` overridden in a subclass, `SoftDeletes` bolted on
in a subclass (reads pass, all three write paths refuse), morph maps, a
queued job carrying loaded relations, `forceFill`, `modelKeys()` and
`withoutTimestamps()`.

## [0.9.0] — 2026-07-31

A third list of fifty scenarios, aimed where the earlier two were not:
the places a projection meets the rest of Laravel — queues, caches, route
binding, validation — plus concurrency and the Doctrine column shapes
that had never been put on a row.

Twelve findings on fifty scenarios, up from six. That is not noise; it is
where the round went. The mapping and query surfaces are well covered by
now, and this side had never had the same treatment.

**A minor, not a patch** — one class of query returns different rows, and
a few things that used to run now refuse. Each is in
[UPGRADING.md](UPGRADING.md).

### Fixed

- **A projection could read a different database than its entity.** The
  generated model carries a table name and nothing else, so it went to
  `database.default` wherever Doctrine was pointed. Measured with two
  SQLite files: the projection returned the row from the wrong one,
  without a word. There is now a `connection` config option, and the
  command compares the two sides where it can.

- **`toJson()` threw on any projection with a `time` or `simple_array`
  column.** Eloquent flushes its cached cast objects back through each
  cast's `set()` inside `getAttributes()`, which `toJson()`, `refresh()`,
  `getDirty()` and serializing a model for a queue or cache all reach.
  Both casts this package ships refused there, so a read raised
  `ReadOnlyProjection`. They convert now; the write lock has not moved.

- **`chunkById()` on a composite-key projection walked part of the
  table.** Three rows in, one callback with one row, `true` returned —
  in the method people reach for precisely because the table is too big
  to trust themselves with. It refuses now, along with `chunkByIdDesc`,
  `eachById`, `lazyById`, `lazyByIdDesc` and an unordered
  `chunk`/`cursorPaginate`/`lazy`. Naming a column still works.

- **`getRouteKey()` returned null on a composite-key projection**, so
  `route('seats.show', $seat)` produced `/seats/`. Route binding the
  other way was a permanent 404 by way of two PHP deprecations. Both
  refuse now; binding on a named field still works.

- **A boolean primary key lost half its table.** `whereKey()` casts when
  the key type is 'string' and `(string) false` is the empty string, so
  `find(false)` queried `where enabled = ''`. `find(true)` worked, which
  is what made it worth finding.

- **A `namespace` with a leading or trailing backslash produced a parse
  error in every generated file** — after a run that reported success and
  wrote all of them. `'\App\Models\Projections'` is how the same name
  is written nearly everywhere else in PHP. It is normalised now, and a
  value that cannot be a namespace is refused before anything is written.

- **`--check` was permanently red after a CRLF checkout.** `core.autocrlf`
  turns the generated `\n` into `\r\n`, the byte comparison reported
  every projection as out of date, and regenerating did not help. Only
  the comparison is normalised; what gets written is still `\n`.

- Two clearer failures: `path` pointing at a file no longer surfaces as a
  raw `mkdir(): File exists`, and "nothing was generated" now says
  whether an `entities.only`/`except` pattern is the reason.

### Added

- **`connection`** in `config/doctrine-projections.php`. Null keeps
  today's behaviour.

- **Three new warnings**, each for a column the two sides read
  differently: a built-in Doctrine type replaced through
  `Type::overrideType()`, a `blob`/`binary` column (a stream on the
  entity, and on the projection a string or a stream depending on the
  driver), and a pure enum behind `enumType:`.

- README on `exists:`/`unique:` not seeing the inheritance scope, and on
  the command projecting one EntityManager.

### Verified, unchanged

Queues and caches round-trip a projection and it comes back read-only and
still scoped; restoring one as a sibling subclass fails rather than
succeeding quietly. Two generates at once leave a complete set of files,
and a reader running flat out against a directory being rewritten never
saw a partial or missing file — 5050 reads, none of them torn. Also:
backed enums of both kinds, `ascii_string`, `smallint`, `float`,
embeddable prefixes, `orphanRemoval`, `fetch: EAGER`, a 63-character
table name, columns with diacritics, an entity in the global namespace,
200 entities in 0.07s, and `open_basedir`.

## [0.8.1] — 2026-07-31

No change for anyone installing the package — `tests/` is export-ignored,
so the archive is identical to 0.8.0. Tagged so a release exists whose CI
is green.

### Fixed

- A test fixture directory was named `xml` under a namespace called
  `Xml`. macOS does not care and Linux does, so the suite was green on
  the machine it was written on and failed four CI jobs on the next push.
  A new test now compares every declared namespace in `src/` and `tests/`
  against its path, case included — the same hazard the generator already
  refuses entities over.

## [0.8.0] — 2026-07-31

A second list of fifty scenarios, worked through end to end. Six fixes on
fifty scenarios — 12 %, down from 24 % the round before. Four of the six
were silent.

**A minor, not a patch** — one class of query now returns different rows,
and two commands stopped having a side effect they used to have. Each is
in [UPGRADING.md](UPGRADING.md).

### Fixed

- **An abstract class under a single-table root with no concrete
  subclasses returned every row in the table.** Nothing concrete can
  carry its discriminator, so it owns no row — Doctrine answers 0 and
  emits `WHERE 1=0`. The projection had no scope at all and answered with
  the whole table, without a word.

- **`--check` and `--dry` emptied the application's metadata cache.** A
  production cache (APCu, file) is shared with every request in flight,
  and two commands whose entire job is to report without changing
  anything were clearing it — on a live server, every time CI ran. The
  mapping is now read through a cache of the generator's own, which gets
  the same fresh metadata and leaves the application's alone.

- **A regenerate left a window with no models at all.** The output
  directory was emptied before anything was written, so a request that
  had not yet autoloaded a projection got "Class not found" until the run
  finished. Files are now written first — each renamed over its target in
  one step — and only genuinely orphaned files are deleted afterwards.

- **A path containing `[`, `]`, `*` or `?` silently disabled the output
  directory's safety net.** `glob()` reads those as pattern syntax across
  the whole path, so a project checked out into `~/work [old]/app` listed
  as empty: the guard stopped protecting hand-written models, stale
  projections stopped being deleted, and `--check` stopped reporting
  orphans. Listing now goes through `File::files()`.

- **`save()` returned true when nothing had changed.** No UPDATE was
  issued, so no layer refused it — and the caller learned that saving a
  projection works. The promise is about the attempt.

### Added

- **A warning when the autoloader cannot see the generated classes.**
  After `composer dump-autoload --classmap-authoritative` the loader
  answers only from its classmap, so a projection written afterwards does
  not exist as far as the application is concerned — and the failure
  arrives much later as a bare "Class not found". Plain `--optimize`
  keeps the PSR-4 fallback and is not reported.

- README now says where in a deploy generation belongs, and what a
  long-running worker (Octane, Swoole) does and does not pick up.

### Verified, unchanged

Each of these has a test and a commit: `#[ORM\AssociationOverride]`,
custom naming strategies, two mapping drivers at once (attributes + XML),
backtick-quoted reserved names, repository classes, lifecycle callbacks,
entity listeners, `#[ORM\Cache]`, `#[ORM\Index]`, `#[ORM\UniqueConstraint]`,
extending a projection in a subclass, dates under a non-UTC application
timezone, a comma-decimal locale, `open_basedir`, and the same mapping
path listed several times.

The timezone one was written down as a suspicion. It did not hold.

## [0.7.0] — 2026-07-31

The rest of the scenario list, worked through end to end. Five fixes; the
two that mattered most were silent, and the other three turn a silent
failure into a loud one.

**A minor, not a patch** — three things that used to run now refuse. Each
is listed in [UPGRADING.md](UPGRADING.md).

### Fixed

- **An abstract class in the middle of a single-table hierarchy had no
  scope at all**, so it returned every row in the table. Measured:
  Doctrine 3 rows, the projection 4, and the extra one was a folder. The
  scope is now decided by whether the class is the root — the root stays
  unscoped, because "every node" is a real question; everything below it
  is scoped to its own value plus its subclasses'.

- **A failed write was reported as success.** `File::put()` returns false
  rather than throwing when the handler is off, and throws a raw
  `ErrorException` when it is on. Neither was looked at, so a run that
  wrote nothing still printed "3 projection(s) generated" and exited 0 —
  a green deploy over an application left without models. Deletion of
  stale files is checked too.

### Refused rather than allowed

- **A projection namespace your entities already live in.** It gave the
  generated model the entity's own fully qualified name; whichever the
  autoloader reached first won.

- **Two entities whose short names differ only in case.** `Order.php` and
  `order.php` are one file on macOS and Windows.

- **Overwriting an existing migration.** The name is the timestamp to the
  second plus `--name`, and the default name is `doctrine_diff`, so two
  ordinary runs in the same second resolved to one path.

### Added

- `UPGRADING.md`, and a README section saying which of the package's
  classes an application is expected to touch.

### Verified, unchanged

Self-referencing `OneToOne` and `ManyToMany`, two associations onto one
entity, mapped superclasses, entities with nothing but a key, long
identifiers, `indexBy` on a self-reference, `fetch`/`cascade`/
`orphanRemoval`, nullable columns in a composite key, and the Eloquent
surface an application actually uses — `chunk`, `cursor`, `lazy`,
`paginate`, route model binding, `replicate`, `toArray`, `toJson` — all
under `Model::shouldBeStrict()`.

Generation needs no database at all, which is now pinned by a test: it
reads mapping, not schema. 200 entities generate in 0.03s.

Three mappings turned out to be broken before a projection is involved,
and are documented rather than guarded: a non-backed enum, `enumType` on
a `json` column, and a discriminator column mapped as a field.

## [0.6.0] — 2026-07-30

Column types whose PHP shape the two sides disagreed on. Four of the
eight checked were wrong, and all four were quiet: no error, just a
different number or a different day.

**A minor, not a patch.** A `bigint` that handed you an `int` now hands
you a `string`, and a `decimal` that handed you a `float` does the same.
Comparisons with `===`, and JSON output where the value was a number, will
notice.

### Fixed

- **`bigint` and `decimal` keep every digit.** Doctrine returns a string
  for both, and not out of caution: an unsigned `BIGINT` goes past
  `PHP_INT_MAX`, and no float holds an arbitrary `DECIMAL`. Casting to
  `int` and `float` silently changed the value — measured on MySQL,
  `12345678901234.5678` came back as `12345678901234.568`. Both are cast
  to `string` now, exactly as Doctrine reports them.

  Laravel's `decimal:N` looked like the better fit and is not: it pads to
  a fixed scale, which on SQLite — where `DECIMAL` is not a real type —
  invents places Doctrine never reported.

- **A `time` column is anchored where Doctrine anchors it.** There is no
  time cast in Laravel, so `14:30:00` went through the datetime cast and
  came back as *today* at 14:30 while the entity said 1970-01-01 14:30 —
  the same clock time on two different days. The package now ships
  `Eloquent\Casts\TimeOfDay`, which mirrors
  `TimeImmutableType::convertToPHPValue()`.

- **`datetimetz` had no cast at all** and arrived as a string. It now goes
  through the immutable datetime cast, same instant on both sides.

- **`simple_array` arrived as `dom,kúrenie`** instead of a list. The
  package ships `Eloquent\Casts\SimpleArray`, matching
  `SimpleArrayType::convertToPHPValue()` down to returning an empty array
  for null rather than null.

Both shipped casts refuse writes, like everything else on a projection.

### Verified, unchanged

- `json` and `boolean` agree on all three drivers.
- A `date` column does **not** gain a time — the generator has always
  distinguished `immutable_date` from `immutable_datetime`. This was on
  the list as a suspicion and the list was wrong.

## [0.5.1] — 2026-07-30

Another round of invented scenarios. The bugs have moved: these are not
mistakes in reading the mapping any more, but in the places the package
touches Laravel and the filesystem — which is also why the differential
suite could not have found them.

### Fixed

- **A table mapped into its own schema lost it.** `getTableName()` returns
  the bare name, so `#[ORM\Table(name: 'entries', schema: 'archive')]`
  produced `$table = 'entries'` while SchemaTool created
  `archive.entries`. On PostgreSQL the projection would read whichever
  `entries` the search path finds first — an error, or a different table
  with the same name. `MappedTables` had the same gap, which made
  `doctrine:diff` read that table's DDL as touching something nobody maps.

- **The output directory is no longer wiped if it holds anything this
  command did not write.** It is emptied of `*.php` on every run, and
  `path` is one config value away from somewhere that matters —
  `app_path('Models')` instead of `app_path('Models/Projections')` would
  have taken every hand-written model with it. Stale *generated* files are
  still removed; a file without the `GENERATED` header stops the run
  before anything is deleted or written.

  If you deliberately keep other PHP in that directory, this will now
  fail. That is the intent.

- **Restoring a queued projection keeps its discriminator.** Laravel
  restores a serialized model with `newQueryWithoutScopes()` so a
  soft-deleted one can come back; a projection has no such case, and
  dropping the scope meant `CardPayment::find($cashPaymentId)` was null
  while the same id through a job handed back a `CardPayment` holding the
  cash payment's row. Only projections that actually have a discriminator
  scope get the override.

### Verified, unchanged

- `withCount()`, `withSum()`, `has()` and `whereHas()` over a relation
  carrying `#[ORM\OrderBy]` — Laravel drops the ordering when it rewrites
  a relation into a subquery, so the aggregates are correct. Now pinned by
  a test, since 0.3.3 is what put an `ORDER BY` there.
- A self-referencing `ManyToMany` and two associations onto the same
  entity: both keep their sides and keys straight.
- A mapped superclass gets no projection; everything extending it carries
  its columns and casts.
- An integer discriminator, on all three drivers.

## [0.5.0] — 2026-07-30

The release that stops finding bugs by hand.

Every earlier fix came from picking a mapping shape and checking it. That
worked — eight bugs in eleven shapes — but it never converged, because
the next shape nobody thought of was always the one still broken. This
release adds a test that asserts the two sides *agree* rather than
asserting a specific answer, and points it at three real databases.

Two more bugs turned up on the way. Both had the same shape as the rest:
nothing failed, the numbers were just wrong.

### Fixed

- **Single table inheritance scoped a class to its own discriminator
  value, excluding its subclasses.** A `CorporateCardPayment` is a
  `CardPayment`, and Doctrine returns it from `CardPayment` queries.
  Measured on a three-level hierarchy: the entity returned 3 rows, the
  projection returned 1. The scope now covers a class and everything
  below it — `where()` for a leaf, `whereIn()` for a class with children.

### Added

- **A differential test suite.** Doctrine and the generated projections
  run on one connection, and every mapped column, every association and
  its order, and every collection's keys must match. It is written
  against the mapping, so adding an entity to a fixture directory extends
  the coverage without touching a test.

- **CI runs it against SQLite, MySQL 8.4 and PostgreSQL 16.** The package
  was built entirely on SQLite while making driver-specific claims —
  that MySQL implicitly commits DDL, that a `CHANGE` preserves data.
  Those claims had never executed. They do now, and they hold.

- **Three divergences the package cannot remove are now reported at
  generation** instead of living in a list of limitations:
  - `indexBy` on a collection — Doctrine returns a map, an Eloquent
    relation returns a list, so `$config->settings['timezone']` is the
    setting through the entity and null through the projection.
  - A custom Doctrine type — the entity gets `convertToPHPValue()`, the
    projection gets what the column holds.
  - **An enabled Doctrine filter** — the one with teeth. A filter narrows
    entity queries and cannot narrow a projection: with a tenant filter
    on, the entity returned 2 rows and the projection returned all 4.

### Verified, unchanged

- `#[ORM\Version]` is a plain column and is projected correctly,
  including after Doctrine bumps it on flush.
- A table or column named with an SQL reserved word needs nothing
  special: Doctrine strips the backticks its own mapping asks for, and
  Eloquent quotes identifiers itself.

## [0.4.1] — 2026-07-30

Both found by checking what a to-one association onto a composite-key
entity generates. Neither changes behaviour — they stop the generated
file from stating things that are not true.

### Fixed

- **Foreign key columns are documented with the type they point at.** It
  was hardcoded to `int`, so an entity keyed by UUID produced
  `@property int|null $parent_uuid` for a `VARCHAR(36)` — wrong for every
  non-integer key, and static analysis believed it. A unit test asserted
  the wrong type, which is how it survived.

- **An association joining on several columns is skipped, with a
  warning.** Pointing at an entity with a composite key needs two join
  columns; `belongsTo` takes one. The generator emitted
  `belongsTo(Seat::class, 'seat_row')` and dropped the second silently,
  so the relation matched on the row letter alone and returned whichever
  seat in that row came first. Both key columns stay on the model, so the
  join can be written at the call site.

## [0.4.0] — 2026-07-30

A minor rather than a patch: `getKey()` used to return a value and now
throws. Nothing that reads rows is affected, but code comparing
composite-key models by key was getting wrong answers and will now get
an error instead.

### Fixed

- **`getKey()` on a composite-key projection refuses instead of answering
  null.** Eloquent asks it whenever it needs to identify a row and takes
  the answer at face value, so null for every row meant every row looked
  like the same one — silently. `$a->is($b)` was true for different
  seats, `unique()` turned three rows into none, `contains()` found a row
  that was not there, `modelKeys()` gave `[null, null, null]`, and
  `fresh()` on seat B1 handed back **A1**.

  Reading never touches the key, so `where()`, `get()`, `pluck()`, casts,
  ordering and `toArray()` are unaffected.

### Added

- **Columns that shadow an Eloquent `Model` property are reported.** A
  column called `exists` is not readable as `$model->exists`: PHP finds
  Model's own public property and never calls `__get`, so the answer is
  "this row is persisted" while the column says otherwise. The generator
  now warns and omits that column from the docblock, rather than telling
  every IDE and analyser something untrue. `getAttribute('exists')` still
  works, as does `toArray()`.

- **Associations that shadow a `Model` method are refused.** A method
  declared on the class silently replaces the one inherited from a trait,
  so an association named `delete` would have swapped the write lock for
  a relation with no warning from PHP at all.

  Words reserved by *SQL* need none of this: Doctrine strips the
  backticks its mapping asks for, and Eloquent quotes identifiers itself,
  so a table called `order` and a column called `key` were already fine.
  Now covered by tests.

## [0.3.3] — 2026-07-30

### Fixed

- **`#[ORM\OrderBy]` is now carried onto the relation.** It was dropped,
  so an association came back sorted through the entity and unsorted
  through the projection. On a list whose insertion order was the reverse
  of its `position`, the two sides returned the same rows in opposite
  order — nothing threw, the sequence was simply wrong.

  Doctrine keys `orderBy` by *field* name, so `dueOn` becomes `due_on`
  here; emitting the field name would ask the database for a column that
  does not exist. A field that cannot be resolved to a column raises
  `UnsupportedMapping` rather than generating a relation that silently
  ignores half its mapping.

## [0.3.2] — 2026-07-30

Found while checking that tightening a foreign key from nullable to
required behaves — it does. This turned up on the way.

### Fixed

- **Multi-word relations were documented under a name that does not
  exist.** The `@property` line was snake_cased while the generated method
  is camelCase, so a `blockedBy` association was advertised as
  `$task->blocked_by` — which Eloquent resolves to null, silently, while
  the docblock and every IDE insist it is the related model.
  `with('blocked_by')` threw `Call to undefined relationship`.

  Single-word relations hid it: `parent` and `tags` are identical in both
  spellings, and every fixture had only those. The foreign key column
  beside it stays snake_case, because that one really is a column.

## [0.3.1] — 2026-07-30

Both fixes came out of walking through the mapping shapes the README
calls edge cases and checking that they behave as documented. Embeddables
did; composite keys did not.

### Fixed

- **`delete()` on a composite-key projection now throws
  `ReadOnlyProjection`** instead of Laravel's
  `LogicException: No primary key defined on model`. Laravel checks for a
  primary key *before* firing the `deleting` event the lock hangs off, so
  the write was refused for the wrong reason and with an exception the
  package does not document. The trait overrides `delete()` directly, so
  every projection now refuses the same way whatever its key looks like.

- **`find()` and `findMany()` on a composite-key projection explain
  themselves.** With no `$primaryKey` they composed `where seats. = 1`
  and returned `no such column: seats.`, plus a PHP deprecation raised
  inside Eloquent. They now throw `UnsupportedMapping` naming the model
  and pointing at `->where([...])`.

### Documented

- Embeddables were listed only as "skipped". They get no projection of
  their own, but their columns appear on the embedding entity under their
  column names — `billing_street`, or bare `street` with
  `columnPrefix: false`. Now covered by tests, since Doctrine calls that
  field `billing.street` and emitting *that* would produce a property
  nobody can use.

## [0.3.0] — 2026-07-30

Everything here came out of walking through schema changes one at a time
and checking what happens when each one *fails*, rather than when it
succeeds. Two of the four scenarios tried turned up bugs.

### Added

- `Support\MappedTables` — every table the mapping owns, join tables
  included. The README previously showed a hand-rolled
  `array_map(getTableName(), ...)` for the DBAL schema asset filter, which
  silently omits join tables: Doctrine then cannot see a table it owns,
  and `doctrine:diff` asks for `--allow-destructive` on a join-table
  rebuild that loses nothing.

### Fixed

- **A legitimate join-table rebuild is no longer reported as a broken
  schema filter.** The classifier's owned-table list came from
  `getTableName()`, which has no entry for a join table, so
  `DROP TABLE task_tag` looked like dropping a table nobody maps — fatal,
  and not overridable by any flag. Renaming the table of a joined entity
  was enough to hit it, and the error blamed the wrong thing.

- **Generated migrations are now atomic where the database can roll DDL
  back** (SQLite, PostgreSQL). Laravel's SQLite grammar reports
  `supportsSchemaTransactions() === false`, so it runs migrations
  unwrapped — and on SQLite a column change is a table rebuild. A failure
  halfway through one left the table dropped, recreated and empty.

  Found by testing what happens when a migration fails rather than when it
  succeeds: tightening a column to `NOT NULL` while rows held `NULL`
  emptied a table of eight rows, and the migration was not even recorded
  as run. The same failure now leaves every row untouched.

  MySQL and MariaDB implicitly commit on DDL, so nothing is wrapped there.

### Documented

- Renaming a *table* is not something the diff can do: Doctrine detects a
  renamed column and carries the data across, but for a table it creates
  the new one empty and leaves the old one behind. Write that one by hand.
- Deleting an entity leaves its table in place. The schema filter stops
  showing it, so the diff has nothing to say — deliberate, since refusing
  to drop unmapped tables is what catches a broken filter.
  `doctrine:projections --check` still reports the orphaned model.

## [0.2.0] — 2026-07-30

### Changed

- **Renaming a column on SQLite no longer requires `--allow-destructive`.**
  SQLite has no `ALTER COLUMN`, so a rename is a table rebuild, and every
  rebuild was treated as data loss. `doctrine:diff` now reads the columns
  the table currently has and passes the rebuild when every one of them is
  carried across, reporting `Rebuilt in place: <table>`. A rebuild that
  leaves a column behind still needs the flag.

  The check compares against the live table on purpose. Comparing what the
  rebuild saves against what it restores is tautological — DBAL parks
  exactly what it means to carry, and omits a dropped column from the SQL
  entirely, so a drop and a rename are textually identical. That first
  attempt would have waved real data loss through; the integration test
  against real `SchemaTool` output is what caught it.

- `StatementClassifier` takes an optional second argument, a map of table
  to its current columns. Without it no rebuild is ever called lossless,
  so existing callers keep the old, safe behaviour.
- `ClassifiedStatements` gained `rebuiltTables`.

## [0.1.1] — 2026-07-30

### Fixed

- Dropped the Laravel 11 constraint: every 11.x release is blocked by
  security advisories, so Composer cannot install it — claiming support was
  meaningless.
- Loosened the `symfony/cache` dev constraint, which required PHP 8.4.1 and
  therefore made the PHP 8.3 the package claims untestable.
- The test EntityManager no longer forces native lazy objects, which need
  PHP 8.4.
- CI now pins `laravel/framework` and the matching `orchestra/testbench`
  instead of the individual `illuminate/*` packages. The framework
  *replaces* those, so pinning both was unsatisfiable and every matrix job
  failed before running a single test.

## [0.1.0] — 2026-07-30

First release.

### Added

- `doctrine:projections` generates read-only Eloquent models from Doctrine
  metadata, reading foreign keys, join tables and key types from the mapping
  rather than guessing them from Laravel conventions.
- Three-layer write lock: model events, `ReadOnlyBuilder` for bulk builder
  writes, and `ReadOnlyBelongsToMany` for pivot writes.
- `ReadOnlyBuilderCoverageTest` guards the hand-maintained blocklist against
  Laravel upgrades introducing new write methods.
- Single table inheritance support — subclasses get a discriminator global
  scope so they cannot return their siblings' rows.
- `doctrine:diff` generates a Laravel migration from the entity/database
  difference, classifying every statement as fatal, destructive or a warning.
- `--check` on `doctrine:projections` for CI: fails when regeneration would
  change the committed files.
- Optional `SharedPdoDriver` so Doctrine can run on Laravel's own PDO.
- PHPStan at level max in CI, with no baseline and no suppressions.
- `entities.only` / `entities.except` config to choose what gets projected;
  relations to excluded entities are skipped with a warning rather than
  emitted as references to classes that do not exist.

### Refused on purpose

- Class table inheritance (JOINED) — an entity spanning several tables cannot
  be a single Eloquent model.
- Composite primary keys — emitted with `$primaryKey = null` and a warning
  rather than silently reduced to the first column.
- Two entities sharing a short name — their projections would overwrite each
  other's file.

[Unreleased]: https://github.com/darangonaut/laravel-doctrine-projections/compare/v0.9.2...HEAD
[0.9.2]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.9.2
[0.9.1]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.9.1
[0.9.0]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.9.0
[0.8.1]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.8.1
[0.8.0]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.8.0
[0.7.0]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.7.0
[0.6.0]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.6.0
[0.5.1]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.5.1
[0.5.0]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.5.0
[0.4.1]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.4.1
[0.4.0]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.4.0
[0.3.3]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.3.3
[0.3.2]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.3.2
[0.3.1]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.3.1
[0.3.0]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.3.0
[0.2.0]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.2.0
[0.1.1]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.1.1
[0.1.0]: https://github.com/darangonaut/laravel-doctrine-projections/releases/tag/v0.1.0
