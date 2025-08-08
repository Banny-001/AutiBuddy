<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\DidStreamingService;

class StreamingController extends Controller
{
    protected $didService;

    public function __construct(DidStreamingService $didService)
    {
        $this->didService = $didService;
    }
    public function startSession(Request $request)
    {
        $imageUrl = $request->input('image_url', 'https://i.pinimg.com/736x/33/b8/0b/33b80b0fb4382d90447bbe372f3df2ee.jpg');
        $voice    = $request->input('voice', 'en-US-Neural2-A');

        $stream = $this->didService->createStream($imageUrl, $voice);

        return response()->json($stream);
    }

    public function sendReply(Request $request, $streamId)
    {
        $text = $request->input('message');
        $result = $this->didService->sendMessage($streamId, $text);

        return response()->json($result);
    }
}
