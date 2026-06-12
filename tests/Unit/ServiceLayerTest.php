<?php

declare(strict_types=1);

use App\Http\Requests\BranchRequest;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Member;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LoanService;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

uses(TestCase::class);

afterEach(function (): void {
    \Mockery::close();
});

beforeEach(function (): void {
    Artisan::call('migrate:fresh');
});

test('loan service computes flat loan values', function (): void {
    $service = new LoanService;

    $computed = $service->computeLoan([
        'principal_amount' => 1000,
        'interest_rate' => 5,
        'interest_type' => 'flat',
        'term_months' => 2,
    ]);

    expect($computed)->toBe([
        'total_interest' => 100.0,
        'total_payable' => 1100.0,
        'monthly_payment' => 550.0,
        'outstanding_balance' => 1100.0,
    ]);
});

test('loan service generates amortization schedules and marks overdue loans', function (): void {
    $branch = Branch::create([
        'name' => 'Main Branch',
        'address' => 'Central Office',
        'is_active' => true,
    ]);

    $user = User::create([
        'name' => 'Loan Officer',
        'email' => 'officer@example.com',
        'password' => Hash::make('secret-password'),
        'branch_id' => $branch->id,
    ]);

    $member = Member::create([
        'branch_id' => $branch->id,
        'member_number' => 'MBR-0001',
        'first_name' => 'Ana',
        'last_name' => 'Santos',
        'is_active' => true,
        'joined_at' => today()->toDateString(),
    ]);

    $loanType = LoanType::create([
        'name' => 'Money Loan',
        'description' => 'Short-term money loan',
        'interest_rate' => 5,
        'interest_type' => 'flat',
        'max_term_months' => 12,
        'min_amount' => 500,
        'max_amount' => 10000,
        'is_active' => true,
    ]);

    $loanService = new LoanService;
    $computed = $loanService->computeLoan([
        'principal_amount' => 1000,
        'interest_rate' => 5,
        'interest_type' => 'flat',
        'term_months' => 2,
    ]);

    $loan = Loan::create([
        'member_id' => $member->id,
        'branch_id' => $branch->id,
        'user_id' => $user->id,
        'loan_type_id' => $loanType->id,
        'loan_number' => 'LN-20260318-1234',
        'principal_amount' => 1000,
        'interest_rate' => 5,
        'interest_type' => 'flat',
        'term_months' => 2,
        'total_interest' => $computed['total_interest'],
        'total_payable' => $computed['total_payable'],
        'monthly_payment' => $computed['monthly_payment'],
        'amount_paid' => 0,
        'outstanding_balance' => $computed['outstanding_balance'],
        'status' => 'active',
        'release_date' => today()->subMonths(3)->toDateString(),
        'due_date' => today()->subDay()->toDateString(),
        'notes' => 'Test loan',
    ]);

    $loanService->generateAmortizationSchedule($loan);
    $loanService->markOverdueLoans();

    expect($loan->loanSchedules()->count())->toBe(2);
    expect($loan->fresh()->status)->toBe('overdue');
});

test('audit service stores records', function (): void {
    $user = User::create([
        'name' => 'Cashier',
        'email' => 'cashier@example.com',
        'password' => Hash::make('secret-password'),
        'branch_id' => null,
    ]);

    Auth::setUser($user);

    $member = Member::create([
        'branch_id' => null,
        'member_number' => 'MBR-0003',
        'first_name' => 'Mina',
        'last_name' => 'Cruz',
        'is_active' => true,
        'joined_at' => today()->toDateString(),
    ]);

    (new AuditService)->log('updated', $member, ['first_name' => 'Mina'], ['first_name' => 'Maria']);

    expect(AuditLog::query()->count())->toBe(1);
    expect(AuditLog::query()->first()?->action)->toBe('updated');
    expect(AuditLog::query()->first()?->model)->toBe('Member');
});

test('branch request authorizes and exposes expected fields', function (): void {
    $request = new BranchRequest;

    expect($request->authorize())->toBeTrue();
    expect(array_keys($request->rules()))->toBe(['name', 'address', 'phone', 'is_active']);
});
