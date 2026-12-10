<?php

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

$stopAndAsk = 'A human decides dependencies. Stop and ask before adding, removing, or allowlisting a package.';

/** @return array{exitCode: int|null, stdout: string, stderr: string} */
$runCheckDeps = function (string ...$arguments): array {
    $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/bin/check-deps', ...$arguments]);
    $process->run();

    return ['exitCode' => $process->getExitCode(), 'stdout' => $process->getOutput(), 'stderr' => $process->getErrorOutput()];
};

$fixtureRoot = fn (string $fixture): string => '--root='.dirname(__DIR__).'/Fixtures/check-deps/'.$fixture;

/**
 * Writes the three files the gate reads into a temp directory, runs the gate there, and removes the directory.
 *
 * @param  array<string, mixed>  $composer
 * @param  array<string, mixed>  $npm
 * @param  array<string, mixed>  $allowlist
 * @return array{exitCode: int|null, stdout: string, stderr: string}
 */
$runCheckDepsOn = function (array $composer, array $npm, array $allowlist) use ($runCheckDeps): array {
    $root = sys_get_temp_dir().'/check-deps-'.bin2hex(random_bytes(8));
    mkdir($root);

    foreach (['composer.json' => $composer, 'package.json' => $npm, 'dependencies.allow.json' => $allowlist] as $file => $contents) {
        file_put_contents("{$root}/{$file}", json_encode($contents, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
    }

    try {
        return $runCheckDeps("--root={$root}");
    } finally {
        array_map('unlink', glob("{$root}/*") ?: []);
        rmdir($root);
    }
};

/**
 * One allowlisted package in the first section of the given ecosystem, with the given version spec.
 *
 * @return array{exitCode: int|null, stdout: string, stderr: string}
 */
$runCheckDepsWithSpec = fn (string $ecosystem, mixed $spec): array => $ecosystem === 'composer'
    ? $runCheckDepsOn(['require' => ['acme/pkg' => $spec]], [], ['composer' => ['acme/pkg' => 'Reason.']])
    : $runCheckDepsOn([], ['dependencies' => ['pkg' => $spec]], ['npm' => ['pkg' => 'Reason.']]);

test('accepts a plain version constraint', function (string $ecosystem, string $spec) use ($runCheckDepsWithSpec) {
    ['exitCode' => $exitCode, 'stdout' => $stdout, 'stderr' => $stderr] = $runCheckDepsWithSpec($ecosystem, $spec);

    expect($exitCode)->toBe(0)
        ->and($stdout)->toBe("1 direct dependency is in dependencies.allow.json.\n")
        ->and($stderr)->toBe('');
})->with([
    'composer caret' => ['composer', '^1.2'],
    'composer tilde' => ['composer', '~1.2.3'],
    'composer comparators with a space' => ['composer', '>=1.0 <2.0'],
    'composer comparators with a comma' => ['composer', '>=1.0,<2.0'],
    'composer wildcard' => ['composer', '1.x'],
    'composer star wildcard' => ['composer', '8.3.*'],
    'composer double pipe' => ['composer', '^1 || ^2'],
    'composer single pipe' => ['composer', '^1 | ^2'],
    'composer prerelease' => ['composer', '2.0.0-beta.1'],
    'composer release candidate' => ['composer', '1.0.0-RC1'],
    'composer build metadata' => ['composer', '1.2.3+build.5'],
    'composer prerelease and build metadata' => ['composer', '1.2.3-beta.1+build.5'],
    'composer caret prerelease and build metadata' => ['composer', '^1.2.3-beta.1+build.5'],
    'composer release candidate and build metadata' => ['composer', '1.0.0-RC1+b'],
    'composer hyphen range' => ['composer', '1.2.3 - 2.3.4'],
    'composer stability flag' => ['composer', '^2.0@beta'],
    'composer exact' => ['composer', '=1.0.0'],
    'composer not equal' => ['composer', '!=1.0'],
    'composer v prefix' => ['composer', 'v1.2.3'],
    'composer four parts' => ['composer', '1.2.3.4'],
    'npm caret' => ['npm', '^1.2'],
    'npm tilde' => ['npm', '~1.2.3'],
    'npm comparators' => ['npm', '>=1.0 <2.0'],
    'npm wildcard' => ['npm', '1.x'],
    'npm uppercase wildcard' => ['npm', '1.X'],
    'npm star wildcard' => ['npm', '1.2.*'],
    'npm double pipe' => ['npm', '^1 || ^2'],
    'npm prerelease' => ['npm', '2.0.0-beta.1'],
    'npm dotted prerelease' => ['npm', '1.2.3-beta.1'],
    'npm build metadata' => ['npm', '1.2.3+build.5'],
    'npm prerelease and build metadata' => ['npm', '1.0.0-rc.1+build.5'],
    'npm dotted prerelease and build metadata' => ['npm', '1.2.3-beta.1+build.5'],
    'npm fifteen-digit major' => ['npm', '999999999999999.0.0'],
    'npm caret prerelease' => ['npm', '^1.2.3-rc.1'],
    'npm hyphen range' => ['npm', '1.2.3 - 2.3.4'],
    'npm any version' => ['npm', '>=0'],
    'npm exact' => ['npm', '=1.0.0'],
]);

test('rejects a version spec that is not a plain version constraint', function (string $ecosystem, string $spec) use ($runCheckDepsWithSpec, $stopAndAsk) {
    ['exitCode' => $exitCode, 'stdout' => $stdout, 'stderr' => $stderr] = $runCheckDepsWithSpec($ecosystem, $spec);

    expect($exitCode)->toBe(1)
        ->and($stderr)->toContain('uses "'.$spec.'", which is not a plain version constraint.')
        ->and($stderr)->toContain($stopAndAsk)
        ->and($stdout)->toBe('');
})->with([
    'composer dev suffix' => ['composer', '2.x-dev'],
    'composer uppercase dev suffix' => ['composer', '2.x-DEV'],
    'composer mixed case dev suffix' => ['composer', '1.x-Dev'],
    'composer dev after a prerelease' => ['composer', '^1.0-alpha-dev'],
    'composer dev before build metadata' => ['composer', '1.0-dev+build'],
    'composer dev branch' => ['composer', 'dev-main'],
    'composer dev stability flag' => ['composer', '^13.0@dev'],
    'composer trailing alternative' => ['composer', '^1.2 ||'],
    'composer leading alternative' => ['composer', '|| ^1.2'],
    'composer empty alternative' => ['composer', '^1 || || ^2'],
    'composer trailing comma' => ['composer', '^1.0,'],
    'composer lone hyphen' => ['composer', '-'],
    'composer open hyphen range' => ['composer', '1.0 -'],
    'composer chained hyphen range' => ['composer', '1.0 - 2.0 - 3.0'],
    'composer latest' => ['composer', 'latest'],
    'composer star' => ['composer', '*'],
    'composer empty' => ['composer', ''],
    'npm latest' => ['npm', 'latest'],
    'npm next' => ['npm', 'next'],
    'npm star' => ['npm', '*'],
    'npm bare x' => ['npm', 'x'],
    'npm empty' => ['npm', ''],
    'npm alias' => ['npm', 'npm:preact@10'],
    'npm github shorthand' => ['npm', 'github:a/b'],
    'npm owner slash repo' => ['npm', 'a/b'],
    'npm git url' => ['npm', 'git+https://x'],
    'npm tarball url' => ['npm', 'https://x/y.tgz'],
    'npm file path' => ['npm', 'file:../x'],
    'npm link path' => ['npm', 'link:../x'],
    'npm workspace' => ['npm', 'workspace:*'],
    'npm relative path' => ['npm', './x'],
    'npm four parts' => ['npm', '1.2.3.4'],
    'npm sixteen-digit major' => ['npm', '9007199254740992.0.0'],
    'npm prerelease on one part' => ['npm', '1-beta'],
    'npm prerelease on two parts' => ['npm', '1.2-beta'],
    'npm dev on a wildcard' => ['npm', '1.x-dev'],
    'npm prerelease on an uppercase wildcard' => ['npm', '1.X-rc1'],
    'npm tilde prerelease on two parts' => ['npm', '~1.2-beta'],
    'npm v prefix prerelease on one part' => ['npm', 'v1-rc1'],
    'npm dev on one part' => ['npm', '1-dev'],
    'npm empty prerelease identifiers' => ['npm', '1.2.3-..'],
    'npm single pipe' => ['npm', '^1 | ^2'],
    'npm trailing alternative' => ['npm', '^1.2 ||'],
    'npm leading alternative' => ['npm', '|| ^1.2'],
    'npm empty alternative' => ['npm', '^1 || || ^2'],
    'npm lone hyphen' => ['npm', '-'],
    'npm open hyphen range' => ['npm', '1.2.3 -'],
]);

test('every npm spec the gate accepts is a version or range to npm, never a dist-tag', function () use ($runCheckDepsOn) {
    $node = (new ExecutableFinder)->find('node');
    $npm = (new ExecutableFinder)->find('npm');

    if ($node === null || $npm === null) {
        $this->markTestSkipped('node and npm must be installed to compare the gate with npm-package-arg.');
    }

    $corpus = [];

    foreach (['', '^', '~', '>=', 'v'] as $prefix) {
        foreach (['1', '1.2', '1.2.3', '1.x', '1.2.x', '1.2.3.4', '999999999999999.0.0', '9007199254740992.0.0'] as $version) {
            foreach (['', '-beta', '-beta.1', '-dev', '+build', '-..'] as $suffix) {
                $corpus[] = $prefix.$version.$suffix;
            }
        }
    }

    $dependencies = [];

    foreach ($corpus as $index => $spec) {
        $dependencies["pkg{$index}"] = $spec;
    }

    ['stderr' => $stderr] = $runCheckDepsOn([], ['dependencies' => $dependencies], ['npm' => array_fill_keys(array_keys($dependencies), 'Reason.')]);

    preg_match_all('/^  npm: pkg(\d+) in dependencies uses /m', $stderr, $rejected);
    $accepted = array_values(array_diff_key($corpus, array_flip(array_map('intval', $rejected[1]))));

    expect($accepted)->toContain('1.2.3', '^1.2.3-beta.1');

    $script = <<<'JS'
        const npaPath = (() => {
            for (const dir of JSON.parse(process.argv[1])) {
                try { return require.resolve('npm-package-arg', { paths: [dir] }); } catch {}
            }
            return null;
        })();
        if (npaPath === null) {
            process.exit(3);
        }
        const npa = require(npaPath);
        const offenders = [];
        for (const spec of JSON.parse(process.argv[2])) {
            let type;
            try { type = npa.resolve('pkg', spec).type; } catch (error) { type = `invalid (${error.message})`; }
            if (type !== 'version' && type !== 'range') offenders.push(`${spec} is ${type}`);
        }
        process.stdout.write(JSON.stringify(offenders));
        JS;

    // npm ships npm-package-arg inside its own install directory, two levels above the npm-cli.js that the npm executable links to.
    $searchDirectories = [dirname(__DIR__, 2), dirname(realpath($npm) ?: $npm, 2)];
    $process = new Process([$node, '-e', $script, json_encode($searchDirectories, JSON_THROW_ON_ERROR), json_encode($accepted, JSON_THROW_ON_ERROR)]);
    $process->run();

    if ($process->getExitCode() === 3) {
        $this->markTestSkipped('npm-package-arg was not found in node_modules or next to npm, so the gate was not compared with npm.');
    }

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput())
        ->and(json_decode($process->getOutput(), true))->toBe([]);
});

test('rejects a version spec that is not a string', function () use ($runCheckDepsWithSpec) {
    ['exitCode' => $exitCode, 'stderr' => $stderr] = $runCheckDepsWithSpec('npm', ['version' => '1.0.0']);

    expect($exitCode)->toBe(1)
        ->and($stderr)->toContain('npm: pkg in dependencies uses {"version":"1.0.0"}, which is not a plain version constraint.');
});

test('fails on a package that is missing from the allowlist, in every section', function (string $ecosystem, string $section, string $package) use ($runCheckDepsOn, $stopAndAsk) {
    $manifest = [$section => [$package => '^1.0']];

    ['exitCode' => $exitCode, 'stderr' => $stderr] = $ecosystem === 'composer'
        ? $runCheckDepsOn($manifest, [], [])
        : $runCheckDepsOn([], $manifest, []);

    expect($exitCode)->toBe(1)
        ->and($stderr)->toContain("{$ecosystem}: {$package} is not in dependencies.allow.json.")
        ->and($stderr)->toContain($stopAndAsk);
})->with([
    'composer require' => ['composer', 'require', 'twilio/sdk'],
    'composer require-dev' => ['composer', 'require-dev', 'laravel/telescope'],
    'npm dependencies' => ['npm', 'dependencies', 'nodemailer'],
    'npm devDependencies' => ['npm', 'devDependencies', 'vitest'],
    'npm optionalDependencies' => ['npm', 'optionalDependencies', 'pusher-js'],
    'npm peerDependencies' => ['npm', 'peerDependencies', 'left-pad'],
]);

test('fails on a manifest key that redirects packages', function (string $ecosystem, string $key, mixed $value) use ($runCheckDepsOn) {
    $manifest = [$key => $value];

    ['exitCode' => $exitCode, 'stderr' => $stderr] = $ecosystem === 'composer'
        ? $runCheckDepsOn($manifest, [], [])
        : $runCheckDepsOn([], $manifest, []);

    $file = $ecosystem === 'composer' ? 'composer.json' : 'package.json';

    expect($exitCode)->toBe(1)
        ->and($stderr)->toContain("{$ecosystem}: \"{$key}\" in {$file} must be absent or empty.");
})->with([
    'npm overrides' => ['npm', 'overrides', ['react' => 'npm:preact@^10.0.0']],
    'npm resolutions' => ['npm', 'resolutions', ['react' => '18.0.0']],
    'npm workspaces' => ['npm', 'workspaces', ['packages/*']],
    'composer repositories' => ['composer', 'repositories', [['type' => 'vcs', 'url' => 'https://github.com/acme/pkg']]],
]);

test('fails on an allowlist reason that is not one non-empty line', function (mixed $reason) use ($runCheckDepsOn) {
    ['exitCode' => $exitCode, 'stderr' => $stderr] = $runCheckDepsOn([], ['dependencies' => ['pkg' => '^1.0']], ['npm' => ['pkg' => $reason]]);

    expect($exitCode)->toBe(1)
        ->and($stderr)->toContain('npm: the reason for pkg in dependencies.allow.json is not a non-empty single-line string.');
})->with([
    'empty string' => [''],
    'whitespace' => ['   '],
    'boolean' => [true],
    'object' => [new stdClass],
    'two lines' => ["Needed for mail.\nAlso for SMS."],
]);

test('warns about an allowlisted package that is no longer installed without failing', function () use ($runCheckDepsOn) {
    ['exitCode' => $exitCode, 'stdout' => $stdout, 'stderr' => $stderr] = $runCheckDepsOn(
        ['require' => ['acme/pkg' => '^1.0']],
        [],
        ['composer' => ['acme/pkg' => 'Reason.', 'laravel/sail' => 'Reason.']],
    );

    expect($exitCode)->toBe(0)
        ->and($stderr)->toContain('Warning')
        ->and($stderr)->toContain('composer: laravel/sail')
        ->and($stdout)->toBe("1 direct dependency is in dependencies.allow.json.\n");
});

test('ignores platform requirements such as php and extensions', function () use ($runCheckDepsOn) {
    ['exitCode' => $exitCode, 'stdout' => $stdout] = $runCheckDepsOn(
        ['require' => ['php' => '^8.3', 'ext-intl' => '*', 'ext-pdo' => '*', 'acme/pkg' => '^1.0', 'acme/other' => '^2.0']],
        [],
        ['composer' => ['acme/pkg' => 'Reason.', 'acme/other' => 'Reason.']],
    );

    expect($exitCode)->toBe(0)
        ->and($stdout)->toBe("2 direct dependencies are in dependencies.allow.json.\n");
});

test('reads the allowlist from --allowlist instead of the root', function () use ($runCheckDeps) {
    $root = sys_get_temp_dir().'/check-deps-'.bin2hex(random_bytes(8));
    mkdir($root);
    file_put_contents("{$root}/composer.json", json_encode(['require' => ['acme/pkg' => '^1.0']], JSON_THROW_ON_ERROR));
    file_put_contents("{$root}/package.json", '{}');
    file_put_contents("{$root}/dependencies.allow.json", json_encode(['composer' => ['acme/pkg' => 'Reason.']], JSON_THROW_ON_ERROR));
    file_put_contents("{$root}/base.allow.json", '{}');

    try {
        ['exitCode' => $exitCode, 'stderr' => $stderr] = $runCheckDeps("--root={$root}", "--allowlist={$root}/base.allow.json");
    } finally {
        array_map('unlink', glob("{$root}/*") ?: []);
        rmdir($root);
    }

    expect($exitCode)->toBe(1)
        ->and($stderr)->toContain('composer: acme/pkg is not in dependencies.allow.json.');
});

test('exits 2 when it cannot read its input', function (string $argument, string $message) use ($runCheckDeps) {
    ['exitCode' => $exitCode, 'stderr' => $stderr] = $runCheckDeps($argument);

    expect($exitCode)->toBe(2)
        ->and($stderr)->toContain($message);
})->with([
    'missing file' => [$fixtureRoot('missing-file'), 'Cannot read'],
    'invalid JSON' => [$fixtureRoot('invalid-json'), 'composer.json is not a JSON object.'],
    'unknown argument' => ['--strict', 'Unknown argument --strict.'],
]);
