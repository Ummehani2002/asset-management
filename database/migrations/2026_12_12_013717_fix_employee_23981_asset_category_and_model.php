<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One-time data fix: employee 23981 asset DST00229 / UD-ARC-DXB-007
     * Category -> Workstation, Model Number -> Assemble PC
     */
    public function up(): void
    {
        if (! Schema::hasTable('assets') || ! Schema::hasTable('asset_categories')) {
            return;
        }

        $workstationId = DB::table('asset_categories')
            ->whereRaw('LOWER(TRIM(category_name)) = ?', ['workstation'])
            ->value('id');

        if (! $workstationId) {
            $workstationId = DB::table('asset_categories')
                ->where('category_name', 'like', '%Workstation%')
                ->value('id');
        }

        if (! $workstationId) {
            throw new RuntimeException('Workstation category not found. Create it in Asset Categories first.');
        }

        $employeeId = null;
        if (Schema::hasTable('employees')) {
            $employeeId = DB::table('employees')->where('employee_id', '23981')->value('id');
        }

        $query = DB::table('assets')
            ->where(function ($q) {
                $q->where('asset_id', 'DST00229')
                    ->orWhere('serial_number', 'UD-ARC-DXB-007');
            });

        // Prefer the asset currently/previously assigned to this employee when possible
        if ($employeeId && Schema::hasTable('asset_transactions')) {
            $assetPk = DB::table('asset_transactions')
                ->where('employee_id', $employeeId)
                ->where(function ($q) {
                    $q->where('id', 1157)
                        ->orWhereIn('asset_id', function ($sub) {
                            $sub->select('id')
                                ->from('assets')
                                ->where(function ($a) {
                                    $a->where('asset_id', 'DST00229')
                                        ->orWhere('serial_number', 'UD-ARC-DXB-007');
                                });
                        });
                })
                ->orderByDesc('id')
                ->value('asset_id');

            if ($assetPk) {
                $query = DB::table('assets')->where('id', $assetPk);
            }
        }

        $updated = $query->update([
            'asset_category_id' => $workstationId,
            'model_number' => 'Assemble PC',
            'updated_at' => now(),
        ]);

        if ($updated < 1) {
            // Soft fail: asset may already be fixed or not yet synced
            return;
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('assets') || ! Schema::hasTable('asset_categories')) {
            return;
        }

        $desktopId = DB::table('asset_categories')
            ->whereRaw('LOWER(TRIM(category_name)) = ?', ['desktop'])
            ->value('id');

        if (! $desktopId) {
            return;
        }

        DB::table('assets')
            ->where(function ($q) {
                $q->where('asset_id', 'DST00229')
                    ->orWhere('serial_number', 'UD-ARC-DXB-007');
            })
            ->update([
                'asset_category_id' => $desktopId,
                'model_number' => 'MAC',
                'updated_at' => now(),
            ]);
    }
};
