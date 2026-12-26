<?php

namespace App\Http\Controllers;

use App\Services\ProofStorageService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StorageController extends Controller
{
    public function show(string $path): StreamedResponse
    {
        $path = ltrim($path, '/');

        if (str_contains($path, '..') || str_contains($path, "\0")) {
            abort(404);
        }

        // Bukti bayar/restock/setoran tidak boleh diunduh langsung dari /storage;
        // aksesnya hanya lewat rute berizin ProofController.
        if (app(ProofStorageService::class)->isProtected($path)) {
            abort(403, 'Bukti ini hanya bisa dibuka oleh pihak yang berhak.');
        }

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path);
    }
}
