<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AiAssistantService
{
    public function isConfigured(): bool
    {
        return (bool) config('ai.google.api_key');
    }

    /**
     * Kirim pesan ke Google Gemini dan kembalikan teks jawaban.
     *
     * @param  string  $message
     * @param  array   $history  Riwayat chat [['role'=>'user'|'model','text'=>'...']]
     */
    public function chat(string $message, array $history = []): string
    {
        $apiKey = (string) config('ai.google.api_key');
        if ($apiKey === '') {
            return 'Asisten AI belum diaktifkan. Isi GOOGLE_AI_API_KEY di .env.';
        }

        $model = (string) config('ai.google.model', 'gemini-1.5-flash');
        $url = rtrim((string) config('ai.google.base_url'), '/').'/models/'.$model.':generateContent';

        $contents = [];
        foreach ($history as $item) {
            $contents[] = [
                'role' => $item['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => (string) ($item['text'] ?? '')]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $message]],
        ];

        $system = "Anda adalah asisten ZYURA01 Store, marketplace produk UMKM. Jawab dalam bahasa Indonesia, ringkas, membantu, dan ramah. Jika diminta rekomendasi produk, sarankan kategori/produk umum dan arahkan pengguna ke halaman katalog.";

        $response = Http::timeout(30)->post($url.'?key='.urlencode($apiKey), [
            'system_instruction' => ['parts' => [['text' => $system]]],
            'contents' => $contents,
            'generationConfig' => ['temperature' => 0.7, 'maxOutputTokens' => 512],
        ]);

        if (! $response->successful()) {
            return 'Maaf, asisten AI sedang tidak tersedia. Coba lagi nanti.';
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        return is_string($text) && $text !== '' ? $text : 'Maaf, tidak ada jawaban.';
    }

    /**
     * Text-to-Speech via ElevenLabs. Mengembalikan binary audio (mp3) atau null.
     */
    public function tts(string $text): ?string
    {
        $apiKey = (string) config('ai.elevenlabs.api_key');
        if ($apiKey === '') {
            return null;
        }

        $voiceId = (string) config('ai.elevenlabs.voice_id');
        $modelId = (string) config('ai.elevenlabs.model_id');
        $url = rtrim((string) config('ai.elevenlabs.base_url'), '/').'/text-to-speech/'.$voiceId;

        $response = Http::timeout(30)
            ->withHeaders(['xi-api-key' => $apiKey, 'Accept' => 'audio/mpeg'])
            ->post($url, [
                'text' => $text,
                'model_id' => $modelId,
                'voice_settings' => ['stability' => 0.5, 'similarity_boost' => 0.75],
            ]);

        if (! $response->successful()) {
            return null;
        }

        return $response->body();
    }
}