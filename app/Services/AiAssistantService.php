<?php

namespace App\Services;

use App\Models\ResellerProduct;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

/**
 * Asisten AI ZYURA01 Store.
 *
 * - Daftar produk pada jawaban selalu diambil dari database (etalase aktif
 *   dengan stok tersedia), bukan dikarang model AI.
 * - Bila GOOGLE_AI_API_KEY kosong atau layanan gagal, asisten memakai
 *   pencarian katalog lokal agar chatbot tetap berguna saat demo.
 * - Jawaban dibersihkan dari penanda Markdown agar tampil rapi di panel chat.
 */
class AiAssistantService
{
    public function isConfigured(): bool
    {
        return (bool) config('ai.google.api_key');
    }

    /**
     * Kirim pesan ke Google Gemini dan kembalikan teks jawaban.
     *
     * @param  array   $history  Riwayat chat [['role'=>'user'|'model','text'=>'...']]
     */
    public function chat(string $message, array $history = []): string
    {
        $products = $this->availableProducts();

        $apiKey = (string) config('ai.google.api_key');
        if ($apiKey === '') {
            return $this->localReply($message, $products);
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

        $system = "Anda adalah asisten ZYURA01 Store, marketplace produk UMKM makanan Kabupaten Brebes. "
            . "Jawab dalam bahasa Indonesia, ringkas, ramah, dan memakai teks polos tanpa Markdown "
            . "(jangan memakai **, #, tabel, atau tanda kutip balik). "
            . "Hanya sebut produk yang ada pada daftar berikut dan jangan mengarang nama produk, harga, atau stok. "
            . "Jika produk yang dicari tidak ada di daftar, katakan terus terang dan arahkan ke halaman katalog.\n\n"
            . "Daftar produk tersedia:\n" . $this->catalogText($products);

        try {
            $response = Http::timeout(10)->post($url.'?key='.urlencode($apiKey), [
                'system_instruction' => ['parts' => [['text' => $system]]],
                'contents' => $contents,
                'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 512],
            ]);
        } catch (\Throwable) {
            return $this->localReply($message, $products);
        }

        if (! $response->successful()) {
            return $this->localReply($message, $products);
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        return is_string($text) && trim($text) !== ''
            ? $this->plainText($text)
            : $this->localReply($message, $products);
    }

    /** Produk yang benar-benar tampil di etalase dan masih ada stoknya. */
    private function availableProducts(): Collection
    {
        return ResellerProduct::query()
            ->where('is_listed', true)
            ->where('stock_available', '>', 0)
            ->whereHas('partnership', fn ($q) => $q->where('status', 'active'))
            ->with(['product.category', 'priceOption', 'partnership.bakulUser.bakulProfile'])
            ->orderByDesc('stock_available')
            ->limit(40)
            ->get()
            ->unique('product_id')
            ->values();
    }

    private function catalogText(Collection $products): string
    {
        if ($products->isEmpty()) {
            return '(tidak ada produk tersedia di database saat ini)';
        }

        return $products->map(function (ResellerProduct $rp): string {
            $store = $rp->partnership?->bakulUser?->bakulProfile?->store_name
                ?? $rp->partnership?->bakulUser?->name
                ?? 'Bakul';

            return '- ' . $rp->product?->name
                . ' | harga ' . rupiah($rp->sellPrice())
                . ' | stok ' . $rp->stock_available
                . ' | toko ' . $store
                . ' | ' . route('catalog.show', $rp->product?->slug);
        })->implode("\n");
    }

    /** Jawaban lokal dari database saat API AI tidak tersedia. */
    private function localReply(string $message, Collection $products): string
    {
        if ($products->isEmpty()) {
            return 'Belum ada produk yang tersedia di ZYURA01 Store saat ini. Silakan buka katalog lagi nanti.';
        }

        $stop = ['yang', 'dan', 'apa', 'saja', 'ada', 'produk', 'rekomendasi', 'beli', 'mau', 'toko',
            'ini', 'itu', 'atau', 'untuk', 'dengan', 'harga', 'berapa', 'store', 'zyura01', 'saya',
            'ingin', 'cari', 'bagus', 'murah', 'kak', 'dong', 'oleh'];

        $words = collect(preg_split('/\s+/', mb_strtolower(preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $message))) ?: [])
            ->filter(fn ($w) => mb_strlen($w) > 2 && ! in_array($w, $stop, true))
            ->values();

        $scored = $products->map(function (ResellerProduct $rp) use ($words): array {
            $haystack = mb_strtolower(implode(' ', [
                $rp->product?->name,
                $rp->product?->short_description,
                $rp->product?->category?->name,
                implode(' ', $rp->product?->tagsArray() ?? []),
            ]));

            $score = 0;
            foreach ($words as $word) {
                if (str_contains($haystack, $word)) {
                    $score++;
                }
            }

            return ['rp' => $rp, 'score' => $score];
        })->sortByDesc('score');

        $matches = $words->isNotEmpty()
            ? $scored->filter(fn (array $row) => $row['score'] > 0)->take(3)
            : collect();

        if ($matches->isEmpty()) {
            $names = $products->take(5)->map(fn (ResellerProduct $rp) => $rp->product?->name . ' (' . rupiah($rp->sellPrice()) . ')')->implode(', ');

            return 'Saya belum menemukan produk yang cocok dengan pertanyaan itu. Produk yang tersedia sekarang: '
                . $names . '. Lihat katalog lengkap di ' . route('catalog.index') . '.';
        }

        $lines = ['Berikut produk yang tersedia di ZYURA01 Store:'];

        foreach ($matches as $row) {
            $rp = $row['rp'];
            $store = $rp->partnership?->bakulUser?->bakulProfile?->store_name
                ?? $rp->partnership?->bakulUser?->name
                ?? 'Bakul';

            $lines[] = '• ' . $rp->product?->name
                . ' — ' . rupiah($rp->sellPrice())
                . ' (stok ' . $rp->stock_available . ') di ' . $store
                . ' — ' . route('catalog.show', $rp->product?->slug);
        }

        $lines[] = 'Harga dan stok mengikuti data toko saat ini.';

        return implode("\n", $lines);
    }

    /** Buang penanda Markdown agar chat tampil sebagai teks rapi. */
    private function plainText(string $text): string
    {
        $text = str_replace(['**', '__', '~~', '`', '### ', '## ', '# '], '', $text);
        $text = preg_replace('/^\s*[-*]\s+/m', '• ', $text) ?? $text;

        return trim($text);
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
