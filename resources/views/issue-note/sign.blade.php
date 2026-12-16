@extends('layouts.app')
@section('content')
<div class="container">
    <h3>Add Signature - {{ $issueNote->note_type === 'return' ? 'Return Note' : 'Issue Note' }}</h3>
    <p class="text-muted">Only missing signatures can be added. The other details are locked.</p>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('issue-note.store-signatures', $issueNote->id) }}" method="POST" autocomplete="off" id="sign-note-form">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-md-4">
                <label>Employee</label>
                <input type="text" class="form-control" value="{{ $issueNote->employee->name ?? $issueNote->employee->entity_name ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-4">
                <label>Department</label>
                <input type="text" class="form-control" value="{{ $issueNote->department ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-4">
                <label>Entity</label>
                <input type="text" class="form-control" value="{{ $issueNote->entity ?? 'N/A' }}" readonly>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-4">
                <label>Serial Number (Asset)</label>
                <input type="text" class="form-control" value="{{ $issueNote->system_code ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-4">
                <label>Issued Date</label>
                <input type="text" class="form-control" value="{{ $issueNote->issued_date?->format('d-m-Y') ?? 'N/A' }}" readonly>
            </div>
            <div class="col-md-4">
                <label>Return Date</label>
                <input type="text" class="form-control" value="{{ $issueNote->return_date?->format('d-m-Y') ?? 'N/A' }}" readonly>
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

        @include('issue-note._signatures', ['formId' => 'sign-note-form', 'isDraftEdit' => false, 'signOnly' => true])

        <button type="submit" class="btn btn-primary mt-3">Save Signature</button>
        <a href="{{ route('issue-note.index') }}" class="btn btn-secondary mt-3 ms-2">
            <i class="bi bi-arrow-left me-2"></i>Back
        </a>
    </form>
</div>
@endsection
