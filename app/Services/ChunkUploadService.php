<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Unggah berkas berpotongan (chunk) agar unggahan ringan.
 *
 * Alur:
 * 1. Klien memecah berkas menjadi potongan kecil (<= 2 MB) dan mengirim
 *    tiap potongan ke simpanPotongan().
 * 2. Setelah semua potongan lengkap, gabung() menyusun ulang berkas dan
 *    memvalidasi isinya (gambar: getimagesize, video: ekstensi + magic bytes).
 * 3. Hasil sementara diberi token acak; token ditempel pada formulir.
 * 4. Controller pemilik (produk Mitra, reels Bakul) memanggil klaim() untuk
 *    memindahkan berkas ke folder akhirnya di disk publik.
 */
class ChunkUploadService
{
    private const CHUNK_MAX_KB = 2048;

    private const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp'];
    private const VIDEO_EXTS = ['mp4', 'webm'];

    private const IMAGE_MAX_BYTES = 5 * 1024 * 1024;   // 5 MB
    private const VIDEO_MAX_BYTES = 80 * 1024 * 1024;  // 80 MB

    public function chunkMaxKb(): int
    {
        return self::CHUNK_MAX_KB;
    }

    public function maxKilobytes(string $purpose): int
    {
        return $purpose === 'video' ? (int) (self::VIDEO_MAX_BYTES / 1024) : (int) (self::IMAGE_MAX_BYTES / 1024);
    }

    /** Simpan satu potongan. Mengembalikan jumlah potongan yang sudah diterima. */
    public function storeChunk(int $userId, array $data, UploadedFile $chunk): array
    {
        $purpose = (string) $data['purpose'];
        $uploadId = (string) $data['upload_id'];
        $index = (int) $data['chunk_index'];
        $total = (int) $data['total_chunks'];
        $fileName = trim((string) $data['file_name']);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $this->assertPurpose($purpose);
        $this->assertExtension($purpose, $ext);

        if ($index < 0 || $index >= $total || $total < 1 || $total > 500) {
            throw new \DomainException('Nomor potongan tidak valid.');
        }

        $dir = $this->chunkDir($userId, $uploadId);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \DomainException('Folder unggahan tidak dapat dibuat.');
        }

        $chunk->move($dir, $index . '.part');

        $metaFile = $dir . DIRECTORY_SEPARATOR . 'meta.json';
        if (! is_file($metaFile)) {
            $maxBytes = $purpose === 'video' ? self::VIDEO_MAX_BYTES : self::IMAGE_MAX_BYTES;
            file_put_contents($metaFile, json_encode([
                'purpose'       => $purpose,
                'file_name'     => $fileName,
                'ext'           => $ext,
                'total_chunks'  => $total,
                'expected_size' => min((int) ($data['file_size'] ?? 0), $maxBytes),
                'user_id'       => $userId,
            ]));
        }

        $received = count(glob($dir . DIRECTORY_SEPARATOR . '*.part') ?: []);

        return ['received' => $received, 'total' => $total];
    }

    /**
     * Gabungkan seluruh potongan menjadi berkas sementara bertoken.
     *
     * @return array{token:string,name:string,purpose:string,size:int,mime:string}
     */
    public function complete(int $userId, string $uploadId, string $purpose): array
    {
        $this->assertPurpose($purpose);

        $dir = $this->chunkDir($userId, $uploadId);
        $metaFile = $dir . DIRECTORY_SEPARATOR . 'meta.json';

        if (! is_file($metaFile)) {
            throw new \DomainException('Unggahan tidak ditemukan atau sudah kedaluwarsa.');
        }

        $meta = json_decode((string) file_get_contents($metaFile), true) ?: [];
        if (($meta['purpose'] ?? null) !== $purpose || (int) ($meta['user_id'] ?? 0) !== $userId) {
            throw new \DomainException('Unggahan tidak cocok dengan pengguna ini.');
        }

        $total = (int) ($meta['total_chunks'] ?? 0);
        $ext = (string) ($meta['ext'] ?? '');
        $this->assertExtension($purpose, $ext);

        if ($total < 1) {
            throw new \DomainException('Jumlah potongan tidak valid.');
        }

        for ($i = 0; $i < $total; $i++) {
            if (! is_file($dir . DIRECTORY_SEPARATOR . $i . '.part')) {
                throw new \DomainException('Potongan ke-' . ($i + 1) . ' belum lengkap.');
            }
        }

        $maxBytes = $purpose === 'video' ? self::VIDEO_MAX_BYTES : self::IMAGE_MAX_BYTES;
        $resultsDir = $this->resultsDir($userId);

        $token = bin2hex(random_bytes(20));
        $finalPath = $resultsDir . DIRECTORY_SEPARATOR . $token . '.' . $ext;

        $out = fopen($finalPath, 'wb');
        if ($out === false) {
            throw new \DomainException('Berkas sementara tidak dapat dibuat.');
        }

        $size = 0;
        for ($i = 0; $i < $total; $i++) {
            $part = $dir . DIRECTORY_SEPARATOR . $i . '.part';
            $in = fopen($part, 'rb');
            if ($in === false) {
                fclose($out);
                @unlink($finalPath);
                throw new \DomainException('Potongan tidak dapat dibaca.');
            }
            stream_copy_to_stream($in, $out);
            fclose($in);
            $size += (int) filesize($part);
        }
        fclose($out);

        if ($size < 1 || $size > $maxBytes) {
            @unlink($finalPath);
            $this->removeDir($dir);
            throw new \DomainException($purpose === 'video'
                ? 'Ukuran video terlalu besar (maksimal 80 MB).'
                : 'Ukuran gambar terlalu besar (maksimal 5 MB).');
        }

        $mime = $this->detectMime($finalPath);
        if (! $this->isValid($purpose, $finalPath, $ext, $mime)) {
            @unlink($finalPath);
            $this->removeDir($dir);
            throw new \DomainException($purpose === 'video'
                ? 'Berkas video harus MP4 atau WebM yang valid.'
                : 'Berkas harus gambar JPG, PNG, atau WebP yang valid.');
        }

        $originalName = (string) ($meta['file_name'] ?? ('berkas.' . $ext));

        file_put_contents($resultsDir . DIRECTORY_SEPARATOR . $token . '.json', json_encode([
            'purpose'   => $purpose,
            'user_id'   => $userId,
            'ext'       => $ext,
            'name'      => $originalName,
            'mime'      => $mime,
            'size'      => $size,
        ]));

        $this->removeDir($dir);

        return [
            'token'   => $token,
            'name'    => $originalName,
            'purpose' => $purpose,
            'size'    => $size,
            'mime'    => $mime,
        ];
    }

    /**
     * Pindahkan berkas bertoken ke folder akhir di disk publik.
     *
     * @return array{path:string,name:string,size:int,mime:string}
     */
    public function claim(int $userId, string $token, string $purpose, string $directory, string $disk = 'public'): array
    {
        if (! preg_match('/^[a-f0-9]{40}$/', $token)) {
            throw new \DomainException('Token unggahan tidak valid.');
        }

        $resultsDir = $this->resultsDir($userId);
        $metaFile = $resultsDir . DIRECTORY_SEPARATOR . $token . '.json';

        if (! is_file($metaFile)) {
            throw new \DomainException('Berkas unggahan tidak ditemukan. Silakan unggah ulang.');
        }

        $meta = json_decode((string) file_get_contents($metaFile), true) ?: [];
        $ext = (string) ($meta['ext'] ?? '');
        $src = $resultsDir . DIRECTORY_SEPARATOR . $token . '.' . $ext;

        if (($meta['purpose'] ?? null) !== $purpose || (int) ($meta['user_id'] ?? 0) !== $userId || ! is_file($src)) {
            throw new \DomainException('Berkas unggahan tidak cocok. Silakan unggah ulang.');
        }

        $base = Str::slug(pathinfo((string) ($meta['name'] ?? 'berkas'), PATHINFO_FILENAME)) ?: 'berkas';
        $base = Str::limit($base, 60, '');
        $fileName = $base . '-' . Str::lower(Str::random(8)) . '.' . $ext;
        $dest = trim($directory, '/') . '/' . $fileName;

        Storage::disk($disk)->put($dest, file_get_contents($src));

        @unlink($src);
        @unlink($metaFile);

        return [
            'path' => $dest,
            'name' => (string) ($meta['name'] ?? $fileName),
            'size' => (int) ($meta['size'] ?? 0),
            'mime' => (string) ($meta['mime'] ?? ''),
        ];
    }

    /** Simpan video yang dikirim langsung lewat formulir (tanpa JavaScript). */
    public function storeDirectVideo(UploadedFile $file, string $directory, int $userId): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $this->assertExtension('video', $ext);

        if ($file->getSize() > self::VIDEO_MAX_BYTES) {
            throw new \DomainException('Ukuran video terlalu besar (maksimal 80 MB).');
        }

        $tmp = $file->getRealPath();
        $mime = $tmp ? $this->detectMime($tmp) : (string) $file->getMimeType();

        if (! $tmp || ! $this->isValid('video', $tmp, $ext, $mime)) {
            throw new \DomainException('Berkas video harus MP4 atau WebM yang valid.');
        }

        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'reels';
        $base = Str::limit($base, 60, '');
        $fileName = $base . '-' . Str::lower(Str::random(8)) . '.' . $ext;
        $dest = trim($directory, '/') . '/' . $fileName;

        Storage::disk('public')->put($dest, file_get_contents($tmp));

        return [
            'path' => $dest,
            'name' => $file->getClientOriginalName(),
            'size' => (int) $file->getSize(),
            'mime' => $mime,
        ];
    }

    // ---------------------------------------------------------------- internal

    private function assertPurpose(string $purpose): void
    {
        if (! in_array($purpose, ['image', 'video'], true)) {
            throw new \DomainException('Jenis unggahan tidak dikenal.');
        }
    }

    private function assertExtension(string $purpose, string $ext): void
    {
        $allowed = $purpose === 'video' ? self::VIDEO_EXTS : self::IMAGE_EXTS;

        if (! in_array($ext, $allowed, true)) {
            throw new \DomainException($purpose === 'video'
                ? 'Format video harus MP4 atau WebM.'
                : 'Format gambar harus JPG, PNG, atau WebP.');
        }
    }

    private function detectMime(string $path): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = (string) @finfo_file($finfo, $path);
                @finfo_close($finfo);
                if ($mime !== '') {
                    return $mime;
                }
            }
        }

        return (string) (@mime_content_type($path) ?: '');
    }

    private function isValid(string $purpose, string $path, string $ext, string $mime): bool
    {
        if ($purpose === 'image') {
            $info = @getimagesize($path);
            $mime = $info['mime'] ?? $mime;
            $map = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

            return $info !== false && in_array($mime, array_values($map), true) && ($map[$ext] ?? null) === $mime;
        }

        // Video: cek magic bytes agar berkas palsu (mis. teks berekstensi .mp4) ditolak.
        $head = @file_get_contents($path, false, null, 0, 64) ?: '';

        if ($ext === 'mp4') {
            if (substr($head, 4, 4) !== 'ftyp') {
                return false;
            }
            return $mime === '' || str_starts_with($mime, 'video/') || $mime === 'application/octet-stream' || $mime === 'application/mp4';
        }

        if ($ext === 'webm') {
            if (! str_starts_with($head, "\x1A\x45\xDF\xA3")) {
                return false;
            }
            return $mime === '' || str_starts_with($mime, 'video/') || $mime === 'audio/webm' || $mime === 'application/octet-stream';
        }

        return false;
    }

    private function chunkDir(int $userId, string $uploadId): string
    {
        if (! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $uploadId)) {
            throw new \DomainException('ID unggahan tidak valid.');
        }

        $base = storage_path('app/chunks');
        $dir = $base . DIRECTORY_SEPARATOR . $userId . DIRECTORY_SEPARATOR . $uploadId;

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \DomainException('Folder unggahan tidak dapat dibuat.');
        }

        return $dir;
    }

    private function resultsDir(int $userId): string
    {
        $dir = storage_path('app/chunks/hasil/' . $userId);

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \DomainException('Folder hasil unggahan tidak dapat dibuat.');
        }

        return $dir;
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        @rmdir($dir);
    }
}
