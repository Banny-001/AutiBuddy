<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Session;
use App\Models\Interaction;

class ConversationController extends Controller
{
    // app/Http/Controllers/ConversationController.php
    public function evaluateTranscript(Request $r, $sessionId)
    {
        $session = Session::findOrFail($sessionId);
        $transcript = $r->input('transcript');
        $engine = app(\App\Services\ConversationEngine::class);
        $result = $engine->evaluateAndReply($session, $transcript);

        // Synthesize
        $tts = app(\App\Services\TtsService::class);
        $audioUrl = $tts->synthesizeAndStore($result['reply']);

        // Push to D-ID
        $did = app(\App\Services\DidStreamingService::class);
        $did->sendMessage($session->state['stream_id'], $result['reply']);

        return response()->json([
            'reply' => $result['reply'],
            'next' => $result['next'],
            'audio_url' => $audioUrl
        ]);
    }
}
