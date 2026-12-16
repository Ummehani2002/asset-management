<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IssueNote extends Model
{
    use HasFactory;

  protected $fillable = [
    'employee_id',
    'department',
    'entity',
    'location',
    'system_code',
    'printer_code',
    'software_installed',
    'issued_date',
    'return_date',
    'note_type',
    'items',
    'user_signature',
    'manager_signature',
    'received_by_employee_name',
    'received_by_employee_id',
    'received_by_user_signature',
    'returned_by_employee_name',
    'returned_by_employee_id',
    'returned_by_user_signature',
    'data_backup',
    'is_draft',
    'issue_note_id', // Reference to original issue note
];

    protected $casts = [
        'items' => 'array',
        'issued_date' => 'date',
        'return_date' => 'date',
        'is_draft' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function signatureData()
    {
        return $this->hasOne(IssueNoteSignature::class);
    }

    /**
     * Base64 PNG of a signature ('user_signature' or 'manager_signature'), or null if not signed.
     */
    public function signatureBase64(string $field): ?string
    {
        if ($this->signatureData?->$field) {
            return $this->signatureData->$field;
        }

        $path = $this->$field ? storage_path('app/public/' . $this->$field) : null;

        return $path && is_file($path) ? base64_encode(file_get_contents($path)) : null;
    }

    /**
     * Adds flags for which signatures are stored, without loading the images.
     */
    public function scopeWithSignatureFlags($query)
    {
        return $query->withExists([
            'signatureData as user_signature_stored' => fn ($q) => $q->whereNotNull('user_signature'),
            'signatureData as manager_signature_stored' => fn ($q) => $q->whereNotNull('manager_signature'),
        ]);
    }

    /**
     * For lists loaded with withSignatureFlags().
     */
    public function isMissingSignature(): bool
    {
        foreach (['user_signature', 'manager_signature'] as $field) {
            $onDisk = $this->$field && is_file(storage_path('app/public/' . $this->$field));
            if (!$this->{$field . '_stored'} && !$onDisk) {
                return true;
            }
        }

        return false;
    }

    public function originalIssueNote()
    {
        return $this->belongsTo(IssueNote::class, 'issue_note_id');
    }

    public function returnNotes()
    {
        return $this->hasMany(IssueNote::class, 'issue_note_id');
    }

    public function receivedByEmployee()
    {
        return $this->belongsTo(Employee::class, 'received_by_employee_id');
    }

    public function returnedByEmployee()
    {
        return $this->belongsTo(Employee::class, 'returned_by_employee_id');
    }
}
