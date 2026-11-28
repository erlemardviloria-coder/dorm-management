<?php
namespace App\Providers;
use App\Models\{Invoice, User};
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('staff', fn (User $user) => $user->isStaff());
        Gate::policy(Invoice::class, \App\Policies\InvoicePolicy::class);
    }
}
