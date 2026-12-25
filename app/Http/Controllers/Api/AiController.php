<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AiAssistantService;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function __construct(private readonly AiAssistantService $ai)
    {
    }

    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $reply = $this->ai->chat($validated['message']);

        return response()->json(['reply' => $reply]);
    }

    public function tts(Request $request)
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:500'],
        ]);

        $audio = $this->ai->tts($validated['text']);

        if ($audio === null) {
            return response()->json(['message' => 'TTS tidak tersedia.'], 503);
        }

        return response($audio, 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'no-store',
        ]);
    }
}