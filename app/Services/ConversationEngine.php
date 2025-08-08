<?php
namespace App\Services;

use OpenAI; // or your GPT client
use App\Models\Session;
use App\Models\Interaction;

class ConversationEngine
{
    protected $gpt;

    public function __construct()
    {
        $this->gpt = new \App\Helpers\GptClient(env('OPENAI_API_KEY'));
    }

    /**
     * Build GPT prompt with lesson + session state + safety guardrails.
     */
    protected function buildPrompt(Session $session, string $childTranscript = null)
    {
        $lessonStep = $session->state['current_step'];
        $stepData = $session->lesson->steps[$lessonStep];

        $system = "You are AutiBuddy, a calm, patient, child-focused tutor for social communication. 
Rules: keep sentences short (<10 words), wait for child responses, use praise for attempts, do not ask personal info.";

        $context = [
            "lesson_step" => $lessonStep,
            "step_instructions" => $stepData,
            "child_transcript" => $childTranscript,
            "child_profile" => $session->child->settings ?? [],
            "session_state" => $session->state
        ];

        $prompt = $system . "\n\n" . "CONTEXT: " . json_encode($context) . "\n\n" .
                  "TASK: Provide: 1) If the child succeeded (yes/no/partial). 2) A one-line reply for the avatar (max 12 words). 3) Next action (advance, repeat, hint). Format as JSON.";

        return $prompt;
    }

    public function evaluateAndReply(Session $session, ?string $transcript)
    {
        $prompt = $this->buildPrompt($session, $transcript);

        $resp = $this->gpt->complete($prompt, [
            'temperature' => 0.2,
            'max_tokens' => 200,
        ]);

        $data = json_decode($resp->text, true);

        // fallback if parsing fails
        if (!$data) {
            $reply = [
                'success' => 'partial',
                'reply' => 'Nice try! Let’s say it together: Hello.',
                'next' => 'repeat'
            ];
        } else {
            $reply = $data;
        }

        // Save interaction
        Interaction::create([
            'session_id' => $session->id,
            'prompt' => $session->lesson->steps[$session->state['current_step']]['prompt'] ?? '',
            'transcript' => $transcript,
            'ai_reply' => $reply['reply'],
            'outcome' => $reply['success'],
            'meta' => $resp->meta ?? null
        ]);

        // update session state depending on next
        // ... (advance or increment retry count)
        return $reply;
    }
}
