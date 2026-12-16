<!DOCTYPE html>
<html>
<head>
    <title>Issue Notes Report - {{ ucfirst($noteType !== 'all' ? $noteType : 'All') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table.note { width: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 20px; page-break-inside: avoid; }
        .note th, .note td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; vertical-align: top; word-wrap: break-word; }
        .note th { width: 30%; background-color: #f2f2f2; color: #1F2A44; }
        .note td.note-title { background-color: #1F2A44; color: white; font-weight: bold; }
        .signature { height: 60px; }
        h2 { color: #333; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 10px; }
        .badge-issue { background-color: #0d6efd; color: white; }
        .badge-return { background-color: #198754; color: white; }
    </style>
</head>
<body>
    <h2>Issue Notes & Return Notes Report</h2>
    <p><strong>Type:</strong> {{ ucfirst($noteType !== 'all' ? $noteType : 'All Notes') }}</p>
    <p>Generated on: {{ date('Y-m-d H:i:s') }}</p>
    <p><strong>Total Notes:</strong> {{ count($issueNotes) }}</p>
    
    @foreach($issueNotes as $index => $note)
        <table class="note">
            <tr>
                <td class="note-title" colspan="2">
                    #{{ $index + 1 }}
                    @if($note->note_type == 'return')
                        <span class="badge badge-return">Return</span>
                    @else
                        <span class="badge badge-issue">Issue</span>
                    @endif
                    @if($note->is_draft)
                        (Draft)
                    @endif
                </td>
            </tr>
            <tr>
                <th>Employee</th>
                <td>{{ $note->employee->name ?? $note->employee->entity_name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Department</th>
                <td>{{ $note->department ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Entity</th>
                <td>{{ $note->entity ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Location</th>
                <td>{{ $note->location ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Serial Number</th>
                <td>{{ $note->system_code ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Printer Code</th>
                <td>{{ $note->printer_code ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Issued Date</th>
                <td>{{ $note->issued_date ? $note->issued_date->format('Y-m-d') : 'N/A' }}</td>
            </tr>
            <tr>
                <th>Return Date</th>
                <td>{{ $note->return_date ? $note->return_date->format('Y-m-d') : 'N/A' }}</td>
            </tr>
            <tr>
                <th>Items</th>
                <td>
                    @if(is_array($note->items) && count($note->items) > 0)
                        {{ implode(', ', $note->items) }}
                    @else
                        N/A
                    @endif
                </td>
            </tr>
            <tr>
                <th>Software Installed</th>
                <td>{{ $note->software_installed ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Received By</th>
                <td>{{ $note->received_by_employee_name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Returned To</th>
                <td>{{ $note->returned_by_employee_name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Data Backup</th>
                <td>{{ $note->data_backup ?? 'N/A' }}</td>
            </tr>
            @foreach(['user_signature' => 'User Signature', 'manager_signature' => 'IT Manager Signature'] as $field => $label)
                @php $signature = $note->signatureBase64($field); @endphp
                <tr>
                    <th>{{ $label }}</th>
                    <td>
                        @if($signature)
                            <img src="data:image/png;base64,{{ $signature }}" class="signature" alt="{{ $label }}">
                        @else
                            Not signed
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @endforeach
    <p style="margin-top: 25px; padding-top: 15px; border-top: 1px solid #ddd; font-size: 11px; color: #666; text-align: center;">
        This is generated from the system. Do not reply.
    </p>
</body>
</html>

