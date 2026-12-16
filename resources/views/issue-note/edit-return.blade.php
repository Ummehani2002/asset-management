@extends('layouts.app')
@section('content')
<div class="container">
    <h3>System Return Note (Draft)</h3>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('issue-note.update', $issueNote->id) }}" method="POST" autocomplete="off" id="return-note-form">
        @csrf
        @method('PUT')

        {{-- Details copied from the issue note --}}
        <div class="row">
            <div class="col-md-3">
                <label>Employee</label>
                <input type="text" class="form-control" value="{{ $issueNote->employee->name ?? $issueNote->employee->entity_name ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-3">
                <label>Department</label>
                <input type="text" class="form-control" value="{{ $issueNote->department ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-3">
                <label>Entity</label>
                <input type="text" class="form-control" value="{{ $issueNote->entity ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-3">
                <label>Location</label>
                <input type="text" class="form-control" value="{{ $issueNote->location ?? 'N/A' }}" readonly>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-4">
                <label>Serial Number (Asset)</label>
                <input type="text" class="form-control" value="{{ $issueNote->system_code ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-4">
                <label>Printer Code</label>
                <input type="text" class="form-control" value="{{ $issueNote->printer_code ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-4">
                <label>Issued Date</label>
                <input type="text" class="form-control" value="{{ $issueNote->issued_date?->format('d-m-Y') ?? 'N/A' }}" readonly>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-6">
                <label>Installed Software</label>
                <input type="text" class="form-control" value="{{ $issueNote->software_installed ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-6">
                <label>Issued Items</label>
                <input type="text" class="form-control" value="{{ implode(', ', $issueNote->items ?: ['N/A']) }}" readonly>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-4">
                <label>Return Date <span class="text-danger">*</span></label>
                <input type="date" name="return_date" class="form-control" value="{{ old('return_date', $issueNote->return_date?->format('Y-m-d')) }}" required>
            </div>

            <div class="col-md-4">
                <label>Data Backup</label>
                <select name="data_backup" class="form-control">
                    <option value="">-- Select --</option>
                    @foreach(['Yes', 'No', 'N/A'] as $option)
                        <option value="{{ $option }}" @selected(old('data_backup', $issueNote->data_backup) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label>Returned To (Employee ID - Name)</label>
                <select name="returned_by_employee_id" class="form-control employee-select" data-placeholder="Type to search...">
                    <option value="">-- Select Employee --</option>
                    @foreach ($employees as $emp)
                        <option value="{{ $emp->id }}" @selected(old('returned_by_employee_id', $issueNote->returned_by_employee_id) == $emp->id)>
                            {{ $emp->employee_id ?? $emp->id }} - {{ $emp->name ?? $emp->entity_name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        @include('issue-note._signatures', ['formId' => 'return-note-form', 'isDraftEdit' => true])

        <button type="submit" name="action" value="final" class="btn btn-primary mt-3">Final Save</button>
        <button type="submit" name="action" value="draft" class="btn btn-warning mt-3 ms-2">
            <i class="bi bi-hourglass-split me-2"></i>Save as Draft
        </button>
        <a href="{{ route('issue-note.index') }}" class="btn btn-secondary mt-3 ms-2">
            <i class="bi bi-arrow-left me-2"></i>Back
        </a>
    </form>
</div>
@endsection
