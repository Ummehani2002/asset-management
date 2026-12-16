<?php

use App\Models\IssueNote;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Removes one issue note that was created only for testing (serial 9RKG8S3, 2026-12-16, mouse only).
 * Deletes nothing unless exactly one note matches and it has no return note.
 */
return new class extends Migration
{
    public function up(): void
    {
        $matches = IssueNote::where('note_type', 'issue')
            ->where('system_code', '9RKG8S3')
            ->whereDate('issued_date', '2026-12-16')
            ->where('received_by_employee_name', 'like', '22010 - %')
            ->whereDoesntHave('returnNotes')
            ->get()
            ->filter(fn (IssueNote $note) => $note->items === ['Mouse']);

        if ($matches->count() !== 1) {
            Log::warning('Test issue note 9RKG8S3 not deleted: expected 1 match, found ' . $matches->count());

            return;
        }

        $note = $matches->first();
        $note->delete();
        Log::info('Deleted test issue note. ID: ' . $note->id);
    }

    public function down(): void
    {
        // The deleted test note is not restored
    }
};
