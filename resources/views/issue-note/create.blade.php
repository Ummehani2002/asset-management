@extends('layouts.app')
@section('content')
@php
    $note = $issueNote ?? null; // set when a draft is reopened
    $checkedItems = (array) old('items', $note->items ?? []);
@endphp
<div class="container">
    <h3>System Issue Note{{ $note ? ' (Draft)' : '' }}</h3>
    {{-- Success Message --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
            @if(session('saved_note_id'))
                <a href="{{ route('issue-note.download-form', session('saved_note_id')) }}" class="btn btn-sm btn-outline-light ms-3">
                    <i class="bi bi-download me-1"></i>Download Form (PDF)
                </a>
            @endif
        </div>
    @endif

    {{-- Error Message --}}
    @if($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $note ? route('issue-note.update', $note->id) : route('issue-note.store') }}" method="POST" autocomplete="off" id="issue-note-form">
        @csrf
        @if($note)
            @method('PUT')
        @endif

        <div class="row">
            <div class="col-md-3">
                <label>Employee Name</label>
                @if($employees->isEmpty())
                    <div class="alert alert-warning py-2 mb-0 small">No employees in the system. <a href="{{ route('employees.index') }}">Add employees</a> or <a href="{{ route('employees.import') }}">import from Excel</a> first.</div>
                    <input type="hidden" name="employee_id" value="">
                @else
                    <select name="employee_id" id="employee_id" class="form-control employee-select" data-placeholder="Type to search...">
                        <option value="">-- Select Employee --</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" @selected(old('employee_id', $note->employee_id ?? null) == $emp->id)>{{ $emp->name ?? $emp->entity_name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="col-md-3">
                <label>Department</label>
                <input type="text" id="department" name="department" class="form-control" value="{{ old('department', $note->department ?? '') }}" readonly>
            </div>

            <div class="col-md-3">
                <label>Entity</label>
                <input type="text" id="entity" name="entity" class="form-control" value="{{ old('entity', $note->entity ?? '') }}" readonly>
            </div>

            <div class="col-md-3">
                <label>Location</label>
                <input type="text" id="location" name="location" class="form-control" value="{{ old('location', $note->location ?? '') }}" readonly>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-4">
                <label>Serial Number (Asset)</label>
                <div class="position-relative">
                    <input type="text" name="system_code" id="system_code" class="form-control" placeholder="Type to search asset serial..." value="{{ old('system_code', $note->system_code ?? '') }}"
                           autocomplete="off">
                    <div id="serial-dropdown" class="list-group position-absolute w-100 shadow" style="z-index: 1050; display: none; max-height: 200px; overflow-y: auto;"></div>
                </div>
                <small class="text-muted">Select from assets by typing serial number</small>
            </div>

            <div class="col-md-4">
                <label>Printer Code</label>
                <input type="text" name="printer_code" class="form-control" value="{{ old('printer_code', $note->printer_code ?? '') }}">
            </div>

            <div class="col-md-4">
                <label>Issued Date</label>
                <input type="date" name="issued_date" class="form-control" value="{{ old('issued_date', $note?->issued_date?->format('Y-m-d')) }}">
            </div>
        </div>

        <div class="mt-3">
            <label>Installed Software</label>
            <input type="text" name="software_installed" class="form-control" value="{{ old('software_installed', $note->software_installed ?? '') }}">
        </div>

        <div class="row mt-3">
            <div class="col-md-6">
                <label>Received By (Employee ID - Name)</label>
                @if($employees->isEmpty())
                    <input type="hidden" name="received_by_employee_id" value="">
                    <div class="form-control bg-light text-muted">No employees available</div>
                @else
                    <select name="received_by_employee_id" class="form-control employee-select" data-placeholder="Type to search...">
                        <option value="">-- Select Employee --</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" @selected(old('received_by_employee_id', $note->received_by_employee_id ?? null) == $emp->id)>
                                {{ $emp->employee_id ?? $emp->id }} - {{ $emp->name ?? $emp->entity_name }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>
        </div>

        <div class="mt-3">
            <label>Issued Items</label><br>
            <label><input type="checkbox" name="items[]" value="CD Drive" @checked(in_array('CD Drive', $checkedItems))> CD Drive</label>
            <label><input type="checkbox" name="items[]" value="DVD RW" @checked(in_array('DVD RW', $checkedItems))> DVD RW</label>
            <label><input type="checkbox" name="items[]" value="Keyboard/Mouse" @checked(in_array('Keyboard/Mouse', $checkedItems))> Keyboard / Mouse</label>
            <label><input type="checkbox" name="items[]" value="Mouse" @checked(in_array('Mouse', $checkedItems))> Mouse Only</label>
            <label><input type="checkbox" name="items[]" value="Monitor" @checked(in_array('Monitor', $checkedItems))> Monitor</label>
            <label><input type="checkbox" name="items[]" value="Modem/Adapters" @checked(in_array('Modem/Adapters', $checkedItems))> Modem/Adapters</label>
            <label><input type="checkbox" name="items[]" value="FDD" @checked(in_array('FDD', $checkedItems))> FDD</label>
            <label><input type="checkbox" name="items[]" value="Printer" @checked(in_array('Printer', $checkedItems))> Printer</label>
            <label><input type="checkbox" name="items[]" value="Power Cables" @checked(in_array('Power Cables', $checkedItems))> Power Cables</label>
            <label><input type="checkbox" name="items[]" value="Scanner" @checked(in_array('Scanner', $checkedItems))> Scanner</label>
            <label><input type="checkbox" name="items[]" value="Driver Softwares" @checked(in_array('Driver Softwares', $checkedItems))> Driver Softwares</label>
            <label><input type="checkbox" name="items[]" value="Others" @checked(in_array('Others', $checkedItems))> Others</label>
        </div>

        @include('issue-note._signatures', ['formId' => 'issue-note-form', 'isDraftEdit' => (bool) $note])

<button type="submit" name="action" value="final" class="btn btn-primary mt-3">{{ $note ? 'Final Save' : 'Save Issue Note' }}</button>
<button type="submit" name="action" value="draft" class="btn btn-warning mt-3 ms-2">
    <i class="bi bi-hourglass-split me-2"></i>Save as Draft
</button>
@if($note)
    <a href="{{ route('issue-note.index') }}" class="btn btn-secondary mt-3 ms-2">
        <i class="bi bi-arrow-left me-2"></i>Back
    </a>
@else
    <button type="button" class="btn btn-secondary mt-3 ms-2" onclick="resetForm(this)">
        <i class="bi bi-x-circle me-2"></i>Cancel
    </button>
@endif
<div><small class="text-muted">IT Manager not available? Use "Save as Draft" and add the manager's signature later.</small></div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // Load employee details
    const employeeSelect = document.getElementById('employee_id');
    employeeSelect.addEventListener('change', function() {
        const employeeId = this.value;

        if (employeeId) {
            fetch(`/employee/${employeeId}/details`)
                .then(res => res.json())
                .then(data => {
                    document.getElementById('department').value = data.department || data.department_name || 'N/A';
                    document.getElementById('entity').value = data.entity_name || 'N/A';
                    document.getElementById('location').value = data.location || 'N/A';
                })
                .catch(error => {
                    console.error('Error fetching employee details:', error);
                });
        } else {
            document.getElementById('department').value = '';
            document.getElementById('entity').value = '';
            document.getElementById('location').value = '';
        }
    });

    // Serial number (asset) autocomplete
    const systemCodeInput = document.getElementById('system_code');
    const serialDropdown = document.getElementById('serial-dropdown');
    let serialFetchTimer;
    systemCodeInput.addEventListener('input', function() {
        const q = this.value.trim();
        clearTimeout(serialFetchTimer);
        serialDropdown.style.display = 'none';
        serialDropdown.innerHTML = '';
        if (q.length < 2) return;
        serialFetchTimer = setTimeout(function() {
            fetch('{{ url("assets/autocomplete-serial") }}?term=' + encodeURIComponent(q))
                .then(function(res) { return res.json(); })
                .then(function(arr) {
                    serialDropdown.innerHTML = '';
                    if (arr && arr.length) {
                        arr.forEach(function(serial) {
                            const a = document.createElement('a');
                            a.href = '#';
                            a.className = 'list-group-item list-group-item-action';
                            a.textContent = serial;
                            a.addEventListener('click', function(e) {
                                e.preventDefault();
                                systemCodeInput.value = serial;
                                serialDropdown.style.display = 'none';
                            });
                            serialDropdown.appendChild(a);
                        });
                        serialDropdown.style.display = 'block';
                    }
                })
                .catch(function() {});
        }, 200);
    });
    systemCodeInput.addEventListener('blur', function() {
        setTimeout(function() { serialDropdown.style.display = 'none'; }, 150);
    });

});
</script>
@endsection
