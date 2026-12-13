<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ZipArchive;

/**
 * Local backup (audit C2): one timestamped zip with a consistent
 * database copy plus private documents and public uploads, written
 * to storage/app/backups (never web-accessible), keeping the newest
 * N archives. Scheduled daily; offsite copy is Moin's pending
 * decision (see config/backup.php) — this command never uploads
 * anywhere.
 */
class BackupCommand extends Command
{
    protected $signature = 'alochok:backup
        {--path= : ব্যাকআপ ফোল্ডার (খালি থাকলে config/backup.php-র পথ)}
        {--keep= : কয়টি ব্যাকআপ রাখা হবে (খালি থাকলে config-এর মান)}';

    protected $description = 'ডেটাবেস ও আপলোড করা ফাইলের স্থানীয় ব্যাকআপ তৈরি করে (zip)';

    public function handle(): int
    {
        if (! class_exists(ZipArchive::class)) {
            $this->error('ZipArchive (php-zip) নেই — ব্যাকআপ তৈরি করা যাচ্ছে না।');

            return self::FAILURE;
        }

        $directory = $this->option('path')
            ?: config('backup.path')
            ?: storage_path('app/backups');
        $keep = max(1, (int) ($this->option('keep') ?: config('backup.keep', 14)));

        File::ensureDirectoryExists($directory);

        $stamp = now()->format('Y-m-d-His');
        $archivePath = $directory.DIRECTORY_SEPARATOR."alochok-backup-{$stamp}.zip";
        $suffix = 2;
        while (File::exists($archivePath)) {
            $archivePath = $directory.DIRECTORY_SEPARATOR."alochok-backup-{$stamp}-{$suffix}.zip";
            $suffix++;
        }

        $tempDb = null;
        try {
            $tempDb = $this->dumpDatabase();
            if ($tempDb === null) {
                return self::FAILURE;
            }

            $zip = new ZipArchive;
            if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                $this->error("ব্যাকআপ ফাইল তৈরি করা যায়নি: {$archivePath}");

                return self::FAILURE;
            }

            $zip->addFile($tempDb, 'database/'.basename($tempDb));
            $fileCount = 1;
            $fileCount += $this->addDirectory($zip, config('backup.private_path'), 'private-documents');
            $fileCount += $this->addDirectory($zip, config('backup.public_path'), 'public-uploads');
            $zip->close();
        } finally {
            if ($tempDb && File::exists($tempDb)) {
                File::delete($tempDb);
            }
        }

        $sizeKb = number_format(File::size($archivePath) / 1024, 1);
        $this->info("ব্যাকআপ তৈরি হয়েছে: {$archivePath} ({$fileCount}টি ফাইল, {$sizeKb} KB)");

        $deleted = $this->pruneOldBackups($directory, $keep);
        if ($deleted > 0) {
            $this->info("পুরনো {$deleted}টি ব্যাকআপ মোছা হয়েছে (সর্বশেষ {$keep}টি রাখা হয়েছে)।");
        }

        if (! config('backup.offsite.driver')) {
            $this->warn('সতর্কতা: এটি শুধু স্থানীয় (local) ব্যাকআপ। অফসাইট কপির গন্তব্য এখনো ঠিক হয়নি — সার্ভার হারালে এই ব্যাকআপও হারাবে।');
        }

        return self::SUCCESS;
    }

    /**
     * Consistent database dump to a temp file. SQLite uses
     * VACUUM INTO (safe under WAL, no torn copy); MySQL uses
     * mysqldump with the password passed via MYSQL_PWD so it never
     * appears in the process list.
     */
    private function dumpDatabase(): ?string
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $tempDir = storage_path('app/backups/.tmp');
        File::ensureDirectoryExists($tempDir);

        if ($driver === 'sqlite') {
            $target = $tempDir.DIRECTORY_SEPARATOR.'database.sqlite';
            if (File::exists($target)) {
                File::delete($target);
            }
            try {
                $connection->getPdo()->exec('VACUUM INTO '.$connection->getPdo()->quote($target));
            } catch (\Throwable $e) {
                // e.g. called inside a DB transaction, where VACUUM
                // is not allowed — fail loudly, never write a torn
                // or empty "backup".
                $this->error('ডেটাবেস ব্যাকআপ ব্যর্থ হয়েছে — ব্যাকআপ বন্ধ। '.$e->getMessage());

                return null;
            }

            return $target;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $config = $connection->getConfig();
            $target = $tempDir.DIRECTORY_SEPARATOR.'database.sql';
            $command = sprintf(
                'mysqldump --host=%s --port=%s --user=%s --single-transaction --routines %s > %s',
                escapeshellarg((string) ($config['host'] ?? '127.0.0.1')),
                escapeshellarg((string) ($config['port'] ?? '3306')),
                escapeshellarg((string) ($config['username'] ?? '')),
                escapeshellarg((string) ($config['database'] ?? '')),
                escapeshellarg($target),
            );
            $env = getenv();
            $env['MYSQL_PWD'] = (string) ($config['password'] ?? '');
            $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
            if (! is_resource($process)) {
                $this->error('mysqldump চালানো যায়নি — ব্যাকআপ বন্ধ।');

                return null;
            }
            stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            if (proc_close($process) !== 0 || ! File::exists($target)) {
                $this->error('mysqldump ব্যর্থ হয়েছে — ব্যাকআপ বন্ধ। '.trim((string) $stderr));

                return null;
            }

            return $target;
        }

        $this->error("এই ডেটাবেস ড্রাইভারের ({$driver}) ব্যাকআপ এখনো সমর্থিত নয়।");

        return null;
    }

    /** Add every file under $path to the zip under $prefix. */
    private function addDirectory(ZipArchive $zip, ?string $path, string $prefix): int
    {
        if (! $path || ! File::isDirectory($path)) {
            return 0;
        }

        $count = 0;
        foreach (File::allFiles($path) as $file) {
            // Never include backup archives or temp dumps in a backup.
            if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'backups'.DIRECTORY_SEPARATOR)) {
                continue;
            }
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname());
            $zip->addFile($file->getPathname(), $prefix.'/'.$relative);
            $count++;
        }

        return $count;
    }

    /** Keep the newest $keep archives, delete the rest. */
    private function pruneOldBackups(string $directory, int $keep): int
    {
        $archives = collect(File::files($directory))
            ->filter(fn ($file) => str_starts_with($file->getFilename(), 'alochok-backup-')
                && str_ends_with($file->getFilename(), '.zip'))
            ->sortByDesc(fn ($file) => $file->getFilename())
            ->values();

        $deleted = 0;
        foreach ($archives->slice($keep) as $old) {
            File::delete($old->getPathname());
            $deleted++;
        }

        return $deleted;
    }
}
