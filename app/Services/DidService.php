<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DidStreamingService
{
    protected $baseUrl = 'https://api.d-id.com';
    protected $apiKey;

    public function __construct()
    {
        $this->apiKey = env('DID_API_KEY');
    }
    /**
     * Create a new streaming session.
     */
    public function createStream($imageUrl, $voice = 'en-US-Neural2-A')
    {
        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . base64_encode($this->apiKey . ':'),
            'Content-Type'  => 'application/json',
        ])->post($this->baseUrl . '/streams', [
            'source_url' => $imageUrl,
            'voice'      => $voice,
            'driver'     => 'talking_photo', // Or "avatar" if using Agents API
        ]);

        if ($response->successful()) {
            return $response->json();
        }

        return ['error' => $response->body()];
    }

    /**
     * Send a message to the streaming avatar.
     */
    public function sendMessage($streamId, $text)
    {
        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . base64_encode($this->apiKey . ':'),
            'Content-Type'  => 'application/json',
        ])->post($this->baseUrl . "/streams/{$streamId}/talk", [
            'script' => [
                'type'  => 'text',
                'input' => $text
            ]
        ]);

        return $response->json();
    }
}
