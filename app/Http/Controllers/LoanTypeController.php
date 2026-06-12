<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanTypeRequest;
use App\Models\LoanType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoanTypeController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', LoanType::class);

        $loanTypes = LoanType::query()
            ->withCount('loans')
            ->latest()
            ->paginate(15);

        return view('loan-types.index', compact('loanTypes'));
    }

    public function create(): View
    {
        $this->authorize('create', LoanType::class);

        $customPresets = LoanType::query()
            ->where('is_active', true)
            ->get(['name', 'interest_rate', 'interest_type', 'max_term_months', 'description'])
            ->toArray();

        return view('loan-types.create', compact('customPresets'));
    }

    public function store(StoreLoanTypeRequest $request): RedirectResponse
    {
        $this->authorize('create', LoanType::class);

        $loanType = LoanType::query()->create([
            ...$request->validated(),
            'description' => $request->input('description'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect('/loan-types/'.$loanType->id)->with('success', 'Loan type created successfully.');
    }

    public function show(LoanType $loanType): View
    {
        $this->authorize('view', $loanType);

        $loans = $loanType->loans()
            ->with(['member', 'branch'])
            ->latest()
            ->get();

        return view('loan-types.show', compact('loanType', 'loans'));
    }

    public function edit(LoanType $loanType): View
    {
        $this->authorize('update', $loanType);

        $customPresets = LoanType::query()
            ->where('is_active', true)
            ->where('id', '!=', $loanType->id)
            ->get(['name', 'interest_rate', 'interest_type', 'max_term_months', 'description'])
            ->toArray();

        return view('loan-types.edit', compact('loanType', 'customPresets'));
    }

    public function update(StoreLoanTypeRequest $request, LoanType $loanType): RedirectResponse
    {
        $this->authorize('update', $loanType);

        $loanType->update([
            ...$request->validated(),
            'description' => $request->input('description'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect('/loan-types/'.$loanType->id)->with('success', 'Loan type updated successfully.');
    }

    public function destroy(LoanType $loanType): RedirectResponse
    {
        $this->authorize('delete', $loanType);

        $loanType->delete();

        return redirect('/loan-types')->with('success', 'Loan type deleted successfully.');
    }
}
