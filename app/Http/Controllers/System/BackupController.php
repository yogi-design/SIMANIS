<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    private function backupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * Halaman Manajemen Backup Database.
     */
    public function index(): View
    {
        $dir = $this->backupDirectory();
        $files = collect(File::files($dir))
            ->filter(fn ($f) => strtolower($f->getExtension()) === 'sql')
            ->map(fn ($f) => (object) [
                'name' => $f->getFilename(),
                'size_kb' => round($f->getSize() / 1024, 2),
                'modified_at' => date('d/m/Y H:i:s', $f->getMTime()),
                'timestamp' => $f->getMTime(),
            ])
            ->sortByDesc('timestamp')
            ->values();

        $dbName = config('database.connections.' . config('database.default') . '.database');

        return view('system.backup.index', compact('files', 'dbName'));
    }

    /**
     * Buat file backup SQL baru dari database aktif.
     */
    public function create(): RedirectResponse
    {
        $dir = $this->backupDirectory();
        $filename = 'simanis_backup_' . date('Ymd_His') . '.sql';
        $fullPath = $dir . DIRECTORY_SEPARATOR . $filename;

        try {
            $pdo = DB::connection()->getPdo();
            $dbName = DB::connection()->getDatabaseName();

            $sql = "-- SIMANIS Database Backup\n";
            $sql .= "-- Database: {$dbName}\n";
            $sql .= '-- Generated at: ' . now()->toDateTimeString() . "\n\n";
            $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            $tables = DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
            foreach ($tables as $tableRow) {
                $tableArray = (array) $tableRow;
                $tableName = reset($tableArray);

                $createStmt = DB::select("SHOW CREATE TABLE `{$tableName}`");
                $createArray = (array) $createStmt[0];
                $createSql = $createArray['Create Table'] ?? '';

                $sql .= "DROP TABLE IF EXISTS `{$tableName}`;\n";
                $sql .= $createSql . ";\n\n";

                $rows = DB::table($tableName)->get();
                if ($rows->isNotEmpty()) {
                    foreach ($rows as $row) {
                        $rowArray = (array) $row;
                        $columns = array_map(fn ($col) => "`{$col}`", array_keys($rowArray));
                        $values = array_map(function ($val) use ($pdo) {
                            if (is_null($val)) {
                                return 'NULL';
                            }
                            return $pdo->quote((string) $val);
                        }, array_values($rowArray));

                        $sql .= "INSERT INTO `{$tableName}` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");\n";
                    }
                    $sql .= "\n";
                }
            }

            $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

            File::put($fullPath, $sql);

            AuditLog::record(
                action: AuditLog::ACTION_CREATE,
                tableName: 'system_backups',
                recordId: 0,
                oldValues: null,
                newValues: ['filename' => $filename, 'size_bytes' => strlen($sql)],
                reason: "Pembuatan backup database {$filename}"
            );

            return back()->with('success', "Backup database {$filename} berhasil dibuat.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat backup database: ' . $e->getMessage());
        }
    }

    /**
     * Unduh file backup SQL.
     */
    public function download(string $filename): BinaryFileResponse|RedirectResponse
    {
        $safeName = basename($filename);
        $fullPath = $this->backupDirectory() . DIRECTORY_SEPARATOR . $safeName;

        if (! File::exists($fullPath)) {
            return back()->with('error', 'File backup tidak ditemukan.');
        }

        return response()->download($fullPath);
    }

    /**
     * Hapus file backup SQL.
     */
    public function destroy(string $filename): RedirectResponse
    {
        $safeName = basename($filename);
        $fullPath = $this->backupDirectory() . DIRECTORY_SEPARATOR . $safeName;

        if (! File::exists($fullPath)) {
            return back()->with('error', 'File backup tidak ditemukan.');
        }

        File::delete($fullPath);

        AuditLog::record(
            action: AuditLog::ACTION_DELETE,
            tableName: 'system_backups',
            recordId: 0,
            oldValues: ['filename' => $safeName],
            newValues: null,
            reason: "Penghapusan file backup {$safeName}"
        );

        return back()->with('success', "File backup {$safeName} berhasil dihapus.");
    }
}
