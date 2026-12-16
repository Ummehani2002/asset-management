@extends('layouts.app')
@section('content')
<div class="container">
    <h3>System Return Note</h3>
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

    <form action="{{ route('issue-note.store-return') }}" method="POST" autocomplete="off" id="return-note-form">
        @csrf
        <input type="hidden" name="return_source" id="return_source" value="system">

        <div class="row mb-3">
            <div class="col-md-6">
                <label>Return From <span class="text-danger">*</span></label>
                <select name="issue_note_id" id="issue_note_id" class="form-control" required>
                    <option value="">-- Select Issue Note --</option>
                    <option value="manual">Issued before this app (enter details manually)</option>
                    @foreach ($issueNotes as $note)
                        <option value="{{ $note->id }}">
                            {{ $note->employee->name ?? $note->employee->entity_name ?? 'N/A' }} -
                            {{ $note->system_code ?? 'N/A' }} -
                            {{ $note->issued_date ? $note->issued_date->format('Y-m-d') : 'N/A' }}
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">Choose a system issue note, or “Issued before this app” for older issues.</small>
            </div>

            <div class="col-md-6">
                <label>Return Date <span class="text-danger">*</span></label>
                <input type="date" name="return_date" id="return_date" class="form-control" required>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <label>Employee <span id="employee_required_mark" class="text-danger d-none">*</span></label>
                <div id="employee_name_readonly_wrap">
                    <input type="text" id="employee_name" class="form-control" readonly>
                </div>
                <div id="employee_id_manual_wrap" style="display: none;">
                    @if($employees->isEmpty())
                        <input type="hidden" name="employee_id" value="">
                        <div class="form-control bg-light text-muted">No employees in Employee Master. <a href="{{ route('employees.index') }}">Add employees</a> first.</div>
                    @else
                        <select name="employee_id" id="employee_id" class="form-control employee-select" data-placeholder="Search Employee Master...">
                            <option value="">-- Select from Employee Master --</option>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}"
                                    data-department="{{ $emp->department_name ?? '' }}"
                                    data-entity="{{ $emp->entity_name ?? '' }}">
                                    {{ $emp->employee_id ?? $emp->id }} - {{ $emp->name ?? $emp->entity_name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            <div class="col-md-3">
                <label>Department</label>
                <input type="text" id="department" name="department" class="form-control" readonly>
            </div>

            <div class="col-md-3">
                <label>Entity</label>
                <input type="text" id="entity" name="entity" class="form-control" readonly>
            </div>

            <div class="col-md-3">
                <label>Location</label>
                <input type="text" id="location" name="location" class="form-control" readonly>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-4">
                <label>Serial Number (Asset) <span id="serial_required_mark" class="text-danger d-none">*</span></label>
                <div class="position-relative">
                    <input type="text" id="system_code" name="system_code" class="form-control" readonly
                           placeholder="Type to search asset serial..." autocomplete="off">
                    <div id="serial-dropdown" class="list-group position-absolute w-100 shadow" style="z-index: 1050; display: none; max-height: 200px; overflow-y: auto;"></div>
                </div>
                <small class="text-muted" id="serial_hint" style="display: none;">Select from Asset Master by typing serial number</small>
            </div>

            <div class="col-md-4">
                <label>Printer Code</label>
                <input type="text" id="printer_code" name="printer_code" class="form-control" readonly>
            </div>

            <div class="col-md-4">
                <label>Issued Date</label>
                <input type="date" id="issued_date" name="issued_date" class="form-control" readonly>
            </div>
        </div>

        <div class="mt-3">
            <label>Installed Software</label>
            <input type="text" id="software_installed" name="software_installed" class="form-control" readonly>
        </div>

        <div class="row mt-3">
            <div class="col-md-6">
                <label>Data Backup</label>
                <select name="data_backup" id="data_backup" class="form-control">
                    <option value="">-- Select --</option>
                    <option value="Yes">Yes</option>
                    <option value="No">No</option>
                    <option value="N/A">N/A</option>
                </select>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-6">
                <label>Returned To (Employee ID - Name)</label>
                @if($employees->isEmpty())
                    <input type="hidden" name="returned_by_employee_id" value="">
                    <div class="form-control bg-light text-muted">No employees available</div>
                @else
                    <select name="returned_by_employee_id" class="form-control employee-select" data-placeholder="Type to search...">
                        <option value="">-- Select Employee --</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}">
                                {{ $emp->employee_id ?? $emp->id }} - {{ $emp->name ?? $emp->entity_name }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>
        </div>

        <div class="mt-3">
            <label>Issued Items</label><br>
            <div id="items-container">
                <!-- Items will be populated here -->
            </div>
        </div>

        @include('issue-note._signatures', ['formId' => 'return-note-form', 'isDraftEdit' => false])

<button type="submit" name="action" value="final" class="btn btn-primary mt-3">Save Return Note</button>
<button type="submit" name="action" value="draft" class="btn btn-warning mt-3 ms-2">
    <i class="bi bi-hourglass-split me-2"></i>Save as Draft
</button>
<button type="button" class="btn btn-secondary mt-3 ms-2" onclick="resetForm(this)">
    <i class="bi bi-x-circle me-2"></i>Cancel
</button>
<div><small class="text-muted">IT Manager not available? Use "Save as Draft" and add the manager's signature later.</small></div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const allItems = ['CD Drive', 'DVD RW', 'Keyboard/Mouse', 'Mouse', 'Monitor', 'Modem/Adapters', 'FDD', 'Printer', 'Power Cables', 'Scanner', 'Driver Softwares', 'Others'];
    const issueNoteSelect = document.getElementById('issue_note_id');
    const returnSource = document.getElementById('return_source');
    const employeeNameWrap = document.getElementById('employee_name_readonly_wrap');
    const employeeManualWrap = document.getElementById('employee_id_manual_wrap');
    const employeeSelect = document.getElementById('employee_id');

    function setManualMode(manual) {
        returnSource.value = manual ? 'manual' : 'system';
        const fields = ['department', 'entity', 'location', 'system_code', 'printer_code', 'software_installed', 'issued_date'];
        fields.forEach(function(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.readOnly = !manual;
            if (id === 'system_code') {
                el.required = !!manual;
            }
        });
        employeeNameWrap.style.display = manual ? 'none' : '';
        employeeManualWrap.style.display = manual ? '' : 'none';
        document.getElementById('employee_required_mark').classList.toggle('d-none', !manual);
        document.getElementById('serial_required_mark').classList.toggle('d-none', !manual);
        document.getElementById('serial_hint').style.display = manual ? '' : 'none';
        if (employeeSelect) {
            employeeSelect.required = !!manual;
        }
        if (manual) {
            renderItems([], false);
            // Location editable for old returns; dept/entity filled from Employee Master
            document.getElementById('location').readOnly = false;
            document.getElementById('department').readOnly = true;
            document.getElementById('entity').readOnly = true;
        }
    }

    function renderItems(selected, disabled) {
        const itemsContainer = document.getElementById('items-container');
        let html = '';
        allItems.forEach(function(item) {
            const checked = selected && selected.includes(item) ? 'checked' : '';
            const disabledAttr = disabled ? 'disabled' : '';
            const nameAttr = disabled ? '' : 'name="items[]"';
            html += `<label class="me-3"><input type="checkbox" value="${item}" ${nameAttr} ${checked} ${disabledAttr}> ${item}</label>`;
        });
        itemsContainer.innerHTML = html;
    }

    function clearFields() {
        document.getElementById('employee_name').value = '';
        document.getElementById('department').value = '';
        document.getElementById('entity').value = '';
        document.getElementById('location').value = '';
        document.getElementById('system_code').value = '';
        document.getElementById('printer_code').value = '';
        document.getElementById('software_installed').value = '';
        document.getElementById('data_backup').value = '';
        document.getElementById('issued_date').value = '';
        document.getElementById('items-container').innerHTML = '';
        if (employeeSelect && employeeSelect.tomselect) {
            employeeSelect.tomselect.clear();
        } else if (employeeSelect) {
            employeeSelect.value = '';
        }
    }

    issueNoteSelect.addEventListener('change', function() {
        const issueNoteId = this.value;

        if (issueNoteId === 'manual') {
            clearFields();
            setManualMode(true);
            return;
        }

        setManualMode(false);

        if (issueNoteId) {
            fetch(`/issue-note/${issueNoteId}/details`)
                .then(res => res.json())
                .then(data => {
                    document.getElementById('employee_name').value = data.employee_name || 'N/A';
                    document.getElementById('department').value = data.department || 'N/A';
                    document.getElementById('entity').value = data.entity || 'N/A';
                    document.getElementById('location').value = data.location || 'N/A';
                    document.getElementById('system_code').value = data.system_code || '';
                    document.getElementById('printer_code').value = data.printer_code || '';
                    document.getElementById('software_installed').value = data.software_installed || '';
                    document.getElementById('data_backup').value = data.data_backup || '';
                    document.getElementById('issued_date').value = data.issued_date || '';
                    renderItems(data.items || [], true);
                })
                .catch(error => {
                    console.error('Error fetching issue note details:', error);
                });
        } else {
            clearFields();
        }
    });

    function fillEmployeeDetails(employeeId) {
        if (!employeeId) {
            document.getElementById('department').value = '';
            document.getElementById('entity').value = '';
            document.getElementById('location').value = '';
            return;
        }
        fetch(`/employee/${employeeId}/details`)
            .then(res => res.json())
            .then(data => {
                document.getElementById('department').value = data.department || data.department_name || '';
                document.getElementById('entity').value = data.entity_name || data.entity || '';
                document.getElementById('location').value = data.location || '';
            })
            .catch(function() {
                const opt = employeeSelect && employeeSelect.options[employeeSelect.selectedIndex];
                if (opt) {
                    document.getElementById('department').value = opt.dataset.department || '';
                    document.getElementById('entity').value = opt.dataset.entity || '';
                }
            });
    }

    if (employeeSelect) {
        employeeSelect.addEventListener('change', function() {
            fillEmployeeDetails(this.value);
        });
    }

    // Serial number autocomplete from Asset Master (manual mode)
    const systemCodeInput = document.getElementById('system_code');
    const serialDropdown = document.getElementById('serial-dropdown');
    let serialFetchTimer;
    systemCodeInput.addEventListener('input', function() {
        if (returnSource.value !== 'manual') return;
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

    document.getElementById("return-note-form").addEventListener("submit", function(e) {
        // Don't send issue_note_id=manual to exists:rule path — controller handles via return_source
        if (issueNoteSelect.value === 'manual') {
            issueNoteSelect.removeAttribute('required');
            // keep value for UI; controller uses return_source=manual
        }
    });

});
</script>
@endsection
