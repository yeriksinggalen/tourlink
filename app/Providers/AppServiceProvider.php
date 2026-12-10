<?php

namespace App\Providers;

use App\Models\Assessment;
use App\Models\Decision;
use App\Models\Partnership;
use App\Models\Policy as GovernancePolicy;
use App\Models\Program;
use App\Models\Risk;
use App\Models\Role;
use App\Models\Stakeholder;
use App\Models\User;
use App\Policies\AssessmentPolicy;
use App\Policies\DecisionPolicy;
use App\Policies\PartnershipPolicy;
use App\Policies\PolicyGovernancePolicy;
use App\Policies\ProgramPolicy;
use App\Policies\RiskPolicy;
use App\Policies\StakeholderPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(Stakeholder::class, StakeholderPolicy::class);
        Gate::policy(Partnership::class, PartnershipPolicy::class);
        Gate::policy(Program::class, ProgramPolicy::class);
        Gate::policy(GovernancePolicy::class, PolicyGovernancePolicy::class);
        Gate::policy(Assessment::class, AssessmentPolicy::class);
        Gate::policy(Decision::class, DecisionPolicy::class);
        Gate::policy(Risk::class, RiskPolicy::class);

        Gate::define('manage-admin', fn (User $user) => $user->isAdmin());
        Gate::define('manage-policies', fn (User $user) => $user->hasRole([Role::ADMIN, Role::PEMDA]));
        Gate::define('coordinate-network', fn (User $user) => $user->hasRole([Role::ADMIN, Role::DMO]));
        Gate::define('make-decisions', fn (User $user) => $user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA]));
    }
}
