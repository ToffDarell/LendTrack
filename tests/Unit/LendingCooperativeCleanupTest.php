<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Artisan::call('migrate:fresh --seed');
});

test('dashboard controller builds cooperative operations metrics', function () {
    $view = app(DashboardController::class)->index();
    $data = $view->getData();

    expect($view->name())->toBe('dashboard');
    expect($data['activeLoansCount'])->toBe(1);
    expect($data['totalMembersCount'])->toBe(2);
    expect($data['loanTypesCount'])->toBe(11);
    expect($data['overdueLoansCount'])->toBe(0);
});

test('legacy sales routes are no longer registered', function () {
    expect(Route::has('customers.index'))->toBeFalse();
    expect(Route::has('products.index'))->toBeFalse();
    expect(Route::has('sales.index'))->toBeFalse();
    expect(Route::has('credits.index'))->toBeFalse();
    expect(Route::has('credits.payments.store'))->toBeFalse();
    expect(Route::has('reports.sales'))->toBeFalse();
    expect(Route::has('reports.credits'))->toBeFalse();
    expect(Route::has('reports.products'))->toBeFalse();
});
