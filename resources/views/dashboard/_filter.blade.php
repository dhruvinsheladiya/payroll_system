<form method="GET" action="{{ route('dashboard') }}" class="row g-2 mb-4 align-items-end">
    <div class="col-auto">
        <label class="form-label small mb-0">Period</label>
        <select name="range" class="form-select" onchange="this.form.submit()">
            @foreach (['today' => 'Today', 'week' => 'This Week', 'month' => 'This Month', 'year' => 'This Year', 'custom' => 'Custom'] as $key => $label)
                <option value="{{ $key }}" @selected($range->key === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto">
        <label class="form-label small mb-0">From</label>
        <input type="date" name="from" value="{{ request('from') }}" class="form-control">
    </div>
    <div class="col-auto">
        <label class="form-label small mb-0">To</label>
        <input type="date" name="to" value="{{ request('to') }}" class="form-control">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-secondary">Apply</button>
    </div>
    <div class="col-auto ms-auto text-muted small">
        {{ $range->label }}: {{ $range->start->format('d M Y') }} – {{ $range->end->format('d M Y') }}
    </div>
</form>
