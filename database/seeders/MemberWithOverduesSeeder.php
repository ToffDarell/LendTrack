<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\LoanPenalty;
use App\Models\LoanType;
use App\Models\Member;
use App\Models\User;
use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MemberWithOverduesSeeder extends Seeder
{
    public function __construct(
        private LoanService $loanService,
    ) {}

    public function run(): void
    {
        $branch = Branch::first();
        $loanTypes = LoanType::all();
        $tenantAdmin = User::role('tenant_admin')->first();

        if ($branch === null || $loanTypes->isEmpty() || $tenantAdmin === null) {
            $this->command->warn('Run DatabaseSeeder first. Missing branches, loan types, or admin user.');

            return;
        }

        $moneyLoan = $loanTypes->firstWhere('interest_type', 'flat') ?? $loanTypes->first();
        $applianceLoan = $loanTypes->skip(1)->first() ?? $moneyLoan;

        $scenarios = $this->buildScenarios($moneyLoan, $applianceLoan);

        $this->cleanExistingSeeds();

        foreach ($scenarios as $scenario) {
            $this->createScenario($scenario, $branch, $tenantAdmin, $moneyLoan, $applianceLoan);
        }

        $this->command->info(sprintf('Seeded %d members with overdue loans.', count($scenarios)));
    }

    private function buildScenarios(LoanType $moneyLoan, LoanType $applianceLoan): array
    {
        $today = now()->format('Ymd');

        return [
            // ─── GRACE PERIOD (1-3 days overdue) ───
            [
                'key' => 'grace_period_1d',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-001",
                    'first_name' => 'Tomas',
                    'last_name' => 'Bagonhuli',
                    'phone' => '09170000011',
                    'occupation' => 'Tricycle Driver',
                    'joined_at' => now()->subYear()->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $moneyLoan->name,
                    'principal_amount' => 3000,
                    'term_months' => 3,
                    'release_date' => now()->subMonths(4)->toDateString(),
                ],
                'due_in_days' => 1,
                'status_override' => null,
            ],
            [
                'key' => 'grace_period_3d',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-002",
                    'first_name' => 'Elena',
                    'last_name' => 'Samson',
                    'phone' => '09170000012',
                    'occupation' => 'Rice Vendor',
                    'joined_at' => now()->subMonths(8)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $applianceLoan->name,
                    'principal_amount' => 5000,
                    'term_months' => 6,
                    'release_date' => now()->subMonths(7)->toDateString(),
                ],
                'due_in_days' => 3,
                'status_override' => null,
            ],

            // ─── RECENTLY OVERDUE (4-7 days) ───
            [
                'key' => 'recent_5d',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-003",
                    'first_name' => 'Ronald',
                    'last_name' => 'Bagongbayad',
                    'phone' => '09170000013',
                    'occupation' => 'Construction Worker',
                    'joined_at' => now()->subMonths(6)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $moneyLoan->name,
                    'principal_amount' => 5000,
                    'term_months' => 3,
                    'release_date' => now()->subMonths(4)->toDateString(),
                ],
                'due_in_days' => 5,
                'status_override' => null,
            ],
            [
                'key' => 'recent_7d',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-004",
                    'first_name' => 'Lorna',
                    'last_name' => 'Gutierrez',
                    'phone' => '09170000014',
                    'occupation' => 'Sari-sari Store Owner',
                    'joined_at' => now()->subYear()->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $applianceLoan->name,
                    'principal_amount' => 8000,
                    'term_months' => 6,
                    'release_date' => now()->subMonths(7)->toDateString(),
                ],
                'due_in_days' => 7,
                'status_override' => null,
            ],

            // ─── MILD OVERDUE (8-14 days) ───
            [
                'key' => 'mild_10d',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-005",
                    'first_name' => 'Mario',
                    'last_name' => 'Dorado',
                    'phone' => '09170000015',
                    'occupation' => 'Farmer',
                    'joined_at' => now()->subMonths(10)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $moneyLoan->name,
                    'principal_amount' => 10000,
                    'term_months' => 6,
                    'release_date' => now()->subMonths(7)->toDateString(),
                ],
                'due_in_days' => 10,
                'status_override' => null,
            ],
            [
                'key' => 'mild_14d_with_penalty',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-006",
                    'first_name' => 'Celia',
                    'last_name' => 'Ramos',
                    'phone' => '09170000016',
                    'occupation' => 'Market Vendor',
                    'joined_at' => now()->subMonths(5)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $moneyLoan->name,
                    'principal_amount' => 7000,
                    'term_months' => 4,
                    'release_date' => now()->subMonths(5)->toDateString(),
                ],
                'due_in_days' => 14,
                'status_override' => null,
                'apply_penalty' => true,
            ],

            // ─── MODERATE OVERDUE (15-30 days) ───
            [
                'key' => 'moderate_20d',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-007",
                    'first_name' => 'Rogelio',
                    'last_name' => 'Dela Cruz',
                    'phone' => '09170000017',
                    'occupation' => 'Jeepney Driver',
                    'joined_at' => now()->subMonths(18)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $applianceLoan->name,
                    'principal_amount' => 12000,
                    'term_months' => 12,
                    'release_date' => now()->subMonths(13)->toDateString(),
                ],
                'due_in_days' => 20,
                'status_override' => null,
            ],
            [
                'key' => 'moderate_30d_partial',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-008",
                    'first_name' => 'Imelda',
                    'last_name' => 'Pascual',
                    'phone' => '09170000018',
                    'occupation' => 'Teacher',
                    'joined_at' => now()->subYears(2)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $moneyLoan->name,
                    'principal_amount' => 15000,
                    'term_months' => 6,
                    'release_date' => now()->subMonths(7)->toDateString(),
                ],
                'due_in_days' => 30,
                'status_override' => null,
                'partial_payment' => true,
            ],

            // ─── SEVERE OVERDUE (31-60 days) ───
            [
                'key' => 'severe_45d',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-009",
                    'first_name' => 'Nestor',
                    'last_name' => 'Fernandez',
                    'phone' => '09170000019',
                    'occupation' => 'Carpenter',
                    'joined_at' => now()->subYears(1)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $moneyLoan->name,
                    'principal_amount' => 20000,
                    'term_months' => 12,
                    'release_date' => now()->subMonths(14)->toDateString(),
                ],
                'due_in_days' => 45,
                'status_override' => null,
                'apply_penalty' => true,
            ],
            [
                'key' => 'severe_60d_delinquent',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-010",
                    'first_name' => 'Salvador',
                    'last_name' => 'Tatad',
                    'phone' => '09170000020',
                    'occupation' => 'Electrician',
                    'joined_at' => now()->subYears(3)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $applianceLoan->name,
                    'principal_amount' => 25000,
                    'term_months' => 12,
                    'release_date' => now()->subMonths(14)->toDateString(),
                ],
                'due_in_days' => 60,
                'status_override' => null,
                'mark_delinquent' => true,
                'apply_penalty' => true,
            ],

            // ─── CRITICAL OVERDUE (61-90 days) ───
            [
                'key' => 'critical_75d',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-011",
                    'first_name' => 'Gregorio',
                    'last_name' => 'Castillo',
                    'phone' => '09170000021',
                    'occupation' => 'Fisherman',
                    'joined_at' => now()->subYears(2)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $moneyLoan->name,
                    'principal_amount' => 18000,
                    'term_months' => 6,
                    'release_date' => now()->subMonths(9)->toDateString(),
                ],
                'due_in_days' => 75,
                'status_override' => null,
                'mark_delinquent' => true,
                'apply_penalty' => true,
            ],
            [
                'key' => 'critical_90d_demand',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-012",
                    'first_name' => 'Aurora',
                    'last_name' => 'Mendoza',
                    'phone' => '09170000022',
                    'occupation' => 'Store Owner',
                    'joined_at' => now()->subYears(4)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $applianceLoan->name,
                    'principal_amount' => 35000,
                    'term_months' => 12,
                    'release_date' => now()->subMonths(15)->toDateString(),
                ],
                'due_in_days' => 90,
                'status_override' => null,
                'mark_delinquent' => true,
                'apply_penalty' => true,
                'demand_letter' => true,
            ],

            // ─── MULTIPLE OVERDUE LOANS ───
            [
                'key' => 'multiple_loans',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-013",
                    'first_name' => 'Felipe',
                    'last_name' => 'Villanueva',
                    'phone' => '09170000023',
                    'occupation' => 'Small Business Owner',
                    'joined_at' => now()->subYears(3)->toDateString(),
                ],
                'loans' => [
                    [
                        'loan_type_name' => $moneyLoan->name,
                        'principal_amount' => 10000,
                        'term_months' => 6,
                        'release_date' => now()->subMonths(7)->toDateString(),
                        'due_in_days' => 15,
                        'partial_payment' => true,
                    ],
                    [
                        'loan_type_name' => $applianceLoan->name,
                        'principal_amount' => 15000,
                        'term_months' => 12,
                        'release_date' => now()->subMonths(14)->toDateString(),
                        'due_in_days' => 45,
                        'apply_penalty' => true,
                    ],
                ],
            ],

            // ─── EDGE CASE: VERY SMALL LOAN OVERDUE ───
            [
                'key' => 'small_loan',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-014",
                    'first_name' => 'Pedro',
                    'last_name' => 'Maliit',
                    'phone' => '09170000024',
                    'occupation' => 'Shoeshine',
                    'joined_at' => now()->subMonths(3)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $moneyLoan->name,
                    'principal_amount' => 1000,
                    'term_months' => 2,
                    'release_date' => now()->subMonths(3)->toDateString(),
                ],
                'due_in_days' => 8,
                'status_override' => null,
            ],

            // ─── EDGE CASE: FORMERLY OVERDUE, NOW WRITTEN-OFF ───
            [
                'key' => 'written_off_large',
                'member' => [
                    'member_number' => "MBR-OD-{$today}-015",
                    'first_name' => 'Concepcion',
                    'last_name' => 'Banal',
                    'phone' => '09170000025',
                    'occupation' => 'Retired',
                    'joined_at' => now()->subYears(5)->toDateString(),
                ],
                'loan' => [
                    'loan_type_name' => $applianceLoan->name,
                    'principal_amount' => 50000,
                    'term_months' => 24,
                    'release_date' => now()->subMonths(30)->toDateString(),
                ],
                'due_in_days' => 365,
                'status_override' => 'written_off',
                'mark_delinquent' => true,
                'demand_letter' => true,
                'written_off' => true,
            ],
        ];
    }

    private function cleanExistingSeeds(): void
    {
        $existingIds = Member::query()
            ->where('member_number', 'like', 'MBR-OD-%')
            ->pluck('id');

        if ($existingIds->isNotEmpty()) {
            LoanPenalty::query()->whereIn('loan_id', Loan::query()->whereIn('member_id', $existingIds)->pluck('id'))->delete();
            LoanPayment::query()->whereIn('loan_id', Loan::query()->whereIn('member_id', $existingIds)->pluck('id'))->delete();
            Loan::query()->whereIn('member_id', $existingIds)->delete();
            Member::query()->whereIn('id', $existingIds)->delete();

            $this->command->info('Cleaned up existing MBR-OD-* seeded records.');
        }
    }

    private function createScenario(array $scenario, Branch $branch, User $admin, LoanType $moneyLoan, LoanType $applianceLoan): void
    {
        $member = Member::query()->create([
            'branch_id' => $branch->id,
            'birthdate' => fake()->optional(0.8, null)->dateTimeBetween('-70 years', '-18 years')?->format('Y-m-d'),
            'gender' => fake()->randomElement(['male', 'female']),
            'civil_status' => fake()->randomElement(['single', 'married', 'widowed']),
            'address' => "{$branch->name}, Bukidnon",
            'email' => null,
            'is_active' => true,
            ...$scenario['member'],
        ]);

        if (isset($scenario['loans'])) {
            foreach ($scenario['loans'] as $loanData) {
                $this->createLoan(
                    member: $member,
                    branch: $branch,
                    admin: $admin,
                    loanType: LoanType::query()->where('name', $loanData['loan_type_name'])->first() ?? $moneyLoan,
                    loanData: $loanData,
                    scenarioKey: $scenario['key'],
                );
            }

            return;
        }

        $this->createLoan(
            member: $member,
            branch: $branch,
            admin: $admin,
            loanType: LoanType::query()->where('name', $scenario['loan']['loan_type_name'])->first() ?? $moneyLoan,
            loanData: [...$scenario['loan'], 'due_in_days' => $scenario['due_in_days']],
            scenarioKey: $scenario['key'],
            statusOverride: $scenario['status_override'] ?? null,
            applyPenalty: $scenario['apply_penalty'] ?? false,
            markDelinquent: $scenario['mark_delinquent'] ?? false,
            demandLetter: $scenario['demand_letter'] ?? false,
            writtenOff: $scenario['written_off'] ?? false,
            partialPayment: $scenario['partial_payment'] ?? false,
        );
    }

    private function createLoan(
        Member $member,
        Branch $branch,
        User $admin,
        LoanType $loanType,
        array $loanData,
        string $scenarioKey,
        ?string $statusOverride = null,
        bool $applyPenalty = false,
        bool $markDelinquent = false,
        bool $demandLetter = false,
        bool $writtenOff = false,
        bool $partialPayment = false,
    ): void {
        $releaseDate = Carbon::parse($loanData['release_date']);

        $computedLoan = $this->loanService->computeLoan([
            'principal_amount' => $loanData['principal_amount'],
            'interest_rate' => $loanType->interest_rate,
            'interest_type' => $loanType->interest_type,
            'term_months' => $loanData['term_months'],
        ]);

        $dueInDays = $loanData['due_in_days'] ?? 30;
        $dueDate = now()->subDays($dueInDays);

        $loan = Loan::query()->create([
            'member_id' => $member->id,
            'branch_id' => $branch->id,
            'user_id' => $admin->id,
            'loan_type_id' => $loanType->id,
            'loan_number' => $this->loanService->generateLoanNumber(),
            'principal_amount' => $loanData['principal_amount'],
            'interest_rate' => $loanType->interest_rate,
            'interest_type' => $loanType->interest_type,
            'term_months' => $loanData['term_months'],
            'total_interest' => $computedLoan['total_interest'],
            'total_payable' => $computedLoan['total_payable'],
            'monthly_payment' => $computedLoan['monthly_payment'],
            'amount_paid' => 0,
            'outstanding_balance' => $computedLoan['outstanding_balance'],
            'status' => $statusOverride ?? 'overdue',
            'release_date' => $releaseDate->toDateString(),
            'due_date' => $dueDate->toDateString(),
            'notes' => $this->getNotes($scenarioKey),
        ]);

        $this->loanService->generateAmortizationSchedule($loan);

        if ($partialPayment) {
            $paymentAmount = (float) $computedLoan['monthly_payment'];
            LoanPayment::query()->create([
                'loan_id' => $loan->id,
                'user_id' => $admin->id,
                'amount' => $paymentAmount,
                'payment_date' => $releaseDate->copy()->addMonth()->toDateString(),
                'period_covered' => $releaseDate->copy()->addMonth()->format('F Y'),
                'notes' => 'Partial payment collected before account became overdue.',
            ]);
        }

        $loan->refresh();

        if ($markDelinquent || $writtenOff) {
            $loan->forceFill([
                'is_delinquent' => true,
                'delinquent_at' => now()->subDays(min($dueInDays, 120)),
            ])->save();
        }

        if ($applyPenalty) {
            $penaltyAmount = round((float) $loan->outstanding_balance * 0.05, 2);
            if ($penaltyAmount > 0) {
                $loan->applyPenalty([
                    'user_id' => $admin->id,
                    'penalty_type' => 'percentage',
                    'penalty_rate' => 5.00,
                    'penalty_amount' => $penaltyAmount,
                    'reason' => 'Auto-seeded penalty for overdue testing.',
                    'applied_at' => now()->subDays(max($dueInDays - 7, 1)),
                ]);
            }
        }

        if ($demandLetter) {
            $loan->forceFill([
                'demand_letter_sent_at' => now()->subDays(15),
            ])->save();
        }

        if ($writtenOff) {
            $loan->forceFill([
                'status' => 'written_off',
                'written_off_at' => now()->subDays(30),
                'outstanding_balance' => 0,
                'amount_paid' => (float) $computedLoan['total_payable'],
            ])->save();

            $loan->loanSchedules()->whereNull('paid_at')->delete();
        }
    }

    private function getNotes(string $key): string
    {
        return match ($key) {
            'grace_period_1d' => 'Seeded — 1 day past due, still in grace period.',
            'grace_period_3d' => 'Seeded — 3 days past due, end of grace period.',
            'recent_5d' => 'Seeded — recently overdue (5 days).',
            'recent_7d' => 'Seeded — recently overdue (7 days).',
            'mild_10d' => 'Seeded — mildly overdue (10 days).',
            'mild_14d_with_penalty' => 'Seeded — 14 days overdue with penalty applied.',
            'moderate_20d' => 'Seeded — moderately overdue (20 days).',
            'moderate_30d_partial' => 'Seeded — 30 days overdue with only first payment made.',
            'severe_45d' => 'Seeded — severely overdue (45 days) with penalty.',
            'severe_60d_delinquent' => 'Seeded — 60 days overdue, marked delinquent with penalties.',
            'critical_75d' => 'Seeded — critically overdue (75 days), delinquent.',
            'critical_90d_demand' => 'Seeded — 90 days overdue, demand letter sent.',
            'multiple_loans' => 'Seeded — member with multiple overdue loans.',
            'small_loan' => 'Seeded — small loan overdue (PHP 1,000).',
            'written_off_large' => 'Seeded — large loan written off after prolonged overdue.',
            default => 'Seeded overdue loan.',
        };
    }
}
