<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penyimpanan bukti pembayaran/restock/setoran.
 *
 * Berkas baru ditulis ke disk privat (`storage/app/private`). Berkas lama yang
 * masih ada di disk `public` tetap bisa dibaca lewat jalur berizin ini.
 * Tidak ada bukti yang boleh diunduh langsung tanpa pemeriksaan hak akses.
 */
class ProofStorageService
{
    public const PROTECTED_PREFIXES = ['bukti-bayar/', 'restock-bayar/', 'settlement_proofs/'];

    public function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'local');
    }

    public function isProtected(string $path): bool
    {
        foreach (self::PROTECTED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public function diskFor(string $path): ?string
    {
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    public function response(string $path): StreamedResponse
    {
        $disk = $this->diskFor($path);

        abort_if($disk === null, 404);

        return Storage::disk($disk)->response($path);
    }

    public function url(?string $path): ?string
    {
        return $path ? route('proof.show', ['path' => ltrim($path, '/')]) : null;
    }
}
