<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected string $guard_name = 'web';

    protected $fillable = [
        'name',
        'email',
        'password',
        'branch_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function loanPayments(): HasMany
    {
        return $this->hasMany(LoanPayment::class);
    }

    public function permissionMatrixSelection(): array
    {
        return $this->getPermissionNames()->toArray();
    }

    public function hasCustomPermissions(): bool
    {
        return $this->getDirectPermissions()->isNotEmpty();
    }

    public function preferredLandingPath(): string
    {
        $candidates = [
            'dashboard.view' => '/dashboard',
            'members.view' => '/members',
            'loans.view' => '/loans',
            'collections.view' => '/collections',
            'loan-payments.view' => '/loan-payments',
            'reports.view' => '/reports',
            'loan-types.view' => '/loan-types',
            'branches.view' => '/branches',
            'users.view' => '/users',
            'settings.view' => '/settings',
        ];

        foreach ($candidates as $permission => $path) {
            if ($this->can($permission)) {
                return $path;
            }
        }

        return '/dashboard';
    }
}
