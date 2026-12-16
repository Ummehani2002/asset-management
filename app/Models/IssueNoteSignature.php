<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Base64 PNG copies of an issue note's signatures. Kept apart from
 * issue_notes so that listing notes does not load every image.
 */
class IssueNoteSignature extends Model
{
    protected $fillable = ['issue_note_id', 'user_signature', 'manager_signature'];
}
