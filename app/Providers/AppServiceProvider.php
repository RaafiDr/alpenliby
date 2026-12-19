<?php

namespace App\Providers;

use App\Enums\ReturnStatus;
use App\Models\LibraryHour;
use App\Models\LibrarySetting;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\BrandingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;
use Throwable;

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
        Gate::define('access-admin', fn (User $user): bool => $user->is_active && $user->isStaff());
        Gate::define('manage-system', fn (User $user): bool => $user->is_active && $user->isAdmin());

        View::composer('*', function (ViewInstance $view): void {
            if (! $view->offsetExists('branding')) {
                $view->with('branding', app(BrandingService::class)->get());
            }
        });

        View::composer('layouts.admin', function (ViewInstance $view): void {
            if (! $view->offsetExists('adminShellMeta')) {
                $view->with('adminShellMeta', $this->resolveAdminShellMeta());
            }
        });
    }

    /**
     * Resolve lightweight operational metadata for the admin sidebar and topbar.
     *
     * @return array{overdue_count: int, today_hours_label: string, due_date_mode_label: string, max_unpaid_fine: int}
     */
    private function resolveAdminShellMeta(): array
    {
        try {
            $overdueCount = Schema::hasTable('loan_items')
                ? LoanItem::query()
                    ->where('return_status', ReturnStatus::Dipinjam->value)
                    ->whereDate('due_date', '<', today())
                    ->count()
                : 0;

            $todayHours = Schema::hasTable('library_hours')
                ? LibraryHour::query()->find((int) now()->dayOfWeek)
                : null;

            $todayHoursLabel = ($todayHours === null || $todayHours->is_closed)
                ? 'Tutup'
                : substr((string) $todayHours->open_time, 0, 5).' - '.substr((string) $todayHours->close_time, 0, 5);

            $settings = LibrarySetting::allWithDefaults();

            return [
                'overdue_count' => $overdueCount,
                'today_hours_label' => $todayHoursLabel,
                'due_date_mode_label' => ($settings['due_date_mode'] ?? 'geser') === 'hari_kerja' ? 'Mode B (Hari Kerja)' : 'Mode A (Geser)',
                'max_unpaid_fine' => (int) ($settings['max_unpaid_fine'] ?? 10000),
            ];
        } catch (Throwable) {
            return [
                'overdue_count' => 0,
                'today_hours_label' => '-',
                'due_date_mode_label' => 'Mode A (Geser)',
                'max_unpaid_fine' => 10000,
            ];
        }
    }
}
