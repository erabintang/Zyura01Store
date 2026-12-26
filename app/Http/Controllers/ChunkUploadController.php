<?php

namespace App\Http\Controllers;

use App\Services\ChunkUploadService;
use Illuminate\Http\Request;

class ChunkUploadController extends Controller
{
    public function __construct(private readonly ChunkUploadService $uploads)
    {
    }

    /** Terima satu potongan berkas. */
    public function chunk(Request $request)
    {
        $data = $request->validate([
            'upload_id'    => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{16,64}$/'],
            'chunk_index'  => ['required', 'integer', 'min:0', 'max:499'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:500'],
            'file_name'    => ['required', 'string', 'max:180'],
            'file_size'    => ['nullable', 'integer', 'min:0'],
            'purpose'      => ['required', 'in:image,video'],
            'chunk'        => ['required', 'file', 'max:' . $this->uploads->chunkMaxKb()],
        ]);

        if ($data['purpose'] === 'video' && ! $request->user()->isBakul()) {
            return response()->json(['ok' => false, 'message' => 'Unggah video hanya untuk akun Bakul.'], 403);
        }

        try {
            $result = $this->uploads->storeChunk((int) $request->user()->id, $data, $request->file('chunk'));
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable) {
            return response()->json(['ok' => false, 'message' => 'Potongan gagal disimpan. Coba lagi.'], 500);
        }

        return response()->json([
            'ok'       => true,
            'received' => $result['received'],
            'total'    => $result['total'],
        ]);
    }

    /** Gabungkan potongan menjadi berkas bertoken. */
    public function complete(Request $request)
    {
        $data = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{16,64}$/'],
            'purpose'   => ['required', 'in:image,video'],
        ]);

        if ($data['purpose'] === 'video' && ! $request->user()->isBakul()) {
            return response()->json(['ok' => false, 'message' => 'Unggah video hanya untuk akun Bakul.'], 403);
        }

        try {
            $result = $this->uploads->complete((int) $request->user()->id, $data['upload_id'], $data['purpose']);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable) {
            return response()->json(['ok' => false, 'message' => 'Berkas gagal digabung. Coba lagi.'], 500);
        }

        return response()->json(['ok' => true] + $result);
    }
}
