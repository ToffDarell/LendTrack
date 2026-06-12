@extends('layouts.tenant')

@section('title', 'Edit Loan Type')

@push('styles')
<style>
    [x-cloak] {
        display: none !important;
    }

    .loan-type-preset-panel {
        border: 1px solid var(--pm-panel-border);
        border-radius: 1.25rem;
        background: var(--pm-panel-bg);
        box-shadow: 0 24px 50px rgba(2, 6, 23, 0.1);
    }

    .loan-type-preset {
        width: 100%;
        min-height: 100%;
        border: 1px solid var(--pm-border);
        border-radius: 1rem;
        background: var(--pm-surface-bg);
        color: var(--pm-text-secondary);
        padding: 1rem;
        text-align: left;
        transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        box-shadow: 0 4px 12px rgba(2, 6, 23, 0.05);
    }

    .loan-type-preset:hover {
        transform: translateY(-2px);
        border-color: rgba(var(--pm-accent-rgb), 0.45);
        background: var(--pm-card-bg);
        box-shadow: 0 8px 24px rgba(2, 6, 23, 0.08);
    }

    .loan-type-preset--active {
        border-color: var(--pm-accent);
        background: rgba(var(--pm-accent-rgb), 0.08);
        box-shadow: 0 0 0 1px rgba(var(--pm-accent-rgb), 0.18), 0 12px 24px rgba(var(--pm-accent-rgb), 0.1);
    }

    .loan-type-preset--active:hover {
        background: rgba(var(--pm-accent-rgb), 0.12);
    }

    .loan-type-divider {
        display: flex;
        align-items: center;
        gap: 1rem;
        color: var(--pm-text-muted);
        font-size: 0.85rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .loan-type-divider::before,
    .loan-type-divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--pm-border);
    }

    body.tenant-theme-light .text-white.h4 {
        color: var(--pm-text-primary) !important;
    }
</style>
@endpush

@section('content')
@php
    $tenantParameter = [];
    $hardcodedPresets = [
        [
            'name' => 'Emergency Loan',
            'interest_rate' => '2',
            'interest_type' => 'flat',
            'max_term_months' => '12',
            'description' => 'Short-term emergency financial assistance',
        ],
        [
            'name' => 'Salary Loan',
            'interest_rate' => '3',
            'interest_type' => 'flat',
            'max_term_months' => '12',
            'description' => 'Loan based on monthly salary',
        ],
        [
            'name' => 'Appliance Loan',
            'interest_rate' => '3',
            'interest_type' => 'flat',
            'max_term_months' => '24',
            'description' => 'For purchase of home appliances',
        ],
        [
            'name' => 'Medical Loan',
            'interest_rate' => '2',
            'interest_type' => 'flat',
            'max_term_months' => '12',
            'description' => 'For medical and hospitalization expenses',
        ],
        [
            'name' => 'Educational Loan',
            'interest_rate' => '2',
            'interest_type' => 'flat',
            'max_term_months' => '24',
            'description' => 'For tuition and educational expenses',
        ],
        [
            'name' => 'Business Loan',
            'interest_rate' => '5',
            'interest_type' => 'diminishing',
            'max_term_months' => '36',
            'description' => 'For small business capital and expenses',
        ],
        [
            'name' => 'Agricultural Loan',
            'interest_rate' => '3',
            'interest_type' => 'flat',
            'max_term_months' => '12',
            'description' => 'For farming and agricultural needs',
        ],
        [
            'name' => 'Housing Loan',
            'interest_rate' => '6',
            'interest_type' => 'diminishing',
            'max_term_months' => '120',
            'description' => 'For home improvement or construction',
        ],
        [
            'name' => 'Personal Loan',
            'interest_rate' => '4',
            'interest_type' => 'flat',
            'max_term_months' => '24',
            'description' => 'For personal use and expenses',
        ],
        [
            'name' => 'Special Loan',
            'interest_rate' => '0',
            'interest_type' => 'flat',
            'max_term_months' => '6',
            'description' => 'Special loan with custom terms',
        ],
    ];

    $customMappedPresets = collect($customPresets ?? [])->map(function ($preset) {
        return [
            'name' => (string) $preset['name'],
            'interest_rate' => (string) $preset['interest_rate'],
            'interest_type' => (string) $preset['interest_type'],
            'max_term_months' => (string) ($preset['max_term_months'] ?? ''),
            'description' => (string) ($preset['description'] ?? ''),
        ];
    })->toArray();

    $loanTypePresets = array_merge($customMappedPresets, $hardcodedPresets);

    // Assign a unique key to each preset to prevent duplicate keys in x-for
    $loanTypePresets = collect($loanTypePresets)->map(function ($preset, $index) {
        $preset['key'] = $preset['name'] . '-' . $index;
        return $preset;
    })->toArray();
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Edit Loan Type</h1>
        <p class="text-muted mb-0">Update pricing rules and limits for {{ $loanType->name }}.</p>
    </div>
    <a href="{{ route('loan-types.show', [...$tenantParameter, 'loan_type' => $loanType]) }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Details
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4" x-data="loanTypePresetForm({ showPresets: false })">
        <form action="{{ route('loan-types.update', [...$tenantParameter, 'loan_type' => $loanType]) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="d-flex justify-content-end mb-4">
                <button type="button" class="btn btn-outline-success" x-on:click="showPresets = !showPresets" x-bind:aria-expanded="showPresets.toString()">
                    <i class="bi me-2" :class="showPresets ? 'bi-chevron-up' : 'bi-chevron-down'"></i>Load from preset
                </button>
            </div>

            <div x-cloak x-show="showPresets" x-transition.opacity.duration.200ms class="loan-type-preset-panel p-4 p-lg-5 mb-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
                    <div>
                        <h2 class="h4 fw-bold text-white mb-2">Quick Select a Loan Type (Optional)</h2>
                        <p class="text-secondary-emphasis mb-0">Choose a preset to auto-fill the form, then fine-tune the values before saving.</p>
                    </div>
                    <div class="small text-uppercase fw-semibold text-success-emphasis">{{ count($loanTypePresets) }} presets available</div>
                </div>

                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-3">
                    <template x-for="preset in presets" :key="preset.key">
                        <div class="col">
                            <button
                                type="button"
                                class="loan-type-preset"
                                :class="{ 'loan-type-preset--active': selectedPreset === preset.key }"
                                x-on:click="selectPreset(preset)"
                            >
                                <div class="d-flex align-items-start justify-content-between gap-3">
                                    <div>
                                        <div class="fw-semibold fs-6" x-text="preset.name"></div>
                                        <div class="small text-secondary mt-2" x-text="preset.description"></div>
                                    </div>
                                    <span class="badge rounded-pill border" style="background-color: var(--pm-surface-bg); color: var(--pm-text-primary); border-color: var(--pm-border) !important;" x-text="`${preset.interest_rate}%`"></span>
                                </div>
                                <div class="d-flex gap-2 mt-3 flex-wrap">
                                    <span class="badge rounded-pill border text-uppercase" style="background-color: var(--pm-surface-bg); color: var(--pm-text-primary); border-color: var(--pm-border) !important;" x-text="preset.interest_type"></span>
                                    <span class="badge rounded-pill border" style="background-color: var(--pm-surface-bg); color: var(--pm-text-primary); border-color: var(--pm-border) !important;" x-text="`${preset.max_term_months} months`"></span>
                                </div>
                            </button>
                        </div>
                    </template>
                </div>

                <div class="loan-type-divider mt-4">Or customize the loan type below</div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Name *</label>
                        <input type="text" id="name" name="name" x-ref="name" value="{{ old('name', $loanType->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description</label>
                        <textarea id="description" name="description" x-ref="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $loanType->description) }}</textarea>
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="interest_rate" class="form-label fw-semibold">Interest Rate *</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" id="interest_rate" name="interest_rate" x-ref="interestRate" value="{{ old('interest_rate', $loanType->interest_rate) }}" class="form-control @error('interest_rate') is-invalid @enderror" required>
                                <span class="input-group-text">%</span>
                            </div>
                            @error('interest_rate') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="max_term_months" class="form-label fw-semibold">Max Term Months</label>
                            <input type="number" min="1" id="max_term_months" name="max_term_months" x-ref="maxTermMonths" value="{{ old('max_term_months', $loanType->max_term_months) }}" class="form-control @error('max_term_months') is-invalid @enderror">
                            @error('max_term_months') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="min_amount" class="form-label fw-semibold">Min Amount</label>
                            <div class="input-group" x-data="{ raw: '{{ old('min_amount', $loanType->min_amount) }}', format(n) { if (!n) return ''; let num = n.replace(/,/g, ''); if (!num || isNaN(num)) return n; let parts = num.split('.'); parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ','); return parts.join('.'); } }">
                                <span class="input-group-text">P</span>
                                <input type="text" inputmode="decimal" id="min_amount" x-ref="input" x-on:input="raw = $event.target.value.replace(/[^0-9.]/g, ''); $refs.input.value = format(raw)" x-on:keydown="if ($event.ctrlKey || $event.metaKey) return; if (!'0123456789.'.includes($event.key) && $event.key.length === 1) $event.preventDefault()" class="form-control @error('min_amount') is-invalid @enderror" x-init="$el.value = format(raw)" data-format-currency>
                                <input type="hidden" name="min_amount" :value="raw.replace(/,/g, '')">
                            </div>
                            @error('min_amount') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="max_amount" class="form-label fw-semibold">Max Amount</label>
                            <div class="input-group" x-data="{ raw: '{{ old('max_amount', $loanType->max_amount) }}', format(n) { if (!n) return ''; let num = n.replace(/,/g, ''); if (!num || isNaN(num)) return n; let parts = num.split('.'); parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ','); return parts.join('.'); } }">
                                <span class="input-group-text">P</span>
                                <input type="text" inputmode="decimal" id="max_amount" x-ref="input" x-on:input="raw = $event.target.value.replace(/[^0-9.]/g, ''); $refs.input.value = format(raw)" x-on:keydown="if ($event.ctrlKey || $event.metaKey) return; if (!'0123456789.'.includes($event.key) && $event.key.length === 1) $event.preventDefault()" class="form-control @error('max_amount') is-invalid @enderror" x-init="$el.value = format(raw)" data-format-currency>
                                <input type="hidden" name="max_amount" :value="raw.replace(/,/g, '')">
                            </div>
                            @error('max_amount') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="border rounded-3 p-4 bg-light h-100">
                        <h2 class="h5 fw-bold mb-3">Interest Type</h2>

                        <div class="form-check border rounded-3 bg-white p-3 mb-3">
                            <input class="form-check-input" type="radio" name="interest_type" id="interest_type_flat" x-ref="interestTypeFlat" value="flat" @checked(old('interest_type', $loanType->interest_type) === 'flat')>
                            <label class="form-check-label fw-semibold" for="interest_type_flat">Flat</label>
                            <div class="small text-muted mt-2">Interest stays fixed on the original principal for the full term.</div>
                        </div>

                        <div class="form-check border rounded-3 bg-white p-3 mb-3">
                            <input class="form-check-input" type="radio" name="interest_type" id="interest_type_diminishing" x-ref="interestTypeDiminishing" value="diminishing" @checked(old('interest_type', $loanType->interest_type) === 'diminishing')>
                            <label class="form-check-label fw-semibold" for="interest_type_diminishing">Diminishing</label>
                            <div class="small text-muted mt-2">Interest decreases as the outstanding principal is paid down over time.</div>
                        </div>
                        @error('interest_type') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

                        <div class="form-check form-switch mt-4">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $loanType->is_active))>
                            <label class="form-check-label fw-semibold" for="is_active">Is Active</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('loan-types.show', [...$tenantParameter, 'loan_type' => $loanType]) }}" class="btn btn-light border">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i>Save Loan Type
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('loanTypePresetForm', ({ showPresets = false } = {}) => ({
            selectedPreset: '',
            showPresets,
            presets: @js($loanTypePresets),
            init() {
                const currentInterestType = this.$refs.interestTypeDiminishing?.checked ? 'diminishing' : 'flat';
                const matchedPreset = this.presets.find((preset) =>
                    preset.name === (this.$refs.name?.value ?? '') &&
                    preset.description === (this.$refs.description?.value ?? '') &&
                    String(preset.interest_rate) === String(this.$refs.interestRate?.value ?? '') &&
                    preset.interest_type === currentInterestType &&
                    String(preset.max_term_months) === String(this.$refs.maxTermMonths?.value ?? '')
                );

                if (matchedPreset) {
                    this.selectedPreset = matchedPreset.key;
                }
            },
            updateField(refName, value) {
                const field = this.$refs[refName];

                if (! field) {
                    return;
                }

                field.value = value ?? '';
                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));
            },
            setInterestType(value) {
                const flatField = this.$refs.interestTypeFlat;
                const diminishingField = this.$refs.interestTypeDiminishing;

                if (! flatField || ! diminishingField) {
                    return;
                }

                flatField.checked = value === 'flat';
                diminishingField.checked = value === 'diminishing';

                const activeField = flatField.checked ? flatField : diminishingField;

                activeField.dispatchEvent(new Event('change', { bubbles: true }));
            },
            selectPreset(preset) {
                this.selectedPreset = preset.key;
                this.updateField('name', preset.name);
                this.updateField('description', preset.description);
                this.updateField('interestRate', preset.interest_rate);
                this.updateField('maxTermMonths', preset.max_term_months);
                this.setInterestType(preset.interest_type);
            },
        }));
    });
</script>
@endpush
