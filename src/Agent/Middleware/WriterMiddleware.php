<?php

declare(strict_types=1);

namespace EslamRedaDiv\FilamentCopilot\Agent\Middleware;

use Closure;
use Illuminate\Support\Str;
use Laravel\Ai\Prompts\AgentPrompt;

class WriterMiddleware
{
    /**
     * Handle the incoming prompt.
     * Validates mention metadata and injects a specialized system instruction
     * for content processing tasks.
     */
    public function handle($prompt, Closure $next)
    {
        // 1. Extract Mention Metadata from the Request
        $mention = request()->input('mention_metadata');

        if (isset($mention) && ! empty($mention)) {

            // 2. Validation: Ensure we have the required data for this specific flow
            if (! is_array($mention) || ! isset($mention[0])) {
                \Log::error('WriterMiddleware: Missing Mention Metadata.', [
                    'request_input' => request()->all(),
                ]);
                throw new \Exception('A valid record/block mention is required for this operation.');
            }

            $data = $mention[0];
            $content = $data['content'] ?? null;
            $blockType = $data['meta']['block_type'] ?? null;
            $fieldName = $data['meta']['field_name'] ?? null;

            if (! $content || ! $blockType || ! $fieldName) {
                \Log::error('WriterMiddleware: Incomplete Mention Metadata.', [
                    'request_input' => request()->all(),
                ]);
                throw new \Exception('Incomplete mention metadata provided.');
            }

            // 3. Inject the specialized instruction into the Agent's custom prompt.
            // This tells the AI how to behave specifically for this "Apply" or "Mention" action.
            $customPrompt = 'You are an expert copywriter. Process the provided content according '.
                            "to the user's instructions, maintaining all factual points. ".
                            'Provide ONLY the final processed text as your response. '.
                            'Do not include any introductory remarks, conversational filler '.
                            "(such as 'Certainly', 'Here is...', etc.), or concluding statements.";

            if ($prompt instanceof AgentPrompt) {
                $prompt->withCustomPrompt($customPrompt);
            }

            \Log::info('WriterMiddleware: Context injected for mention', [
                'block_type' => $blockType,
                'field_name' => $fieldName,
                'content_preview' => Str::limit($content, 50),
            ]);

        }

        return $next($prompt);
    }
}
