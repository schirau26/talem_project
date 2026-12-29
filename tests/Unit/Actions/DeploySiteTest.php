<?php

use App\Actions\DeploySite;

function makeDeploySiteFixture(?string $password = 'correct-horse'): array
{
    $root = sys_get_temp_dir().'/talem-deploy-'.bin2hex(random_bytes(8));
    $repoPath = $root.'/repo';
    $livePath = $root.'/live';

    mkdir($repoPath.'/public/images', 0755, true);
    mkdir($repoPath.'/deploy', 0755, true);
    mkdir($repoPath.'/vendor', 0755, true);
    mkdir($repoPath.'/bootstrap', 0755, true);
    mkdir($livePath, 0755, true);

    file_put_contents($repoPath.'/vendor/autoload.php', "<?php\n");
    file_put_contents($repoPath.'/bootstrap/app.php', "<?php\n");
    file_put_contents($repoPath.'/public/index.php', 'repo-public-index');
    file_put_contents($repoPath.'/public/robots.txt', 'User-agent: *');
    file_put_contents($repoPath.'/public/images/logo.png', 'logo');
    file_put_contents($repoPath.'/deploy/index.php', 'live-index-from-deploy');
    file_put_contents($livePath.'/index.php', 'old-live-index');
    file_put_contents($livePath.'/leftover.txt', 'keep-me');

    $env = "APP_NAME=Talem\n";

    if ($password !== null) {
        $env .= 'DEPLOY_PASSWORD='.$password."\n";
    }

    file_put_contents($repoPath.'/.env', $env);

    return [$repoPath, $livePath, $root];
}

function removeDeploySiteFixture(string $root): void
{
    if (! is_dir($root)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($iterator as $item) {
        if ($item->isDir()) {
            rmdir($item->getPathname());

            continue;
        }

        unlink($item->getPathname());
    }

    rmdir($root);
}

it('rejects a deploy when DEPLOY_PASSWORD is missing', function () {
    [$repoPath, $livePath, $root] = makeDeploySiteFixture(null);

    try {
        $deploySite = new DeploySite($repoPath, $livePath);

        expect($deploySite->deployPassword())->toBeNull()
            ->and($deploySite->passwordMatches('anything'))->toBeFalse()
            ->and($deploySite->missingRequirements())->toContain('DEPLOY_PASSWORD is not set in the repository .env file.');
    } finally {
        removeDeploySiteFixture($root);
    }
});

it('rejects an incorrect deploy password', function () {
    [$repoPath, $livePath, $root] = makeDeploySiteFixture('correct-horse');

    try {
        $deploySite = new DeploySite($repoPath, $livePath);

        expect($deploySite->passwordMatches('wrong-password'))->toBeFalse()
            ->and($deploySite->passwordMatches('correct-horse'))->toBeTrue();
    } finally {
        removeDeploySiteFixture($root);
    }
});

it('reads a quoted deploy password from the env file', function () {
    [$repoPath, $livePath, $root] = makeDeploySiteFixture(null);
    file_put_contents($repoPath.'/.env', "DEPLOY_PASSWORD=\"quoted-secret\"\n");

    try {
        $deploySite = new DeploySite($repoPath, $livePath);

        expect($deploySite->passwordMatches('quoted-secret'))->toBeTrue();
    } finally {
        removeDeploySiteFixture($root);
    }
});

it('copies public files except index.php and keeps leftover live files', function () {
    [$repoPath, $livePath, $root] = makeDeploySiteFixture();

    try {
        $deploySite = new DeploySite($repoPath, $livePath);
        $deploySite->copyPublicFiles();

        expect(file_get_contents($livePath.'/robots.txt'))->toBe('User-agent: *')
            ->and(file_get_contents($livePath.'/images/logo.png'))->toBe('logo')
            ->and(file_get_contents($livePath.'/index.php'))->toBe('old-live-index')
            ->and(file_get_contents($livePath.'/leftover.txt'))->toBe('keep-me')
            ->and(file_get_contents($livePath.'/index.php'))->not->toBe('repo-public-index');
    } finally {
        removeDeploySiteFixture($root);
    }
});

it('installs the live index.php from the deploy template', function () {
    [$repoPath, $livePath, $root] = makeDeploySiteFixture();

    try {
        $deploySite = new DeploySite($repoPath, $livePath);
        $deploySite->copyPublicFiles();
        $deploySite->installLiveIndex();

        expect(file_get_contents($livePath.'/index.php'))->toBe('live-index-from-deploy');
    } finally {
        removeDeploySiteFixture($root);
    }
});

it('reports missing repository files before copying', function () {
    [$repoPath, $livePath, $root] = makeDeploySiteFixture();
    unlink($repoPath.'/deploy/index.php');

    try {
        $deploySite = new DeploySite($repoPath, $livePath);
        $results = $deploySite->deploy();

        expect($results)->toHaveCount(1)
            ->and($results[0]['ok'])->toBeFalse()
            ->and($results[0]['message'])->toBe('The live index.php template is missing from deploy/index.php.')
            ->and(file_get_contents($livePath.'/index.php'))->toBe('old-live-index');
    } finally {
        removeDeploySiteFixture($root);
    }
});
