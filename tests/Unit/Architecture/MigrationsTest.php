<?php

use Illuminate\Support\Facades\File;

/**
 * Package pivot tables whose rows only link records and may follow them.
 */
const CASCADE_ALLOWED_TABLES = ['model_has_permissions', 'model_has_roles', 'role_has_permissions'];

const CASCADE_PATTERN = '/cascadeOnDelete\s*\(|onDelete\s*\(\s*[\'"]cascade[\'"]|on\s+delete\s+cascade/i';

/**
 * Split a migration into blocks that start at each Schema::create() or
 * Schema::table() call, with the table the block declares.
 *
 * Code before the first block gets an empty table name; raw SQL after a
 * block counts towards that block.
 *
 * @return list<array{table: string, code: string}>
 */
function migrationBlocks(string $code): array
{
    $parts = preg_split('/(?=Schema::(?:create|table)\s*\()/', $code, flags: PREG_SPLIT_NO_EMPTY) ?: [];
    $blocks = [];

    foreach ($parts as $part) {
        preg_match('/^Schema::(?:create|table)\s*\([^,]*?[\'"]([a-z0-9_]+)[\'"]/i', $part, $match);
        $blocks[] = ['table' => $match[1] ?? '', 'code' => $part];
    }

    return $blocks;
}

/**
 * Tables that a migration file lets the database delete in cascade.
 *
 * @return list<string>
 */
function cascadingTables(string $path): array
{
    $tables = [];

    foreach (migrationBlocks((string) file_get_contents($path)) as $block) {
        if (preg_match(CASCADE_PATTERN, $block['code']) === 1) {
            $tables[] = $block['table'];
        }
    }

    return $tables;
}

it('deletes nothing in cascade outside package pivot tables', function (string $directory) {
    foreach (File::files(base_path($directory)) as $file) {
        $forbidden = array_diff(cascadingTables($file->getPathname()), CASCADE_ALLOWED_TABLES);

        expect($forbidden)->toBe([], "{$file->getFilename()} deletes in cascade");
    }
})->with(['database/migrations', 'tests/Fixtures/database/migrations']);

it('detects every way to declare a cascade', function (string $code) {
    $path = tempnam(sys_get_temp_dir(), 'migration');
    file_put_contents($path, "<?php Schema::create('orders', function (\$table) { {$code} });");

    expect(cascadingTables($path))->toBe(['orders']);

    unlink($path);
})->with([
    'helper' => ['$table->foreignId("user_id")->constrained()->cascadeOnDelete();'],
    'on delete' => ["\$table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');"],
    'raw sql' => ["DB::statement('alter table orders add foreign key (user_id) references users on delete cascade');"],
]);

it('names the table of a package migration block', function () {
    $code = "Schema::create(\$tableNames['role_has_permissions'], static function (Blueprint \$table) {});";

    expect(migrationBlocks($code)[0]['table'])->toBe('role_has_permissions');
});
