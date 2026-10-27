<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BankAccountController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.banks', [
            'accounts' => $request->user()->bankAccounts()->latest()->get(),
            'banks' => config('smexpo.banks'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bank_name' => ['required', Rule::in(config('smexpo.banks'))],
            'account_number' => ['required', 'digits_between:6,20'],
            'account_holder' => ['required', 'string', 'min:3', 'max:100'],
        ], [
            'bank_name.required' => 'Pilih bank terlebih dahulu.',
            'bank_name.in' => 'Bank yang dipilih belum didukung.',
            'account_number.required' => 'Nomor rekening wajib diisi.',
            'account_number.digits_between' => 'Nomor rekening harus berupa 6-20 digit angka.',
            'account_holder.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        $isFirst = $request->user()->bankAccounts()->count() === 0;

        $request->user()->bankAccounts()->create([
            ...$validated,
            'account_holder' => strtoupper($validated['account_holder']),
            'is_primary' => $isFirst,
        ]);

        return back()->with('status', 'Rekening bank berhasil ditambahkan.');
    }

    public function destroy(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        abort_unless($bankAccount->user_id === $request->user()->id, 403);

        $bankAccount->delete();

        return back()->with('status', 'Rekening bank dihapus.');
    }
}
