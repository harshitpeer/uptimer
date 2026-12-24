<?php

use App\Models\User;
use App\Services\Updates\ReleaseFeed;
use App\Services\Updates\Updater;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    config(['uptimer.version' => '1.0.0', 'uptimer.repository' => 'https://github.com/acme/uptimer', 'uptimer.update_check' => true, 'uptimer.docker' => false]);

    // An install of its own, so that no test can replace this project's files.
    $this->folder = sys_get_temp_dir().'/uptimer-update-'.bin2hex(random_bytes(6));
    $this->root = $this->folder.'/install';
    $this->app->useStoragePath($this->root.'/storage');
    $this->app->instance(Updater::class, new Updater($this->root));
});

afterEach(function () {
    // RefreshDatabase cleans up the default connection, so give it back.
    config(['database.default' => 'sqlite']);
    File::deleteDirectory($this->folder);
});

/**
 * @param  array<string, string>  $files
 */
function writeFiles(string $folder, array $files): void
{
    foreach ($files as $path => $contents) {
        File::ensureDirectoryExists(dirname("{$folder}/{$path}"));
        file_put_contents("{$folder}/{$path}", $contents);
    }
}

/**
 * An installed 1.0.0 with a SQLite database that has one row in it.
 */
function installOldVersion(string $root): void
{
    writeFiles($root, [
        '.env' => 'APP_KEY=secret',
        'artisan' => 'old',
        'app/Kept.php' => 'old',
        'app/Removed.php' => 'old',
        'vendor/autoload.php' => 'old',
        'bootstrap/cache/packages.php' => 'old',
        'public/.htaccess' => "old rules\n# php -- BEGIN cPanel-generated handler, do not edit\nAddHandler php84\n# php -- END cPanel-generated handler, do not edit\n",
        'public/mine.txt' => 'mine',
        'storage/app/mine.txt' => 'mine',
        'storage/framework/.gitignore' => '',
        'database/database.sqlite' => '',
    ]);

    config([
        'database.connections.install' => [...config('database.connections.sqlite'), 'database' => $root.'/database/database.sqlite'],
        'database.default' => 'install',
    ]);
    DB::statement('create table notes (body text)');
    DB::table('notes')->insert(['body' => 'precious']);
}

/**
 * Publish a release on the fake GitHub. Its artisan notes how it was called.
 *
 * @param  array<string, string>  $files
 */
function publishRelease(string $folder, string $version = '1.1.0', array $files = [], ?string $sha256 = null): void
{
    File::ensureDirectoryExists($folder);
    $zip = new ZipArchive;
    $zip->open("{$folder}/release.zip", ZipArchive::CREATE);

    foreach ([
        'artisan' => '<?php file_put_contents(__DIR__."/called.txt", implode(" ", array_slice($argv, 1)));',
        'app/Kept.php' => 'new',
        'config/uptimer.php' => "<?php return ['version' => '{$version}'];",
        'public/.htaccess' => "new rules\n",
        'vendor/autoload.php' => 'new',
        ...$files,
    ] as $path => $contents) {
        $zip->addFromString("uptimer/{$path}", $contents);
    }

    $zip->close();

    $release = [
        'tag_name' => "v{$version}",
        'html_url' => "https://github.com/acme/uptimer/releases/tag/v{$version}",
        'assets' => [[
            'name' => 'uptimer.zip',
            'browser_download_url' => 'https://github.com/acme/uptimer/uptimer.zip',
            'digest' => 'sha256:'.($sha256 ?? hash_file('sha256', "{$folder}/release.zip")),
        ]],
    ];

    Http::fake([
        'api.github.com/repos/acme/uptimer/releases/latest' => Http::response($release),
        "api.github.com/repos/acme/uptimer/releases/tags/v{$version}" => Http::response($release),
        'github.com/acme/uptimer/uptimer.zip' => Http::response(file_get_contents("{$folder}/release.zip")),
    ]);
}

it('replaces the files, keeps data and hands over to the new version', function () {
    Sleep::fake();
    installOldVersion($this->root);
    publishRelease($this->folder);

    $this->artisan('uptimer:update', ['--no-interaction' => true])->assertSuccessful();

    expect(file_get_contents("{$this->root}/app/Kept.php"))->toBe('new')
        ->and("{$this->root}/app/Removed.php")->not->toBeFile()
        ->and("{$this->root}/bootstrap/cache/packages.php")->not->toBeFile()
        ->and(file_get_contents("{$this->root}/.env"))->toBe('APP_KEY=secret')
        ->and("{$this->root}/public/mine.txt")->toBeFile()
        ->and("{$this->root}/storage/app/mine.txt")->toBeFile()
        ->and(file_get_contents("{$this->root}/public/.htaccess"))->toContain('new rules', 'AddHandler php84')->not->toContain('old rules')
        ->and(file_get_contents("{$this->root}/called.txt"))->toBe('uptimer:update --finish --no-interaction')
        ->and(app(Updater::class)->isPending())->toBeTrue()
        ->and(app()->isDownForMaintenance())->toBeTrue();
});

it('backs up the settings, the database and the old files', function () {
    Sleep::fake();
    installOldVersion($this->root);
    publishRelease($this->folder);

    $this->artisan('uptimer:update', ['--no-interaction' => true])->assertSuccessful();

    $backup = app(Updater::class)->pendingBackup();
    $database = new PDO("sqlite:{$backup}/database.sqlite");
    expect($database->query('select body from notes')->fetchColumn())->toBe('precious')
        ->and(file_get_contents("{$backup}/.env"))->toBe('APP_KEY=secret')
        ->and(file_get_contents("{$backup}/files/app/Removed.php"))->toBe('old');
});

it('puts the old files back when one can’t be replaced', function () {
    Sleep::fake();
    installOldVersion($this->root);
    // A folder with something in it can't be overwritten by a file.
    publishRelease($this->folder, files: ['zz-last' => 'new']);
    $updater = app(Updater::class);
    $updater->lock();
    $newFiles = $updater->download(app(ReleaseFeed::class)->latest());
    $this->travelTo('2027-01-01 00:00:00');
    writeFiles(storage_path('app/backups/20270101-000000-v1.0.0/files/artisan'), ['in-the-way' => '']);

    expect(fn () => $updater->install($newFiles, app(ReleaseFeed::class)->latest()))->toThrow(RuntimeException::class, 'Could not replace artisan');

    expect(file_get_contents("{$this->root}/app/Kept.php"))->toBe('old')
        ->and("{$this->root}/app/Removed.php")->toBeFile()
        ->and(file_get_contents("{$this->root}/vendor/autoload.php"))->toBe('old')
        ->and(file_get_contents("{$this->root}/artisan"))->toBe('old')
        ->and($updater->isPending())->toBeFalse()
        ->and(app()->isDownForMaintenance())->toBeFalse();
});

it('changes nothing when the release can’t be used', function (array $release) {
    installOldVersion($this->root);
    publishRelease($this->folder, ...$release);

    $this->artisan('uptimer:update', ['--no-interaction' => true])->assertFailed();

    expect(file_get_contents("{$this->root}/app/Kept.php"))->toBe('old')
        ->and(app()->isDownForMaintenance())->toBeFalse();
})->with([
    'wrong checksum' => [['sha256' => str_repeat('0', 64)]],
    'another version inside' => [['files' => ['config/uptimer.php' => "<?php return ['version' => '9.9.9'];"]]],
    'needs a newer PHP' => [['files' => ['vendor/composer/platform_check.php' => '<?php if (!(PHP_VERSION_ID >= 990000)) {}']]],
]);

it('does nothing when the latest version is installed', function () {
    installOldVersion($this->root);
    publishRelease($this->folder, '1.0.0');

    $this->artisan('uptimer:update', ['--no-interaction' => true])->assertSuccessful();

    expect(file_get_contents("{$this->root}/app/Kept.php"))->toBe('old');
});

it('refuses to go back to an older version', function () {
    installOldVersion($this->root);
    publishRelease($this->folder, '0.9.0');

    $this->artisan('uptimer:update', ['--to' => '0.9.0', '--no-interaction' => true])->assertFailed();
});

it('refuses installs that are updated another way', function (Closure $arrange) {
    installOldVersion($this->root);
    $arrange($this->root);

    $this->artisan('uptimer:update', ['--no-interaction' => true])->assertFailed();

    Http::assertNothingSent();
})->with([
    'Docker' => [fn () => config(['uptimer.docker' => true])],
    'Git' => [fn (string $root) => writeFiles($root, ['.git/HEAD' => ''])],
]);

it('wants a backup of databases it can’t back up itself', function () {
    installOldVersion($this->root);
    publishRelease($this->folder);
    $updater = Mockery::mock(Updater::class, [$this->root])->makePartial();
    $updater->shouldReceive('canBackUpDatabase')->andReturnFalse();
    $updater->shouldNotReceive('download');
    $this->app->instance(Updater::class, $updater);

    $this->artisan('uptimer:update', ['--no-interaction' => true])->assertFailed();
});

it('lets cron finish an update and reopen', function () {
    writeFiles($this->root, [
        'storage/framework/.gitignore' => '',
        'storage/app/updates/pending.json' => json_encode(['version' => '1.1.0', 'backup' => '/backup', 'was_down' => false]),
        'storage/app/backups/20260101-000000-v0.8.0/.env' => '',
        'storage/app/backups/20260201-000000-v0.9.0/.env' => '',
        'storage/app/backups/20260301-000000-v1.0.0/.env' => '',
    ]);
    $this->artisan('down');

    app(Updater::class)->finishIfPending();

    expect(app(Updater::class)->isPending())->toBeFalse()
        ->and(app()->isDownForMaintenance())->toBeFalse()
        ->and(array_map(basename(...), File::directories(storage_path('app/backups'))))->toBe(['20260201-000000-v0.9.0', '20260301-000000-v1.0.0']);
});

it('leaves the site closed after an update if it was closed before', function () {
    writeFiles($this->root, [
        'storage/framework/.gitignore' => '',
        'storage/app/updates/pending.json' => json_encode(['version' => '1.1.0', 'backup' => '/backup', 'was_down' => true]),
    ]);
    $this->artisan('down');

    $this->artisan('uptimer:update', ['--finish' => true, '--no-interaction' => true])
        ->expectsOutputToContain('Uptimer is now on version 1.0.0')
        ->assertSuccessful();

    expect(app()->isDownForMaintenance())->toBeTrue();
});

it('tells admins about a newer version', function (string $latest, bool $isShown) {
    publishRelease($this->folder, $latest);
    app(ReleaseFeed::class)->refreshIfStale();

    $page = $this->actingAs(User::factory()->admin()->create())->get(route('admin'))->assertOk();

    $isShown ? $page->assertSee("Uptimer {$latest} is available") : $page->assertDontSee('is available');
})->with([
    'newer' => ['1.10.0', true],
    'the same' => ['1.0.0', false],
]);

it('asks GitHub once a day', function () {
    publishRelease($this->folder);
    $releases = app(ReleaseFeed::class);

    $releases->refreshIfStale();
    $this->travel(23)->hours();
    $releases->refreshIfStale();
    Http::assertSentCount(1);

    $this->travel(2)->hours();
    $releases->refreshIfStale();
    Http::assertSentCount(2);
});

it('never contacts GitHub when update checks are off', function () {
    config(['uptimer.update_check' => false]);

    app(ReleaseFeed::class)->refreshIfStale();

    Http::assertNothingSent();
});

it('carries on when GitHub can’t be reached', function () {
    Http::fake(['api.github.com/*' => Http::failedConnection()]);

    app(ReleaseFeed::class)->refreshIfStale();

    expect(app(ReleaseFeed::class)->available())->toBeNull();
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('User-Agent', 'Uptimer/1.0.0'));
});

it('keeps an update unfinished and the site closed when the database can’t be updated', function () {
    writeFiles($this->root, [
        'storage/framework/.gitignore' => '',
        'storage/app/updates/pending.json' => json_encode(['version' => '1.1.0', 'backup' => '/the-backup', 'was_down' => false]),
        'migrations/2027_01_01_000000_broken.php' => '<?php throw new RuntimeException("Broken migration");',
    ]);
    $this->artisan('down');
    app('migrator')->path($this->root.'/migrations');

    $this->artisan('uptimer:update', ['--finish' => true, '--no-interaction' => true])
        ->expectsOutputToContain('Broken migration')
        ->expectsOutputToContain('/the-backup')
        ->assertFailed();

    expect(app(Updater::class)->isPending())->toBeTrue()
        ->and(app()->isDownForMaintenance())->toBeTrue();
});
