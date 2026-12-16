<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\IssueNote;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class IssueNoteController extends Controller
{
    public function create()
    {
        try {
            $hasEmployees = Schema::hasTable('employees');
            $employees = collect([]);
            
            if ($hasEmployees) {
                try {
                    $employees = Employee::all();
                } catch (\Exception $e) {
                    Log::warning('Error loading employees for issue note create: ' . $e->getMessage());
                }
            }
            
            return view('issue-note.create', compact('employees'))
                ->with('warning', $hasEmployees ? null : 'Database tables not found. Please run migrations: php artisan migrate --force');
        } catch (\Exception $e) {
            Log::error('IssueNote create error: ' . $e->getMessage());
            $employees = collect([]);
            return view('issue-note.create', compact('employees'))
                ->with('warning', 'Unable to load form data. Please ensure migrations are run: php artisan migrate --force');
        }
    }

    public function store(Request $request)
    {
        try {
            if (!Schema::hasTable('issue_notes')) {
                Log::error('issue_notes table does not exist');
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['error' => 'Database table not found. Please run migrations: php artisan migrate --force']);
            }

            $validated = $request->validate([
                'employee_id' => 'nullable|exists:employees,id',
                'department' => 'nullable|string|max:255',
                'entity' => 'nullable|string|max:255',
                'location' => 'nullable|string|max:255',
                'system_code' => 'nullable|string|max:255',
                'printer_code' => 'nullable|string|max:255',
                'issued_date' => 'nullable|date',
                'software_installed' => 'nullable|string',
                'items' => 'nullable|array',
                'received_by_employee_id' => 'nullable|exists:employees,id',
                'received_by_user_signature' => 'nullable|string',
                'user_signature' => 'nullable|string',
                'manager_signature' => 'nullable|string',
            ]);

            $validated['items'] = $request->input('items', []);
            $validated['note_type'] = 'issue';
            
            // SAVE SIGNATURE FUNCTION
            try {
                $validated['user_signature'] = $this->saveSignature($request->user_signature);
                $validated['manager_signature'] = $this->saveSignature($request->manager_signature);
                $validated['received_by_user_signature'] = $this->saveSignature($request->received_by_user_signature);
            } catch (\Exception $e) {
                Log::warning('Error saving signatures: ' . $e->getMessage());
            }
            
            // Save employee_id if provided
            if ($request->employee_id) {
                $validated['employee_id'] = $request->employee_id;
            }

            if (!empty($validated['received_by_employee_id'])) {
                $receivedBy = Employee::find($validated['received_by_employee_id']);
                if ($receivedBy) {
                    $empCode = $receivedBy->employee_id ?: $receivedBy->id;
                    $empName = $receivedBy->name ?: $receivedBy->entity_name;
                    $validated['received_by_employee_name'] = trim($empCode . ' - ' . $empName, ' -');
                }
            }
            
            Log::info('Creating issue note with data:', array_merge($validated, ['items' => $validated['items'] ?? []]));
            
            $issueNote = IssueNote::create($validated);
            
            Log::info('Issue note created successfully. ID: ' . $issueNote->id);
            
            // Verify the note was actually saved
            $savedNote = IssueNote::find($issueNote->id);
            if (!$savedNote) {
                Log::error('Issue note was not saved to database!');
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['error' => 'Failed to save issue note. Please try again.']);
            }

            return redirect()->route('issue-note.create')
                ->with('success', 'Issue note saved successfully!')
                ->with('saved_note_id', $issueNote->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('IssueNote store database error: ' . $e->getMessage());
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Database error occurred. Please ensure migrations are run: php artisan migrate --force']);
        } catch (\Exception $e) {
            Log::error('IssueNote store error: ' . $e->getMessage());
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'An error occurred while saving the issue note. Please try again.']);
        }
    }

    private function saveSignature($signature)
    {
        if (!$signature) return null;

        $folderPath = storage_path('app/public/signatures/');

        if (!file_exists($folderPath)) {
            mkdir($folderPath, 0777, true);
        }

        $image_parts = explode(";base64,", $signature);
        $image_base64 = base64_decode($image_parts[1]);

        $fileName = 'signature_' . uniqid() . '.png';
        $filePath = $folderPath . $fileName;

        file_put_contents($filePath, $image_base64);

        return 'signatures/' . $fileName;
    }

    public function createReturn()
    {
        $employees = Employee::orderBy('name')->get();
        // Get all issue notes that don't have a return note yet
        $issueNotes = IssueNote::where('note_type', 'issue')
            ->whereDoesntHave('returnNotes')
            ->with('employee')
            ->latest('issued_date')
            ->get();
        return view('issue-note.create-return', compact('employees', 'issueNotes'));
    }

    public function storeReturn(Request $request)
    {
        try {
            if (!Schema::hasTable('issue_notes')) {
                Log::error('issue_notes table does not exist');
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['error' => 'Database table not found. Please run migrations: php artisan migrate --force']);
            }

            $isManualOldIssue = $request->input('return_source') === 'manual'
                || $request->input('issue_note_id') === 'manual'
                || ! $request->filled('issue_note_id');

            $validated = $request->validate([
                'issue_note_id' => $isManualOldIssue ? 'nullable' : 'required|exists:issue_notes,id',
                'return_date' => 'required|date',
                'data_backup' => 'nullable|string|max:255',
                'returned_by_employee_id' => 'nullable|exists:employees,id',
                'user_signature' => 'nullable|string',
                'manager_signature' => 'nullable|string',
                // Manual / issued-before-app fields (from Employee Master + asset serial)
                'employee_id' => $isManualOldIssue ? 'required|exists:employees,id' : 'nullable|exists:employees,id',
                'department' => 'nullable|string|max:255',
                'entity' => 'nullable|string|max:255',
                'location' => 'nullable|string|max:255',
                'system_code' => $isManualOldIssue ? 'required|string|max:255' : 'nullable|string|max:255',
                'printer_code' => 'nullable|string|max:255',
                'software_installed' => 'nullable|string',
                'issued_date' => 'nullable|date',
                'items' => 'nullable|array',
            ]);

            if ($isManualOldIssue) {
                $employee = Employee::findOrFail($validated['employee_id']);
                $department = $validated['department'] ?: ($employee->department_name ?? null);
                $entity = $validated['entity'] ?: ($employee->entity_name ?? null);

                // Create a backdated issue note so old (pre-app) issues can be returned
                $issueNote = IssueNote::create([
                    'employee_id' => $employee->id,
                    'department' => $department,
                    'entity' => $entity,
                    'location' => $validated['location'] ?? null,
                    'system_code' => trim((string) $validated['system_code']),
                    'printer_code' => $validated['printer_code'] ?? null,
                    'software_installed' => $validated['software_installed'] ?? null,
                    'issued_date' => $validated['issued_date'] ?? null,
                    'items' => $request->input('items', []),
                    'note_type' => 'issue',
                ]);
            } else {
                $issueNote = IssueNote::findOrFail($validated['issue_note_id']);
            }

            // Create return note with same data as issue note (employee + serial always stored)
            $returnData = [
                'employee_id' => $issueNote->employee_id,
                'department' => $issueNote->department,
                'entity' => $issueNote->entity,
                'location' => $issueNote->location,
                'system_code' => $issueNote->system_code,
                'printer_code' => $issueNote->printer_code,
                'software_installed' => $issueNote->software_installed,
                'issued_date' => $issueNote->issued_date,
                'return_date' => $validated['return_date'],
                'items' => $issueNote->items ?? $request->input('items', []),
                'data_backup' => $validated['data_backup'] ?? null,
                'received_by_employee_name' => $issueNote->received_by_employee_name,
                'received_by_employee_id' => $issueNote->received_by_employee_id,
                'received_by_user_signature' => $issueNote->received_by_user_signature,
                'returned_by_employee_id' => $validated['returned_by_employee_id'] ?? null,
                'note_type' => 'return',
                'issue_note_id' => $issueNote->id,
            ];

            if (!empty($validated['returned_by_employee_id'])) {
                $returnedBy = Employee::find($validated['returned_by_employee_id']);
                if ($returnedBy) {
                    $empCode = $returnedBy->employee_id ?: $returnedBy->id;
                    $empName = $returnedBy->name ?: $returnedBy->entity_name;
                    $returnData['returned_by_employee_name'] = trim($empCode . ' - ' . $empName, ' -');
                }
            }

            // SAVE SIGNATURE FUNCTION
            try {
                $returnData['user_signature'] = $this->saveSignature($request->user_signature);
                $returnData['manager_signature'] = $this->saveSignature($request->manager_signature);
            } catch (\Exception $e) {
                Log::warning('Error saving signatures: ' . $e->getMessage());
            }

            Log::info('Creating return note with data:', $returnData);
            
            $returnNote = IssueNote::create($returnData);
            
            Log::info('Return note created successfully. ID: ' . $returnNote->id);
            
            // Verify the note was actually saved
            $savedNote = IssueNote::find($returnNote->id);
            if (!$savedNote) {
                Log::error('Return note was not saved to database!');
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['error' => 'Failed to save return note. Please try again.']);
            }

            return redirect()->route('issue-note.create-return')
                ->with('success', 'Return note saved successfully!')
                ->with('saved_note_id', $returnNote->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('IssueNote storeReturn database error: ' . $e->getMessage());
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Database error occurred. Please ensure migrations are run: php artisan migrate --force']);
        } catch (\Exception $e) {
            Log::error('IssueNote storeReturn error: ' . $e->getMessage());
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'An error occurred while saving the return note. Please try again.']);
        }
    }

    public function getIssueNoteDetails($id)
    {
        $issueNote = IssueNote::with('employee')->findOrFail($id);

        return response()->json([
            'employee_id' => $issueNote->employee_id,
            'employee_name' => $issueNote->employee->name ?? $issueNote->employee->entity_name ?? 'N/A',
            'department' => $issueNote->department ?? 'N/A',
            'entity' => $issueNote->entity ?? 'N/A',
            'location' => $issueNote->location ?? 'N/A',
            'system_code' => $issueNote->system_code ?? '',
            'printer_code' => $issueNote->printer_code ?? '',
            'software_installed' => $issueNote->software_installed ?? '',
            'received_by_employee_name' => $issueNote->received_by_employee_name ?? '',
            'received_by_employee_id' => $issueNote->received_by_employee_id ?? null,
            'data_backup' => $issueNote->data_backup ?? '',
            'issued_date' => $issueNote->issued_date ? $issueNote->issued_date->format('Y-m-d') : '',
            'items' => $issueNote->items ?? [],
        ]);
    }

    public function getEmployeeDetails($id)
    {
        $employee = Employee::find($id);

        if (!$employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        // Same as Asset Transactions list: use latest ASSIGN, then location from transaction or from asset.
        $location = 'N/A';
        $latestTransaction = \App\Models\AssetTransaction::where('employee_id', $id)
            ->where('transaction_type', 'assign')
            ->with(['location', 'asset.location'])
            ->latest('id')
            ->first();

        $loc = null;
        if ($latestTransaction && $latestTransaction->location) {
            $loc = $latestTransaction->location;
        } elseif ($latestTransaction && $latestTransaction->asset && $latestTransaction->asset->location) {
            $loc = $latestTransaction->asset->location;
        }

        if ($loc) {
            $locName = trim($loc->location_name ?? '');
            $locEntity = trim($loc->location_entity ?? '');
            if ($locName && $locEntity) {
                $location = $locName . ' (' . $locEntity . ')';
            } elseif ($locName) {
                $location = $locName;
            } elseif ($locEntity) {
                $location = $locEntity;
            }
        }

        // If still no location, try locations table by employee's entity
        if ($location === 'N/A' && $employee->entity_name) {
            // Try case-insensitive match for entity
            $entityLocation = \App\Models\Location::whereRaw('LOWER(location_entity) = ?', [strtolower($employee->entity_name)])->first();
            if ($entityLocation) {
                $locName = trim($entityLocation->location_name ?? '');
                $locEntity = trim($entityLocation->location_entity ?? '');
                if ($locName && $locEntity) {
                    $location = $locName . ' (' . $locEntity . ')';
                } elseif ($locName) {
                    $location = $locName;
                } elseif ($locEntity) {
                    $location = $locEntity;
                }
            } else {
                // If still no location found, just show the entity name as location
                $location = $employee->entity_name . ' (No specific location)';
            }
        }

        return response()->json([
            'name' => $employee->name ?? $employee->entity_name,
            'department' => $employee->department_name ?? 'N/A',
            'department_name' => $employee->department_name ?? 'N/A',
            'entity_name' => $employee->entity_name ?? 'N/A',
            'location' => $location,
        ]);
    }

    public function index(Request $request)
    {
        try {
            if (!Schema::hasTable('issue_notes')) {
                Log::warning('issue_notes table does not exist');
                $issueNotes = collect([]);
                return view('issue-note.index', compact('issueNotes'))
                    ->with('warning', 'Database tables not found. Please run migrations: php artisan migrate --force');
            }

            $query = IssueNote::with('employee');

            // Filter by note type
            if ($request->filled('note_type')) {
                $query->where('note_type', $request->note_type);
            }

            // Search filter
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('department', 'like', "%{$search}%")
                      ->orWhere('entity', 'like', "%{$search}%")
                      ->orWhere('location', 'like', "%{$search}%")
                      ->orWhere('system_code', 'like', "%{$search}%")
                      ->orWhere('printer_code', 'like', "%{$search}%")
                      ->orWhereHas('employee', function($empQuery) use ($search) {
                          $empQuery->where('name', 'like', "%{$search}%")
                                   ->orWhere('entity_name', 'like', "%{$search}%");
                      });
                });
            }

            $issueNotes = $query->orderBy('created_at', 'desc')->get();
            
            return view('issue-note.index', compact('issueNotes'));
        } catch (\Exception $e) {
            Log::error('IssueNote index error: ' . $e->getMessage());
            $issueNotes = collect([]);
            return view('issue-note.index', compact('issueNotes'))
                ->with('warning', 'Unable to load issue notes. Please ensure migrations are run: php artisan migrate --force');
        }
    }

    public function export(Request $request)
    {
        $query = IssueNote::with('employee');

        // Filter by note type
        if ($request->filled('note_type')) {
            $query->where('note_type', $request->note_type);
        }

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('department', 'like', "%{$search}%")
                  ->orWhere('entity', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('system_code', 'like', "%{$search}%")
                  ->orWhere('printer_code', 'like', "%{$search}%")
                  ->orWhereHas('employee', function($empQuery) use ($search) {
                      $empQuery->where('name', 'like', "%{$search}%")
                               ->orWhere('entity_name', 'like', "%{$search}%");
                  });
            });
        }

        $issueNotes = $query->orderBy('created_at', 'desc')->get();
        $format = $request->get('format', 'pdf');
        $noteType = $request->get('note_type', 'all');

        if ($format === 'excel' || $format === 'csv') {
            return $this->exportExcel($issueNotes, $noteType);
        } else {
            return $this->exportPdf($issueNotes, $noteType);
        }
    }

    private function exportPdf($issueNotes, $noteType)
    {
        $pdf = \PDF::loadView('issue-note.export-pdf', compact('issueNotes', 'noteType'))
            ->setPaper('a4', 'portrait');
        return $pdf->download('issue-notes-' . ($noteType !== 'all' ? $noteType : 'all') . '-' . date('Y-m-d') . '.pdf');
    }

    private function exportExcel($issueNotes, $noteType)
    {
        $filename = 'issue-notes-' . ($noteType !== 'all' ? $noteType : 'all') . '-' . date('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($issueNotes) {
            $file = fopen('php://output', 'w');
            
            // Headers
            fputcsv($file, [
                '#', 'Type', 'Employee', 'Department', 'Entity', 'Location', 
                'Serial Number', 'Printer Code', 'Issued Date', 'Return Date', 
                'Items', 'Software Installed', 'Received By Employee Name',
                'Returned To Employee Name', 'Data Backup'
            ]);

            // Data
            foreach ($issueNotes as $index => $note) {
                $items = is_array($note->items) ? implode(', ', $note->items) : ($note->items ?? 'N/A');
                
                fputcsv($file, [
                    $index + 1,
                    ucfirst($note->note_type ?? 'N/A'),
                    $note->employee->name ?? $note->employee->entity_name ?? 'N/A',
                    $note->department ?? 'N/A',
                    $note->entity ?? 'N/A',
                    $note->location ?? 'N/A',
                    $note->system_code ?? 'N/A',
                    $note->printer_code ?? 'N/A',
                    $note->issued_date ? $note->issued_date->format('Y-m-d') : 'N/A',
                    $note->return_date ? $note->return_date->format('Y-m-d') : 'N/A',
                    $items,
                    $note->software_installed ?? 'N/A',
                    $note->received_by_employee_name ?? 'N/A',
                    $note->returned_by_employee_name ?? 'N/A',
                    $note->data_backup ?? 'N/A',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function downloadForm($id)
    {
        $issueNote = IssueNote::with('employee')->findOrFail($id);
        // Embed signatures as base64 (DomPDF needs no whitespace in data URI)
        $userSigBase64 = null;
        $managerSigBase64 = null;
        $receivedBySigBase64 = null;
        $returnedBySigBase64 = null;
        if ($issueNote->user_signature) {
            $p = storage_path('app/public/' . $issueNote->user_signature);
            if (file_exists($p)) {
                $raw = base64_encode(file_get_contents($p));
                $userSigBase64 = preg_replace('/\s+/', '', $raw);
            }
        }
        if ($issueNote->manager_signature) {
            $p = storage_path('app/public/' . $issueNote->manager_signature);
            if (file_exists($p)) {
                $raw = base64_encode(file_get_contents($p));
                $managerSigBase64 = preg_replace('/\s+/', '', $raw);
            }
        }
        if ($issueNote->received_by_user_signature) {
            $p = storage_path('app/public/' . $issueNote->received_by_user_signature);
            if (file_exists($p)) {
                $raw = base64_encode(file_get_contents($p));
                $receivedBySigBase64 = preg_replace('/\s+/', '', $raw);
            }
        }
        if ($issueNote->returned_by_user_signature) {
            $p = storage_path('app/public/' . $issueNote->returned_by_user_signature);
            if (file_exists($p)) {
                $raw = base64_encode(file_get_contents($p));
                $returnedBySigBase64 = preg_replace('/\s+/', '', $raw);
            }
        }
        $footerNote = 'This is auto-generated. Do not reply.';
        $pdf = \PDF::loadView('issue-note.download-form', compact('issueNote', 'userSigBase64', 'managerSigBase64', 'receivedBySigBase64', 'returnedBySigBase64', 'footerNote'));
        return $pdf->download('issue-note-' . $issueNote->id . '-' . date('Y-m-d') . '.pdf');
    }
}
