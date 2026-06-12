<?php

use App\Models\Branch;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\LoanType;
use App\Models\Member;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

/** @var LoanService $loanService */
$loanService = app(LoanService::class);
$tenants = Tenant::query()->orderBy('id')->get();

if ($tenants->isEmpty()) {
    echo "No tenants found.\n";

    return;
}

$branchTemplates = [
    ['name' => 'Main Branch', 'address' => 'Poblacion'],
    ['name' => 'North Branch', 'address' => 'North District'],
    ['name' => 'South Branch', 'address' => 'South District'],
    ['name' => 'East Branch', 'address' => 'East District'],
    ['name' => 'West Branch', 'address' => 'West District'],
];

$loanTypeTemplates = [
    [
        'name' => 'Regular Loan',
        'description' => 'General purpose member loan.',
        'interest_rate' => 3.00,
        'interest_type' => 'flat',
        'max_term_months' => 12,
        'min_amount' => 5000,
        'max_amount' => 50000,
        'is_active' => true,
    ],
    [
        'name' => 'Business Loan',
        'description' => 'Working capital loan for small businesses.',
        'interest_rate' => 2.50,
        'interest_type' => 'flat',
        'max_term_months' => 18,
        'min_amount' => 10000,
        'max_amount' => 100000,
        'is_active' => true,
    ],
    [
        'name' => 'Emergency Loan',
        'description' => 'Short-term emergency financial assistance.',
        'interest_rate' => 2.00,
        'interest_type' => 'flat',
        'max_term_months' => 6,
        'min_amount' => 3000,
        'max_amount' => 25000,
        'is_active' => true,
    ],
];

$firstNames = ['Juan', 'Maria', 'Jose', 'Ana', 'Pedro', 'Liza', 'Mark', 'Grace', 'Ramon', 'Leah'];
$lastNames = ['Santos', 'Reyes', 'Cruz', 'Garcia', 'Mendoza', 'Torres', 'Flores', 'Ramos', 'Navarro', 'Bautista'];
$occupations = ['Farmer', 'Teacher', 'Vendor', 'Driver', 'Cashier', 'Tailor', 'Clerk', 'Technician'];

foreach ($tenants as $tenant) {
    echo "\nSeeding tenant [{$tenant->id}] {$tenant->name}\n";

    $summary = $tenant->run(static function () use (
        $branchTemplates,
        $firstNames,
        $lastNames,
        $loanService,
        $loanTypeTemplates,
        $occupations,
        $tenant
    ): array {
        $permissions = [
            'dashboard.view',
            'members.view', 'members.create', 'members.update', 'members.delete',
            'loans.view', 'loans.create', 'loans.update', 'loans.delete', 'loans.compute',
            'loan-payments.view', 'loan-payments.create', 'loan-payments.update', 'loan-payments.delete',
            'collections.view',
            'reports.view',
            'loan-types.view', 'loan-types.create', 'loan-types.update', 'loan-types.delete',
            'branches.view', 'branches.create', 'branches.update', 'branches.delete',
            'users.view', 'users.create', 'users.update', 'users.delete',
            'settings.view',
            'overdue-loans.view',
        ];
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $existingBranchCount = Branch::query()->count();

        foreach ($branchTemplates as $index => $template) {
            if (($existingBranchCount + $index) >= 5) {
                break;
            }

            Branch::query()->create([
                'name' => $template['name'],
                'address' => $template['address'].' - '.$tenant->name,
                'is_active' => true,
            ]);
        }

        $branchCount = Branch::query()->count();

        Branch::query()
            ->orderByDesc('id')
            ->get()
            ->each(static function (Branch $branch) use (&$branchCount): void {
                if ($branchCount <= 5) {
                    return;
                }

                $hasLinkedRecords = $branch->members()->exists()
                    || $branch->users()->exists()
                    || $branch->loans()->exists();

                if (! $hasLinkedRecords) {
                    $branch->delete();
                    $branchCount--;
                }
            });

        $branches = Branch::query()->orderBy('id')->take(5)->get();

        foreach ($loanTypeTemplates as $loanTypeTemplate) {
            LoanType::query()->updateOrCreate(
                ['name' => $loanTypeTemplate['name']],
                $loanTypeTemplate,
            );
        }

        $tenantAdmin = User::role('tenant_admin')->first() ?? User::query()->first();

        if ($tenantAdmin === null) {
            throw new RuntimeException('No tenant user available for loan ownership.');
        }

        if ($tenantAdmin->branch_id === null && $branches->isNotEmpty()) {
            $tenantAdmin->branch_id = $branches->first()->id;
            $tenantAdmin->save();
        }

        $currentMemberCount = Member::query()->count();
        $targetMemberCount = 50;

        for ($index = $currentMemberCount + 1; $index <= $targetMemberCount; $index++) {
            $branch = $branches[($index - 1) % $branches->count()];
            $firstName = $firstNames[($index - 1) % count($firstNames)];
            $lastName = $lastNames[($index - 1) % count($lastNames)];
            $memberNumber = sprintf('MBR-%s-%04d', strtoupper(substr((string) $tenant->id, 0, 4)), $index);

            Member::query()->create([
                'branch_id' => $branch->id,
                'member_number' => $memberNumber,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'middle_name' => chr(64 + (($index - 1) % 26) + 1),
                'birthdate' => Carbon::today()->subYears(21 + ($index % 25))->subDays($index),
                'gender' => $index % 2 === 0 ? 'female' : 'male',
                'civil_status' => ['single', 'married', 'widowed'][$index % 3],
                'address' => 'Barangay '.(($index % 12) + 1).', '.$tenant->name,
                'phone' => '0917'.str_pad((string) (1000000 + $index), 7, '0', STR_PAD_LEFT),
                'email' => strtolower($firstName.'.'.$lastName.$index.'@'.$tenant->id.'.test'),
                'occupation' => $occupations[($index - 1) % count($occupations)],
                'is_active' => $index % 5 !== 0,
                'joined_at' => Carbon::today()->subMonths($index % 18)->subDays($index % 28),
            ]);
        }

        $loanTypes = LoanType::query()->orderBy('id')->get();
        $membersWithoutLoans = Member::query()->doesntHave('loans')->orderBy('id')->take(30)->get();

        foreach ($membersWithoutLoans as $index => $member) {
            $loanType = $loanTypes[$index % $loanTypes->count()];
            $isOverdue = $index % 3 === 0;
            $principalAmount = 8000 + (($index + 1) * 1250);
            $termMonths = $isOverdue ? 6 : 12;
            $releaseDate = $isOverdue
                ? Carbon::today()->subMonths(9)->subDays($index)
                : Carbon::today()->subMonths(2)->subDays($index);
            $dueDate = $isOverdue
                ? $releaseDate->copy()->addMonthsNoOverflow($termMonths)
                : Carbon::today()->addMonths(4)->addDays($index % 12);

            $computedLoan = $loanService->computeLoan([
                'principal_amount' => $principalAmount,
                'interest_rate' => (float) $loanType->interest_rate,
                'interest_type' => (string) $loanType->interest_type,
                'term_months' => $termMonths,
            ]);

            $branchId = $member->branch_id ?? $branches->first()->id;

            $loan = Loan::query()->create([
                'member_id' => $member->id,
                'branch_id' => $branchId,
                'user_id' => $tenantAdmin->id,
                'loan_type_id' => $loanType->id,
                'loan_number' => $loanService->generateLoanNumber(),
                'principal_amount' => $principalAmount,
                'interest_rate' => $loanType->interest_rate,
                'interest_type' => $loanType->interest_type,
                'term_months' => $termMonths,
                'total_interest' => $computedLoan['total_interest'],
                'total_payable' => $computedLoan['total_payable'],
                'monthly_payment' => $computedLoan['monthly_payment'],
                'amount_paid' => 0,
                'outstanding_balance' => $computedLoan['outstanding_balance'],
                'status' => $isOverdue ? 'overdue' : 'active',
                'release_date' => $releaseDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'notes' => $isOverdue
                    ? 'Seeded overdue loan for tenant demo data.'
                    : 'Seeded active loan for tenant demo data.',
                'is_delinquent' => $isOverdue,
                'delinquent_at' => $isOverdue ? Carbon::now()->subDays(15) : null,
            ]);

            $loanService->generateAmortizationSchedule($loan);

            $paymentAmount = $isOverdue
                ? round((float) $computedLoan['monthly_payment'], 2)
                : round((float) $computedLoan['monthly_payment'] * 2, 2);

            LoanPayment::query()->create([
                'loan_id' => $loan->id,
                'user_id' => $tenantAdmin->id,
                'amount' => $paymentAmount,
                'payment_date' => $isOverdue
                    ? $releaseDate->copy()->addMonth()->toDateString()
                    : Carbon::today()->subDays(10)->toDateString(),
                'period_covered' => $isOverdue
                    ? $releaseDate->copy()->addMonth()->format('F Y')
                    : Carbon::today()->format('F Y'),
                'notes' => $isOverdue
                    ? 'Partial payment before loan became overdue.'
                    : 'Recent payment for active seeded loan.',
            ]);

            if ($isOverdue) {
                $loan->refresh();
                $loan->forceFill([
                    'status' => 'overdue',
                    'is_delinquent' => true,
                    'delinquent_at' => $loan->delinquent_at ?? Carbon::now()->subDays(15),
                ])->save();
            }
        }

        return [
            'branches' => Branch::query()->count(),
            'members' => Member::query()->count(),
            'active_members' => Member::query()->where('is_active', true)->count(),
            'inactive_members' => Member::query()->where('is_active', false)->count(),
            'loans' => Loan::query()->count(),
            'active_loans' => Loan::query()->where('status', 'active')->count(),
            'overdue_loans' => Loan::query()->where('status', 'overdue')->count(),
        ];
    });

    echo sprintf(
        "Branches: %d | Members: %d (active: %d, inactive: %d) | Loans: %d (active: %d, overdue: %d)\n",
        $summary['branches'],
        $summary['members'],
        $summary['active_members'],
        $summary['inactive_members'],
        $summary['loans'],
        $summary['active_loans'],
        $summary['overdue_loans'],
    );
}
