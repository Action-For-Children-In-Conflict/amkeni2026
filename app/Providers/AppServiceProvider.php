<?php

namespace App\Providers;

use App\Models\Partner;
use App\Models\Program;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();

        Gate::define('manage-content', fn (User $user): bool => $user->role?->canManageContent() ?? false);
        Gate::define('delete-content', fn (User $user): bool => $user->role?->canDeleteContent() ?? false);
        Gate::define('manage-users', fn (User $user): bool => $user->role?->canManageUsers() ?? false);

        // Share all programs with the frontend layout (used by the navbar dropdown)
        View::composer('frontend.layouts.base', function ($view): void {
            $view->with('navPrograms', Cache::remember('frontend.nav-programs.v2', now()->addMinutes(30), fn (): array => Program::query()
                ->select('title', 'slug')
                ->latest()
                ->get()
                ->map(fn (Program $program): array => [
                    'title' => $program->title,
                    'slug' => $program->slug,
                ])
                ->all()));
        });

        // Share the partner directory with the detail-page partner card
        View::composer('frontend.inc.partnersCard', function ($view): void {
            $view->with('partners', Cache::remember('frontend.partner-directory.v2', now()->addMinutes(30), fn (): array => Partner::query()
                ->select('name', 'website_url')
                ->latest()
                ->get()
                ->map(fn (Partner $partner): array => [
                    'name' => $partner->name,
                    'website_url' => $partner->website_url,
                ])
                ->all()));
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
