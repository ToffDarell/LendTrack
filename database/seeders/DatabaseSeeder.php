<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\LoanType;
use App\Models\Member;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function __construct(
        private LoanService $loanService,
    ) {}

    public function run(): void
    {
        Role::findOrCreate('super_admin', 'web');
        Role::findOrCreate('tenant_admin', 'web');
        Role::findOrCreate('branch_manager', 'web');
        Role::findOrCreate('loan_officer', 'web');
        Role::findOrCreate('cashier', 'web');
        Role::findOrCreate('viewer', 'web');

        $this->createPermissions();
        $this->assignPermissionsToRoles();

        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'superadmin@paymonitor.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
            ],
        );
        $superAdmin->syncRoles(['super_admin']);

        $branch = Branch::query()->create([
            'name' => 'Main Branch - Malaybalay',
            'address' => 'Malaybalay City, Bukidnon',
            'is_active' => true,
        ]);

        $adminUser = User::query()->updateOrCreate(
            ['email' => 'admin@cooperative.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'branch_id' => $branch->id,
            ],
        );
        $adminUser->syncRoles(['tenant_admin']);

        $presets = [
            [
                'name' => 'Money Loan',
                'description' => 'Short-term cash assistance loan.',
                'interest_rate' => 5,
                'interest_type' => 'flat',
                'max_term_months' => 12,
                'min_amount' => 1000,
                'max_amount' => 50000,
                'is_active' => true,
            ],
            [
                'name' => 'Appliance Loan',
                'description' => 'Loan product for appliance purchases.',
                'interest_rate' => 3,
                'interest_type' => 'flat',
                'max_term_months' => 24,
                'min_amount' => 3000,
                'max_amount' => 100000,
                'is_active' => true,
            ],
            [
                'name' => 'Emergency Loan',
                'description' => 'Short-term emergency financial assistance',
                'interest_rate' => 2,
                'interest_type' => 'flat',
                'max_term_months' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Salary Loan',
                'description' => 'Loan based on monthly salary',
                'interest_rate' => 3,
                'interest_type' => 'flat',
                'max_term_months' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Medical Loan',
                'description' => 'For medical and hospitalization expenses',
                'interest_rate' => 2,
                'interest_type' => 'flat',
                'max_term_months' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Educational Loan',
                'description' => 'For tuition and educational expenses',
                'interest_rate' => 2,
                'interest_type' => 'flat',
                'max_term_months' => 24,
                'is_active' => true,
            ],
            [
                'name' => 'Business Loan',
                'description' => 'For small business capital and expenses',
                'interest_rate' => 5,
                'interest_type' => 'diminishing',
                'max_term_months' => 36,
                'is_active' => true,
            ],
            [
                'name' => 'Agricultural Loan',
                'description' => 'For farming and agricultural needs',
                'interest_rate' => 3,
                'interest_type' => 'flat',
                'max_term_months' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Housing Loan',
                'description' => 'For home improvement or construction',
                'interest_rate' => 6,
                'interest_type' => 'diminishing',
                'max_term_months' => 120,
                'is_active' => true,
            ],
            [
                'name' => 'Personal Loan',
                'description' => 'For personal use and expenses',
                'interest_rate' => 4,
                'interest_type' => 'flat',
                'max_term_months' => 24,
                'is_active' => true,
            ],
            [
                'name' => 'Special Loan',
                'description' => 'Special loan with custom terms',
                'interest_rate' => 0,
                'interest_type' => 'flat',
                'max_term_months' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($presets as $preset) {
            LoanType::query()->firstOrCreate(['name' => $preset['name']], $preset);
        }

        $members = [
            Member::query()->create([
                'member_number' => 'MBR-20260101-0001',
                'first_name' => 'Pedro',
                'last_name' => 'Reyes',
                'middle_name' => 'Lopez',
                'branch_id' => $branch->id,
                'phone' => '09171234567',
                'email' => 'pedro.reyes@cooperative.com',
                'occupation' => 'Farmer',
                'joined_at' => '2026-01-01',
                'is_active' => true,
            ]),
            Member::query()->create([
                'member_number' => 'MBR-20260101-0002',
                'first_name' => 'Ana',
                'last_name' => 'Cruz',
                'middle_name' => 'Santos',
                'branch_id' => $branch->id,
                'phone' => '09181234567',
                'email' => 'ana.cruz@cooperative.com',
                'occupation' => 'Teacher',
                'joined_at' => '2026-01-01',
                'is_active' => true,
            ]),
        ];

        $moneyLoan = LoanType::query()->where('name', 'Money Loan')->firstOrFail();
        $computedLoan = $this->loanService->computeLoan([
            'principal_amount' => 10000,
            'interest_rate' => $moneyLoan->interest_rate,
            'interest_type' => $moneyLoan->interest_type,
            'term_months' => 6,
        ]);

        $loan = Loan::query()->create([
            'member_id' => $members[0]->id,
            'branch_id' => $branch->id,
            'user_id' => $adminUser->id,
            'loan_type_id' => $moneyLoan->id,
            'loan_number' => $this->loanService->generateLoanNumber(),
            'principal_amount' => 10000,
            'interest_rate' => $moneyLoan->interest_rate,
            'interest_type' => $moneyLoan->interest_type,
            'term_months' => 6,
            'total_interest' => $computedLoan['total_interest'],
            'total_payable' => $computedLoan['total_payable'],
            'monthly_payment' => $computedLoan['monthly_payment'],
            'amount_paid' => 0,
            'outstanding_balance' => $computedLoan['outstanding_balance'],
            'status' => 'active',
            'release_date' => today()->toDateString(),
            'due_date' => today()->addMonthsNoOverflow(6)->toDateString(),
            'notes' => 'Seeded demo loan.',
        ]);

        $this->loanService->generateAmortizationSchedule($loan);

        LoanPayment::query()->create([
            'loan_id' => $loan->id,
            'user_id' => $adminUser->id,
            'amount' => 1833.33,
            'payment_date' => today()->toDateString(),
            'period_covered' => now()->format('F Y'),
            'notes' => 'Initial demo collection entry.',
        ]);
    }

    private function createPermissions(): void
    {
        $permissions = [
            'dashboard.view',
            'members.view', 'members.create', 'members.update', 'members.delete',
            'loans.view', 'loans.create', 'loans.update', 'loans.delete', 'loans.compute',
            'loan-payments.view', 'loan-payments.create', 'loan-payments.update', 'loan-payments.delete',
            'collections.view',
            'reports.view', 'reports.export',
            'loan-types.view', 'loan-types.create', 'loan-types.update', 'loan-types.delete',
            'branches.view', 'branches.create', 'branches.update', 'branches.delete',
            'users.view', 'users.create', 'users.update', 'users.delete',
            'settings.view', 'settings.edit',
            'overdue-loans.view', 'overdue-loans.manage',
            'audit-logs.view',
            'loan-documents.view', 'loan-documents.upload', 'loan-documents.delete',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }

    private function assignPermissionsToRoles(): void
    {
        $allPermissions = Permission::all()->pluck('name')->all();

        Role::findByName('super_admin')->syncPermissions($allPermissions);
        Role::findByName('tenant_admin')->syncPermissions($allPermissions);

        $managerPerms = [
            'dashboard.view',
            'members.view', 'members.create', 'members.update',
            'loans.view', 'loans.create', 'loans.update', 'loans.compute',
            'loan-payments.view', 'loan-payments.create',
            'collections.view',
            'reports.view',
            'loan-types.view',
            'branches.view',
            'overdue-loans.view', 'overdue-loans.manage',
            'audit-logs.view',
            'loan-documents.view', 'loan-documents.upload',
        ];
        Role::findByName('branch_manager')->syncPermissions($managerPerms);

        $officerPerms = [
            'dashboard.view',
            'members.view', 'members.create', 'members.update',
            'loans.view', 'loans.create', 'loans.compute',
            'loan-payments.view', 'loan-payments.create',
            'collections.view',
            'reports.view',
            'loan-types.view',
            'overdue-loans.view',
        ];
        Role::findByName('loan_officer')->syncPermissions($officerPerms);

        $cashierPerms = [
            'dashboard.view',
            'members.view',
            'loans.view',
            'loan-payments.view', 'loan-payments.create',
            'collections.view',
            'overdue-loans.view',
        ];
        Role::findByName('cashier')->syncPermissions($cashierPerms);

        $viewerPerms = [
            'dashboard.view',
            'members.view',
            'loans.view',
            'loan-payments.view',
            'collections.view',
            'reports.view',
            'overdue-loans.view',
        ];
        Role::findByName('viewer')->syncPermissions($viewerPerms);
    }
}
