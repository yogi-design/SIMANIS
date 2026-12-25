<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set lokalisasi bahasa Indonesia untuk Carbon & sistem
        Carbon::setLocale('id');
        setlocale(LC_TIME, 'id_ID.utf8', 'id_ID', 'ind', 'id');

        // Macro Carbon untuk kemudahan pemanggilan format Indonesia di mana saja
        Carbon::macro('formatIdDate', function () {
            /** @var Carbon $this */
            return $this->format('d/m/Y');
        });

        Carbon::macro('formatIdLong', function () {
            /** @var Carbon $this */
            return $this->translatedFormat('d F Y');
        });

        Carbon::macro('formatIdDateTime', function () {
            /** @var Carbon $this */
            return $this->format('d/m/Y H:i');
        });

        // 1. Blade Directive: Format Tanggal Ringkas Indonesia dd/mm/yyyy (contoh: 07/10/2026)
        Blade::directive('tgl', function ($expression) {
            return "<?php echo !empty($expression) ? (\Illuminate\Support\Carbon::parse($expression)->format('d/m/Y')) : '-'; ?>";
        });

        // 2. Blade Directive: Format Tanggal Panjang Bahasa Indonesia (contoh: 07 Oktober 2026)
        Blade::directive('tgl_lengkap', function ($expression) {
            return "<?php echo !empty($expression) ? (\Illuminate\Support\Carbon::parse($expression)->translatedFormat('d F Y')) : '-'; ?>";
        });

        // 3. Blade Directive: Format Tanggal & Waktu dd/mm/yyyy HH:ii (contoh: 07/10/2026 14:30)
        Blade::directive('tgl_waktu', function ($expression) {
            return "<?php echo !empty($expression) ? (\Illuminate\Support\Carbon::parse($expression)->format('d/m/Y H:i')) : '-'; ?>";
        });

        // 4. Blade Directive: Format Rupiah Standar Indonesia (contoh: Rp 1.500.000)
        Blade::directive('rupiah', function ($expression) {
            return "<?php echo 'Rp ' . number_format((float)($expression ?? 0), 0, ',', '.'); ?>";
        });

        // View Composer: Notifikasi Produksi Dinamis di Topbar
        View::composer('layouts.partials.topbar', function ($view) {
            $alerts = [];
            try {
                if (Auth::check() && ! Auth::user()->isOperator() && Schema::hasTable('machines')) {
                    $downMachines = DB::table('machines')->where('status', 'DOWN')->count();
                    if ($downMachines > 0) {
                        $alerts[] = [
                            'type' => 'danger',
                            'title' => "{$downMachines} Mesin Berstatus DOWN",
                            'desc' => 'Segera cek penanganan downtime mesin.',
                            'url' => route('maintenance.index'),
                        ];
                    }

                    $openDowntimes = DB::table('machine_downtime')->where('status', 'OPEN')->count();
                    if ($openDowntimes > 0) {
                        $alerts[] = [
                            'type' => 'warning',
                            'title' => "{$openDowntimes} Downtime Belum Selesai",
                            'desc' => 'Ada kejadian downtime yang masih terbuka.',
                            'url' => route('maintenance.index'),
                        ];
                    }

                    $pendingQc = DB::table('production_rolls')
                        ->whereNotIn('status', ['CANCELLED'])
                        ->whereNotIn('id', function ($q) {
                            $q->select('roll_id')->from('quality_controls');
                        })
                        ->count();
                    if ($pendingQc > 0) {
                        $alerts[] = [
                            'type' => 'info',
                            'title' => "{$pendingQc} Roll Menunggu QC",
                            'desc' => 'Perlu inspeksi mutu sebelum pengiriman.',
                            'url' => route('quality-controls.index'),
                        ];
                    }
                }
            } catch (\Throwable $e) {
                $alerts = [];
            }

            $view->with('systemAlerts', $alerts);
        });
    }
}
