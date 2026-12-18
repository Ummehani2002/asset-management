<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * One-time data fix: asset LPT00020 (serial H67D3P2), assigned to employee 22111,
 * is a desktop, not a laptop. The asset ID stays LPT00020.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assets') || ! Schema::hasTable('asset_categories')) {
            return;
        }

        $desktopId = DB::table('asset_categories')
            ->whereRaw('LOWER(TRIM(category_name)) = ?', ['desktop'])
            ->value('id');

        $asset = DB::table('assets')
            ->where('asset_id', 'LPT00020')
            ->where('serial_number', 'H67D3P2')
            ->first();

        if (! $desktopId || ! $asset) {
            Log::warning('Asset LPT00020 not moved to Desktop: ' . (! $desktopId ? 'Desktop category not found' : 'asset not found'));

            return;
        }

        $changes = ['asset_category_id' => $desktopId, 'updated_at' => now()];

        // Brands belong to a category: use the same brand name under Desktop when it exists
        if ($asset->brand_id && Schema::hasTable('brands')) {
            $brandName = DB::table('brands')->where('id', $asset->brand_id)->value('name');
            $desktopBrandId = $brandName ? DB::table('brands')
                ->where('asset_category_id', $desktopId)
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($brandName))])
                ->value('id') : null;

            if ($desktopBrandId) {
                $changes['brand_id'] = $desktopBrandId;
            }
        }

        DB::table('assets')->where('id', $asset->id)->update($changes);
        Log::info('Asset LPT00020 moved to Desktop category.', $changes);
    }

    public function down(): void
    {
        // Not reverted automatically
    }
};
