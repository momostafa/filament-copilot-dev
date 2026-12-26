<?php

declare(strict_types=1);

namespace EslamRedaDiv\FilamentCopilot\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MentionUpdateService
{
    /**
     * Performs an update on a nested JSON field using the pre-calculated path.
     * Tested and working path e.g. blocks->[0]->data->about->description
     */
    public function applyMentionUpdate(int $recordId, string $nestedPath, string $content): bool
    {
        try {
            // We use DB::table directly to bypass Eloquent's model lifecycle
            // and ensure we only touch the specific JSON key.
            $affected = DB::table('pages')
                ->where('id', $recordId)
                ->update([
                    $nestedPath => $content,
                ]);

            return $affected > 0;

        } catch (\Throwable $e) {
            Log::error("MentionUpdateService: Failed to update path {$nestedPath}", [
                'exception' => $e->getMessage(),
                'record_id' => $recordId,
            ]);
            throw $e;
        }
    }
}
