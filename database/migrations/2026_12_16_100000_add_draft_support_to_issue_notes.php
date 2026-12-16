<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('issue_notes', 'is_draft')) {
            Schema::table('issue_notes', function (Blueprint $table) {
                $table->boolean('is_draft')->default(false)->index();
            });
        }

        // Signature images are also kept in the database, because files on the
        // server disk can be lost on redeploy while a draft waits for the manager.
        if (!Schema::hasTable('issue_note_signatures')) {
            Schema::create('issue_note_signatures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('issue_note_id')->unique()->constrained('issue_notes')->cascadeOnDelete();
                $table->longText('user_signature')->nullable();
                $table->longText('manager_signature')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_note_signatures');

        if (Schema::hasColumn('issue_notes', 'is_draft')) {
            Schema::table('issue_notes', function (Blueprint $table) {
                $table->dropIndex(['is_draft']);
                $table->dropColumn('is_draft');
            });
        }
    }
};
