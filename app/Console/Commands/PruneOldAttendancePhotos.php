<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneOldAttendancePhotos extends Command
{
    protected $signature = 'attendance:prune-photos
                            {--days=365 : Hapus file foto absensi yang lebih lama dari jumlah hari ini}
                            {--dry-run : Simulasi tanpa benar-benar menghapus file}';

    protected $description = 'Menghapus file foto absensi yang berusia lebih dari 1 tahun tanpa menghapus data rekap absensi';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($days);
        $cutoffDate = $cutoff->toDateString();

        $disk = Storage::disk('public');
        $deletedFiles = 0;
        $updatedRecords = 0;

        Attendance::query()
            ->whereDate('date', '<', $cutoffDate)
            ->where(function ($query) {
                $query->whereNotNull('check_in_photo')
                    ->orWhereNotNull('check_out_photo');
            })
            ->chunkById(200, function ($attendances) use ($disk, $dryRun, &$deletedFiles, &$updatedRecords) {
                foreach ($attendances as $attendance) {
                    $changed = false;

                    foreach (['check_in_photo', 'check_out_photo'] as $column) {
                        $path = $attendance->{$column};
                        if (! $path) {
                            continue;
                        }

                        if ($disk->exists($path)) {
                            if (! $dryRun) {
                                $disk->delete($path);
                            }
                            $deletedFiles++;
                        }

                        if (! $dryRun) {
                            $attendance->{$column} = null;
                        }
                        $changed = true;
                    }

                    if ($changed) {
                        if (! $dryRun) {
                            $attendance->save();
                        }
                        $updatedRecords++;
                    }
                }
            });

        $cutoffTimestamp = $cutoff->getTimestamp();
        if ($disk->exists('attendance-photos')) {
            foreach ($disk->files('attendance-photos') as $filePath) {
                if ($disk->lastModified($filePath) < $cutoffTimestamp) {
                    if (! $dryRun) {
                        $disk->delete($filePath);
                    }
                    $deletedFiles++;
                }
            }
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$prefix}Berhasil memproses {$deletedFiles} file foto dari {$updatedRecords} data absensi sebelum {$cutoffDate}.");

        return self::SUCCESS;
    }
}
