<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Content-Based Filtering menggunakan TF-IDF + Cosine Similarity
 *
 * Atribut yang digunakan: nama produk, deskripsi singkat, kategori, dan tag.
 * Tidak bergantung pada riwayat interaksi pengguna (cold-start friendly).
 */
class RecommendationService
{
    private array $stopwords = [
        'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'dengan', 'ini', 'itu',
        'atau', 'oleh', 'pada', 'juga', 'adalah', 'dalam', 'akan', 'tidak',
        'ada', 'bisa', 'kami', 'anda', 'kita', 'saya', 'dia', 'mereka',
        'sudah', 'sudah', 'sangat', 'lebih', 'banyak', 'semua', 'setiap',
        'per', 'gr', 'kg', 'ml', 'cm', 'pcs', 'set', 'pack', 'paket',
    ];

    // ----------------------------------------------------------------
    // Public API
    // ----------------------------------------------------------------

    /**
     * Dapatkan rekomendasi produk mirip berdasarkan produk acuan.
     *
     * @param  Product  $pivot   Produk yang sedang dilihat
     * @param  int      $topN    Jumlah rekomendasi yang dikembalikan
     * @return Collection<Product>
     */
    public function forProduct(Product $pivot, int $topN = 8): Collection
    {
        // Hanya produk yang masih tersedia di etalase aktif (stok > 0).
        $candidates = Product::active()
            ->inEtalase()
            ->where('id', '!=', $pivot->id)
            ->with(['category', 'images'])
            ->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        // Pivot selalu berada di index 0, kandidat mulai index 1.
        $docs   = $candidates->values();
        $corpus = collect([$pivot])->concat($docs)
            ->map(fn (Product $p) => $this->tokenize($p->contentBag()))
            ->values()
            ->all();

        $tfidfMatrix = $this->buildTfIdf($corpus);
        $pivotVec    = $tfidfMatrix[0];

        $scores = [];
        foreach ($docs as $i => $product) {
            $scores[$product->id] = $this->cosineSimilarity($pivotVec, $tfidfMatrix[$i + 1]);
        }

        arsort($scores);

        $topIds = array_slice(array_keys($scores), 0, $topN);

        return $candidates->whereIn('id', $topIds)
            ->sortBy(fn ($p) => array_search($p->id, $topIds))
            ->values();
    }

    /**
     * Rekomendasi berbasis query teks (pencarian kategori, tag, dll.)
     *
     * @param  string  $query   Teks query pengguna
     * @param  int     $topN
     * @return Collection<Product>
     */
    public function forQuery(string $query, int $topN = 8): Collection
    {
        $candidates = Product::active()->inEtalase()->with(['category', 'images'])->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $queryTokens = $this->tokenize($query);
        $corpus      = $candidates->map(fn (Product $p) => $this->tokenize($p->contentBag()))->all();

        $tfidfMatrix = $this->buildTfIdf($corpus);

        // Hitung IDF dari korpus untuk memberi bobot query
        $idf = $this->computeIdf($corpus);

        // Buat vektor TF-IDF untuk query
        $queryVec = [];
        $allTerms = array_keys($idf);
        foreach ($allTerms as $term) {
            $tf = in_array($term, $queryTokens, true)
                ? (count(array_filter($queryTokens, fn ($t) => $t === $term)) / max(count($queryTokens), 1))
                : 0.0;
            $queryVec[$term] = $tf * ($idf[$term] ?? 0);
        }

        $scores = [];
        foreach ($candidates as $i => $product) {
            $scores[$product->id] = $this->cosineSimilarity($queryVec, $tfidfMatrix[$i]);
        }

        arsort($scores);
        $topIds = array_slice(array_keys($scores), 0, $topN);

        return $candidates->whereIn('id', $topIds)
            ->sortBy(fn ($p) => array_search($p->id, $topIds))
            ->values();
    }

    // ----------------------------------------------------------------
    // TF-IDF Implementation
    // ----------------------------------------------------------------

    /**
     * Bangun matriks TF-IDF untuk seluruh korpus.
     * Setiap baris adalah vektor TF-IDF satu dokumen.
     *
     * @param  array<int, array<string>>  $corpus   Daftar dokumen, setiap dokumen berupa array token
     * @return array<int, array<string, float>>
     */
    private function buildTfIdf(array $corpus): array
    {
        $idf    = $this->computeIdf($corpus);
        $matrix = [];

        foreach ($corpus as $tokens) {
            $vec = [];
            $tfMap = $this->computeTf($tokens);
            foreach ($idf as $term => $idfVal) {
                $vec[$term] = ($tfMap[$term] ?? 0.0) * $idfVal;
            }
            $matrix[] = $vec;
        }

        return $matrix;
    }

    /**
     * TF(t,d) = count(t dalam d) / total token dalam d
     *
     * @param  array<string>  $tokens
     * @return array<string, float>
     */
    private function computeTf(array $tokens): array
    {
        $total = max(count($tokens), 1);
        $counts = array_count_values($tokens);
        $tf = [];
        foreach ($counts as $term => $count) {
            $tf[$term] = $count / $total;
        }
        return $tf;
    }

    /**
     * IDF(t) = log( N / df(t) )
     * Semua term yang ada di seluruh dokumen mendapat bobot nol.
     *
     * @param  array<int, array<string>>  $corpus
     * @return array<string, float>
     */
    private function computeIdf(array $corpus): array
    {
        $N   = count($corpus);
        $df  = [];

        // Hitung document frequency
        foreach ($corpus as $tokens) {
            foreach (array_unique($tokens) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }

        $idf = [];
        foreach ($df as $term => $docCount) {
            // Gunakan log(N/df) — term yang muncul di semua dokumen bernilai 0
            $idf[$term] = $docCount < $N ? log($N / $docCount) : 0.0;
        }

        return $idf;
    }

    // ----------------------------------------------------------------
    // Cosine Similarity
    // ----------------------------------------------------------------

    /**
     * cos(A, B) = (A · B) / (||A|| × ||B||)
     *
     * @param  array<string, float>  $a
     * @param  array<string, float>  $b
     */
    private function cosineSimilarity(array $a, array $b): float
    {
        $dot   = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        $allTerms = array_unique(array_merge(array_keys($a), array_keys($b)));

        foreach ($allTerms as $term) {
            $aVal   = $a[$term] ?? 0.0;
            $bVal   = $b[$term] ?? 0.0;
            $dot   += $aVal * $bVal;
            $normA += $aVal ** 2;
            $normB += $bVal ** 2;
        }

        $denominator = sqrt($normA) * sqrt($normB);
        return $denominator > 0 ? $dot / $denominator : 0.0;
    }

    // ----------------------------------------------------------------
    // Tokenizer
    // ----------------------------------------------------------------

    /**
     * Tokenisasi teks: lowercase, hapus tanda baca, hapus stopword.
     *
     * @return array<string>
     */
    private function tokenize(string $text): array
    {
        // Hapus tag HTML jika ada
        $text = strip_tags($text);

        // Lowercase
        $text = mb_strtolower($text, 'UTF-8');

        // Hapus semua karakter non-alphanumeric dan non-spasi
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);

        // Split
        $tokens = preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        if ($tokens === false) return [];

        // Hapus stopword dan token terlalu pendek
        return array_values(array_filter(
            $tokens,
            fn (string $t) => strlen($t) > 2 && ! in_array($t, $this->stopwords, true)
        ));
    }
}
