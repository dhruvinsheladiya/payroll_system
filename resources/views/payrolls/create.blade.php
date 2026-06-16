@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 mb-0">Generate Payroll</h1>
                <a href="{{ route('payrolls.index') }}" class="btn btn-link">Back</a>
            </div>

            <div class="card">
                <div class="card-body">
                    <p class="text-muted">
                        Generates the monthly payroll for <strong>all active employees</strong> for the
                        selected period and queues each salary-slip PDF + email.
                    </p>
                    <form method="POST" action="{{ route('payrolls.store') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Year <span class="text-danger">*</span></label>
                                <input type="number" name="year" value="{{ old('year', $currentYear) }}"
                                       min="2000" max="2100" class="form-control @error('year') is-invalid @enderror" required>
                                @error('year') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Month <span class="text-danger">*</span></label>
                                <select name="month" class="form-select @error('month') is-invalid @enderror" required>
                                    @foreach (range(1, 12) as $m)
                                        <option value="{{ $m }}" @selected((int) old('month', $currentMonth) === $m)>
                                            {{ \Carbon\Carbon::create(null, $m, 1)->format('F') }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('month') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="form-check mt-3">
                            <input type="hidden" name="force" value="0">
                            <input type="checkbox" name="force" value="1" class="form-check-input" id="force">
                            <label class="form-check-label" for="force">
                                Force regenerate (supersede existing slips for this period)
                            </label>
                        </div>

                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Generate</button>
                            <a href="{{ route('payrolls.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
