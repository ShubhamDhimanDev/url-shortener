<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * An hourly job used to delete links once they expired, so they vanished from their owner's
     * list. This brings them back; they stay expired, so visitors still cannot open them.
     *
     * The job ran on the hour and switched the link off as it deleted it. A link deleted at any
     * other minute was deleted by its owner and stays deleted.
     */
    public function up(): void
    {
        DB::table('links')
            ->whereNotNull('deleted_at')
            ->where('is_active', false)
            ->whereColumn('expires_at', '<=', 'deleted_at')
            ->select(['id', 'deleted_at'])
            ->chunkById(200, function ($links) {
                $ids = $links->filter(fn ($link) => Carbon::parse($link->deleted_at)->minute === 0)->pluck('id');

                DB::table('links')->whereIn('id', $ids)->update(['deleted_at' => null, 'is_active' => true]);
            });
    }

    public function down(): void
    {
        // Nothing to undo: the restored links look the same as any other expired link.
    }
};
