<?php

declare(strict_types=1);

namespace EslamRedaDiv\FilamentCopilot\Services;

use App\Models\AgentPrompt;
use Illuminate\Support\Facades\Log;

class PromptTemplateService
{
    /**
     * Retrieves the list of available prompt templates for the current user.
     * 
     * @return array<int, string>
     */
    public function getUserTemplates(): array
    {
        try {
            return AgentPrompt::where('user_id', auth()->id())
                ->pluck('title', 'id')
                ->transform(fn ($item, $key) => $item . ' Template')
                ->toArray();
        } catch (\Exception $e) {
            Log::error("PromptTemplateService: getUserTemplates failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieves the system prompt for a specific template.
     * 
     * @param mixed $promptId  Accepting mixed to handle string/int from request safely
     * @return string
     */
    public function getPromptTemplate($promptId): string 
    {
        // 1. Validate input: Ensure we have a non-empty ID and cast it to integer
        if (empty($promptId) || !is_numeric($promptId)) {
            return '';
        }

        $id = (int) $promptId;

        try {
            // 2. Fetch the record
            $prompt = AgentPrompt::find($id);

            // 3. Check if record exists and has blocks
            if (!$prompt || !isset($prompt->prompt_blocks) || !is_array($prompt->prompt_blocks)) {
                Log::warning("PromptTemplateService: Prompt ID {$id} not found or missing blocks.");
                return '';
            }

            // 4. Iterate to find the text_generation block
            foreach ($prompt->prompt_blocks as $block) {
                if (isset($block['type']) && $block['type'] === 'text_generation') {
                    return $block['data']['system_prompt_final'] ?? '';
                }
            }

        } catch (\Throwable $e) {
            // 5. Catch any unexpected errors (Database, TypeErrors, etc.) 
            Log::error("PromptTemplateService Error: " . $e->getMessage(), [
                'prompt_id' => $id,
                'exception' => $e
            ]);
        }

        return '';
    }

    /**
     * Retrieves the system prompt and model settings for a specific template.
     * 
     * @param int $promptId
     * @return array{system_prompt: string, model_settings: array}
     */
    public function getPromptSettings(int $promptId): array
    {
        $prompt = AgentPrompt::find($promptId);

        if (!$prompt || !isset($prompt->prompt_blocks) || !is_array($prompt->prompt_blocks)) {
            Log::warning("PromptTemplateService: Prompt ID {$promptId} not found or missing blocks.");
            return [
                'system_prompt' => '',
                'model_settings' => ['max_tokens' => 4096, 'temperature' => 0.5],
            ];
        }

        $systemPrompt = '';
        $modelSettings = ['max_tokens' => 4096, 'temperature' => 0.5];

        foreach ($prompt->prompt_blocks as $block) {
            if (isset($block['type']) && $block['type'] === 'text_generation') {
                $systemPrompt = $block['data']['system_prompt_final'] ?? '';
                
                $settings = $block['data']['model_settings'] ?? [];
                $modelSettings['max_tokens'] = (int) ($settings['MaxTokens'] ?? 4096);
                $modelSettings['temperature'] = (float) ($settings['Temperature'] ?? 0.5);
                break;
            }
        }

        return [
            'system_prompt' => $systemPrompt,
            'model_settings' => $modelSettings,
        ];
    }

}
