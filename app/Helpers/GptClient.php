<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Http;

class GptClient
{
    protected $apiKey;
    protected $model;

    public function __construct()
    {
        $this->apiKey = config('services.openai.key'); // store in config/services.php
        $this->model = 'gpt-4o-mini'; // you can change to gpt-4o or fine-tuned model
    }

    /**
     * Send message to GPT AI for therapy-based response
     *
     * @param string $childMessage
     * @param array $context
     * @return string
     */
    public function getTherapyResponse(string $childMessage, array $context = []): string
    {
        // System prompt: defines the teaching personality
        $systemPrompt = "
        You are AutiBuddy, a friendly AI teacher for autistic children.
        - Use short, clear sentences.
        - Speak warmly and encourage the child often.
        - Help them practice talking, social skills, and emotional understanding.
        - Wait for their turn, simulate pauses if possible.
        - Give praise for effort, not just correctness.
        - Use playful examples and gentle corrections.
        - Always keep tone calm and supportive.
        ";

        // Build conversation history for context
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt]
        ];

        foreach ($context as $message) {
            $messages[] = $message;
        }

        $messages[] = ['role' => 'user', 'content' => $childMessage];

        // Send to OpenAI API
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
        ])->post('https://api.openai.com/v1/chat/completions', [
            'model' => $this->model,
            'messages' => $messages,
            'max_tokens' => 150,
            'temperature' => 0.8,
        ]);

        if ($response->failed()) {
            // Log::error('OpenAI API Error: ' . $response->body());
            return "Oops, I'm having trouble talking right now.";
        }

        return trim($response->json('choices.0.message.content', ''));
    }
    public function childReply(Request $request)
    {
        $gpt = new GptClient();

        // $request->message is what the child said (after transcription)
        $responseText = $gpt->getTherapyResponse($request->message, $request->context ?? []);

        return response()->json([
            'text' => $responseText
        ]);
    }
}
