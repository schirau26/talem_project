<?php

/**
 * Browser deploy helper for hosts that can run PHP but cannot run .cpanel.yml.
 *
 * After cPanel Git updates the repository, open this page, enter DEPLOY_PASSWORD,
 * and the script copies public files to the live folder, then migrates and clears caches.
 */

declare(strict_types=1);
use App\Actions\DeploySite;

set_time_limit(180);

$repoPath = getenv('TALEM_DEPLOY_REPO') ?: '/home/talemorg/repositories/talem_project';
$livePath = getenv('TALEM_DEPLOY_LIVE') ?: '/home/talemorg/systems.talemorg.co.za';

$autoloadPath = $repoPath.'/vendor/autoload.php';
$deployClassPath = $repoPath.'/app/Actions/DeploySite.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

/**
 * @param  list<array{step: string, ok: bool, message: string}>  $results
 */
function renderDeployPage(string $title, string $body, array $results = []): void
{
    $escapedTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="robots" content="noindex,nofollow">';
    echo '<title>'.$escapedTitle.'</title>';
    echo '<style>
        body { font-family: sans-serif; max-width: 40rem; margin: 2rem auto; padding: 0 1rem; color: #1f2933; }
        label, input, button { display: block; width: 100%; }
        input, button { margin-top: 0.5rem; padding: 0.6rem; font-size: 1rem; }
        button { cursor: pointer; }
        .ok { color: #0f7b3a; }
        .fail { color: #b42318; }
        li { margin: 0.4rem 0; }
    </style></head><body>';
    echo '<h1>'.$escapedTitle.'</h1>';
    echo $body;

    if ($results !== []) {
        echo '<ol>';

        foreach ($results as $result) {
            $class = $result['ok'] ? 'ok' : 'fail';
            $status = $result['ok'] ? 'Done' : 'Failed';
            echo '<li class="'.$class.'"><strong>'.htmlspecialchars($result['step'], ENT_QUOTES, 'UTF-8').':</strong> ';
            echo htmlspecialchars($status.' — '.$result['message'], ENT_QUOTES, 'UTF-8').'</li>';
        }

        echo '</ol>';
    }

    echo '</body></html>';
}

function renderPasswordForm(?string $error = null): void
{
    $errorHtml = '';

    if ($error !== null) {
        $errorHtml = '<p class="fail">'.htmlspecialchars($error, ENT_QUOTES, 'UTF-8').'</p>';
    }

    $form = $errorHtml;
    $form .= '<p>Enter the deploy password to copy the latest Git files onto the live site.</p>';
    $form .= '<form method="post" action="">';
    $form .= '<label for="password">Deploy password</label>';
    $form .= '<input id="password" type="password" name="password" required autocomplete="current-password">';
    $form .= '<button type="submit">Deploy now</button>';
    $form .= '</form>';

    renderDeployPage('Deploy Talem', $form);
}

if (! is_file($autoloadPath) || ! is_file($deployClassPath)) {
    http_response_code(500);
    renderDeployPage('Deploy unavailable', '<p class="fail">The Git repository is missing the files needed to deploy.</p>');
    exit;
}

require $autoloadPath;
require_once $deployClassPath;

$deploySite = new DeploySite($repoPath, $livePath);

if ($deploySite->deployPassword() === null) {
    http_response_code(503);
    renderDeployPage('Deploy unavailable', '<p class="fail">Deploy is locked until DEPLOY_PASSWORD is set in the repository .env file.</p>');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    renderPasswordForm();
    exit;
}

$submittedPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

if (! $deploySite->passwordMatches($submittedPassword)) {
    http_response_code(403);
    renderPasswordForm('The deploy password is incorrect.');
    exit;
}

$results = $deploySite->deploy();
$succeeded = $results !== [];

foreach ($results as $result) {
    if (! $result['ok']) {
        $succeeded = false;
        break;
    }
}

if (! $succeeded) {
    http_response_code(500);
}

renderDeployPage(
    $succeeded ? 'Deploy finished' : 'Deploy failed',
    $succeeded
        ? '<p class="ok">The live site was updated. Check the homepage and /up next.</p>'
        : '<p class="fail">The deploy did not finish. Read the steps below, then try again.</p>',
    $results,
);
