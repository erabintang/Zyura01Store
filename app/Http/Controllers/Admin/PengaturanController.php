<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\QrisService;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PengaturanController extends Controller
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly QrisService $qris,
    ) {}

    public function index()
    {
        $fields = $this->settings->paymentFormFields();

        return view('admin.pengaturan', [
            'qrisPayload'   => $this->settings->qrisPayload(),
            'qrisImage'     => $this->settings->get('qris_image'),
            'ewalletNumber' => $this->settings->ewalletNumber(),
            'instructions'  => $this->settings->paymentInstructions(),
            'fields'        => $fields,
            'fieldCatalog'  => config('zyura.payment_form_fields'),
            'qrisValid'     => $this->qris->isConfigured(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'ewallet_number' => ['nullable', 'string', 'max:20'],
            'instructions'   => ['nullable', 'string', 'max:500'],
            'qris_payload'   => ['nullable', 'string', 'max:2000'],
            'fields'         => ['nullable', 'array'],
            'fields.*.key'   => ['required', 'string', 'max:40'],
            'fields.*.label' => ['required', 'string', 'max:80'],
            'fields.*.type'  => ['required', 'in:text,email,number,textarea,file,select'],
            'fields.*.required' => ['nullable'],
            'fields.*.enabled'  => ['nullable'],
        ]);

        $this->settings->set('ewallet_number', trim((string) ($data['ewallet_number'] ?? '')), 'string', 'pembayaran');
        $this->settings->set('payment_instructions', $data['instructions'] ?? '', 'string', 'pembayaran');

        $payload = trim((string) ($data['qris_payload'] ?? ''));

        if ($payload !== '' && ! str_starts_with($payload, '000201')) {
            return back()->withInput()->with('error', 'Payload QRIS harus diawali "000201".');
        }

        $this->settings->set('qris_payload', $payload, 'string', 'pembayaran');

        $fields = collect($data['fields'] ?? [])
            ->filter(fn ($field) => ! empty($field['enabled']))
            ->map(fn ($field) => [
                'key'      => $field['key'],
                'label'    => $field['label'],
                'type'     => $field['type'],
                'required' => ! empty($field['required']),
            ])
            ->values()
            ->all();

        $this->settings->set('payment_form_fields', $fields ?: config('zyura.payment_form_fields'), 'array', 'pembayaran');
        $this->settings->forget();

        return back()->with('success', 'Pengaturan pembayaran disimpan.');
    }

    public function uploadQris(Request $request)
    {
        $request->validate([
            'qris_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $old = $this->settings->get('qris_image');

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        $path = $request->file('qris_image')->store('qris', 'public');
        $this->settings->set('qris_image', $path, 'string', 'pembayaran');

        return back()->with('success', 'Gambar QRIS toko diunggah.');
    }
}
