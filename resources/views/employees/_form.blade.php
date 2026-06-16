@php
    $employee = $employee ?? null;
    $grouped = $designations->groupBy(fn ($d) => $d->department?->name ?? 'General');
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Full Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $employee?->user?->name) }}" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email', $employee?->user?->email) }}" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
               value="{{ old('phone', $employee?->phone) }}">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Date of Joining <span class="text-danger">*</span></label>
        <input type="date" name="date_of_joining" class="form-control @error('date_of_joining') is-invalid @enderror"
               value="{{ old('date_of_joining', $employee?->date_of_joining?->format('Y-m-d')) }}" required>
        @error('date_of_joining') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Department <span class="text-danger">*</span></label>
        <select name="department_id" class="form-select @error('department_id') is-invalid @enderror" required>
            <option value="">Select department</option>
            @foreach ($departments as $dept)
                <option value="{{ $dept->id }}" @selected((string) old('department_id', $employee?->department_id) === (string) $dept->id)>
                    {{ $dept->name }}
                </option>
            @endforeach
        </select>
        @error('department_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Designation <span class="text-danger">*</span></label>
        <select name="designation_id" class="form-select @error('designation_id') is-invalid @enderror" required>
            <option value="">Select designation</option>
            @foreach ($grouped as $deptName => $items)
                <optgroup label="{{ $deptName }}">
                    @foreach ($items as $d)
                        <option value="{{ $d->id }}" @selected((string) old('designation_id', $employee?->designation_id) === (string) $d->id)>
                            {{ $d->title }}
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        @error('designation_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Designation must belong to the selected department.</div>
    </div>

    <div class="col-md-6">
        <label class="form-label">Employment Type <span class="text-danger">*</span></label>
        <select name="employment_type" class="form-select @error('employment_type') is-invalid @enderror" required>
            @foreach (App\Enums\EmploymentType::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('employment_type', $employee?->employment_type?->value) === $type->value)>
                    {{ $type->label() }}
                </option>
            @endforeach
        </select>
        @error('employment_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Basic Salary (₹) <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0.01" name="basic_salary"
               class="form-control @error('basic_salary') is-invalid @enderror"
               value="{{ old('basic_salary', $employee?->basic_salary) }}" required>
        @error('basic_salary') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <div class="form-check">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active"
                   @checked(old('is_active', $employee?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
    </div>
</div>
