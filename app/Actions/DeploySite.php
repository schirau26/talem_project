<?php

namespace App\Actions;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Throwable;

class DeploySite
{
    public function __construct(
        public string $repoPath,
        public string $livePath,
    ) {}

    /**
     * Read one key from the repository .env file without booting Laravel.
     */
    public function readEnvValue(string $key): ?string
    {
        $envPath = $this->repoPath.'/.env';

        if (! is_file($envPath) || ! is_readable($envPath)) {
            return null;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            return null;
        }

        foreach ($lines as $line) {
            $trimmedLine = trim($line);

            if ($trimmedLine === '' || str_starts_with($trimmedLine, '#')) {
                continue;
            }

            if (! str_contains($trimmedLine, '=')) {
                continue;
            }

            [$envKey, $envValue] = explode('=', $trimmedLine, 2);

            if (trim($envKey) !== $key) {
                continue;
            }

            return $this->normalizeEnvValue($envValue);
        }

        return null;
    }

    public function deployPassword(): ?string
    {
        $password = $this->readEnvValue('DEPLOY_PASSWORD');

        if ($password === null || $password === '') {
            return null;
        }

        return $password;
    }

    public function passwordMatches(string $submittedPassword): bool
    {
        $configuredPassword = $this->deployPassword();

        if ($configuredPassword === null) {
            return false;
        }

        return hash_equals($configuredPassword, $submittedPassword);
    }

    /**
     * @return list<string>
     */
    public function missingRequirements(): array
    {
        $requiredPaths = [
            'vendor/autoload.php' => 'Composer packages are missing. Upload or restore the vendor folder in the Git repository.',
            '.env' => 'The repository .env file is missing.',
            'bootstrap/app.php' => 'Laravel bootstrap files are missing from the Git repository.',
            'public' => 'The repository public folder is missing.',
            'deploy/index.php' => 'The live index.php template is missing from deploy/index.php.',
        ];

        $missing = [];

        foreach ($requiredPaths as $relativePath => $message) {
            $absolutePath = $this->repoPath.'/'.$relativePath;
            $exists = $relativePath === 'public' ? is_dir($absolutePath) : is_file($absolutePath);

            if (! $exists) {
                $missing[] = $message;
            }
        }

        if ($this->deployPassword() === null) {
            $missing[] = 'DEPLOY_PASSWORD is not set in the repository .env file.';
        }

        return $missing;
    }

    /**
     * Copy website files from the repository public folder into the live folder.
     *
     * The repository public/index.php is skipped because the live site must boot
     * Laravel from the private Git folder, not from a sibling vendor directory.
     */
    public function copyPublicFiles(): void
    {
        $publicPath = $this->repoPath.'/public';

        if (! is_dir($publicPath)) {
            throw new RuntimeException('The repository public folder is missing.');
        }

        if (! is_dir($this->livePath) && ! mkdir($this->livePath, 0755, true) && ! is_dir($this->livePath)) {
            throw new RuntimeException('The live folder could not be created.');
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($publicPath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        /** @var SplFileInfo $item */
        foreach ($iterator as $item) {
            $relativePath = substr($item->getPathname(), strlen($publicPath) + 1);

            if ($relativePath === 'index.php') {
                continue;
            }

            $destination = $this->livePath.'/'.$relativePath;

            if ($item->isDir()) {
                if (! is_dir($destination) && ! mkdir($destination, 0755, true) && ! is_dir($destination)) {
                    throw new RuntimeException('A live folder could not be created.');
                }

                continue;
            }

            $destinationDirectory = dirname($destination);

            if (! is_dir($destinationDirectory) && ! mkdir($destinationDirectory, 0755, true) && ! is_dir($destinationDirectory)) {
                throw new RuntimeException('A live folder could not be created.');
            }

            if (! copy($item->getPathname(), $destination)) {
                throw new RuntimeException('A website file could not be copied to the live folder.');
            }
        }
    }

    public function installLiveIndex(): void
    {
        $source = $this->repoPath.'/deploy/index.php';
        $destination = $this->livePath.'/index.php';

        if (! is_file($source)) {
            throw new RuntimeException('The live index.php template is missing.');
        }

        if (! is_dir($this->livePath) && ! mkdir($this->livePath, 0755, true) && ! is_dir($this->livePath)) {
            throw new RuntimeException('The live folder could not be created.');
        }

        if (! copy($source, $destination)) {
            throw new RuntimeException('The live index.php file could not be installed.');
        }
    }

    /**
     * Run the same Artisan jobs that .cpanel.yml was meant to run.
     *
     * @return list<array{step: string, ok: bool, message: string}>
     */
    public function runArtisanCommands(): array
    {
        $results = [];

        try {
            $kernel = $this->bootArtisan();
        } catch (Throwable) {
            return [[
                'step' => 'Start Laravel',
                'ok' => false,
                'message' => 'Laravel could not start from the Git repository.',
            ]];
        }

        $results[] = $this->runArtisanCommand($kernel, 'migrate', ['--force' => true], 'Run migrations');
        $results[] = $this->runArtisanCommand($kernel, 'optimize:clear', [], 'Clear caches');

        return $results;
    }

    /**
     * Copy files, install the live index, then migrate and clear caches.
     *
     * @return list<array{step: string, ok: bool, message: string}>
     */
    public function deploy(): array
    {
        $missing = $this->missingRequirements();

        if ($missing !== []) {
            return array_map(
                fn (string $message): array => [
                    'step' => 'Safety check',
                    'ok' => false,
                    'message' => $message,
                ],
                $missing,
            );
        }

        $results = [];

        try {
            $this->copyPublicFiles();
            $results[] = [
                'step' => 'Copy website files',
                'ok' => true,
                'message' => 'Public files were copied to the live folder.',
            ];
        } catch (Throwable) {
            $results[] = [
                'step' => 'Copy website files',
                'ok' => false,
                'message' => 'Public files could not be copied to the live folder.',
            ];

            return $results;
        }

        try {
            $this->installLiveIndex();
            $results[] = [
                'step' => 'Install live index.php',
                'ok' => true,
                'message' => 'The live site now boots Laravel from the Git repository.',
            ];
        } catch (Throwable) {
            $results[] = [
                'step' => 'Install live index.php',
                'ok' => false,
                'message' => 'The live index.php file could not be installed.',
            ];

            return $results;
        }

        return array_merge($results, $this->runArtisanCommands());
    }

    protected function bootArtisan(): Kernel
    {
        require_once $this->repoPath.'/vendor/autoload.php';

        /** @var Application $app */
        $app = require $this->repoPath.'/bootstrap/app.php';

        $kernel = $app->make(Kernel::class);
        $kernel->bootstrap();

        return $kernel;
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array{step: string, ok: bool, message: string}
     */
    protected function runArtisanCommand(Kernel $kernel, string $command, array $parameters, string $step): array
    {
        try {
            $exitCode = $kernel->call($command, $parameters);
        } catch (Throwable) {
            return [
                'step' => $step,
                'ok' => false,
                'message' => $step.' failed.',
            ];
        }

        if ($exitCode !== 0) {
            return [
                'step' => $step,
                'ok' => false,
                'message' => $step.' failed.',
            ];
        }

        return [
            'step' => $step,
            'ok' => true,
            'message' => $step.' finished.',
        ];
    }

    protected function normalizeEnvValue(string $value): string
    {
        $normalized = trim($value);

        if (
            (str_starts_with($normalized, '"') && str_ends_with($normalized, '"'))
            || (str_starts_with($normalized, "'") && str_ends_with($normalized, "'"))
        ) {
            return substr($normalized, 1, -1);
        }

        return $normalized;
    }
}
