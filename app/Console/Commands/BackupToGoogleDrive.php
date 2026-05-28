<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class BackupToGoogleDrive extends Command
{
    protected $signature   = 'backup:google-drive';
    protected $description = 'Backup database ke Google Drive';

    public function handle(): int
    {
        $this->info('Memulai backup database...');

        try {
            // 1. Dump database ke file SQL
            $backupPath = $this->dumpDatabase();

            if (!$backupPath) {
                $this->error('Gagal dump database.');
                return 1;
            }

            $this->info('Database berhasil di-dump.');

            // 2. Upload ke Google Drive
            $filename = 'backup-' . now()->format('Y-m-d-His') . '.sql.zip';
            $content  = file_get_contents($backupPath);

            Storage::disk('google')->put($filename, $content);

            $this->info("Backup berhasil diupload: {$filename}");
            Log::info("Backup Google Drive berhasil: {$filename}");

            // 3. Hapus file lokal
            unlink($backupPath);
            $this->info('File backup lokal dihapus.');

            // 4. Hapus backup lama (lebih dari 4 minggu)
            $this->cleanOldBackups();

            return 0;

        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            Log::error('Backup error: ' . $e->getMessage());
            return 1;
        }
    }

    private function dumpDatabase(): ?string
    {
        $host     = config('database.connections.mysql.host', '127.0.0.1');
        $port     = config('database.connections.mysql.port', '3306');
        $database = config('database.connections.mysql.database');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');

        $sqlFile = storage_path('app/backup-temp.sql');
        $zipFile = storage_path('app/backup-temp.sql.zip');

        // Dump database
        if ($password) {
            $command = "mysqldump -h{$host} -P{$port} -u{$username} -p{$password} {$database} > \"{$sqlFile}\" 2>&1";
        } else {
            $command = "mysqldump -h{$host} -P{$port} -u{$username} {$database} > \"{$sqlFile}\" 2>&1";
        }

        exec($command, $output, $returnCode);

        if ($returnCode !== 0 || !file_exists($sqlFile) || filesize($sqlFile) === 0) {
            $this->error('mysqldump error: ' . implode("\n", $output));
            return null;
        }

        // Compress ke ZIP
        $zip = new \ZipArchive();
        if ($zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            $zip->addFile($sqlFile, 'database-backup.sql');
            $zip->close();
            unlink($sqlFile);
            return $zipFile;
        }

        return $sqlFile;
    }

    private function cleanOldBackups(): void
    {
        try {
            $files = Storage::disk('google')->files('/');
            $cutoff = now()->subWeeks(4);

            foreach ($files as $file) {
                // Cek nama file format backup-YYYY-MM-DD
                if (!str_starts_with(basename($file), 'backup-')) continue;

                $lastModified = Storage::disk('google')->lastModified($file);
                $fileDate     = \Carbon\Carbon::createFromTimestamp($lastModified);

                if ($fileDate->isBefore($cutoff)) {
                    Storage::disk('google')->delete($file);
                    $this->info("Backup lama dihapus: {$file}");
                }
            }
        } catch (\Exception $e) {
            $this->warn('Gagal hapus backup lama: ' . $e->getMessage());
        }
    }
}