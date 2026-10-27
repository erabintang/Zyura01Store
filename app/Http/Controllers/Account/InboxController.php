<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InboxController extends Controller
{
    public function chats(Request $request): View
    {
        $conversations = $request->user()->conversations()
            ->with(['store', 'product'])
            ->latest('updated_at')
            ->get();

        return view('account.inbox.chats', [
            'conversations' => $conversations,
        ]);
    }

    public function start(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'exists:products,id'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $conversation = Conversation::firstOrCreate([
            'user_id' => $request->user()->id,
            'store_id' => $store->id,
            'product_id' => $validated['product_id'] ?? null,
        ], [
            'subject' => 'Tanya produk',
        ]);

        if (! empty($validated['message'])) {
            $conversation->messages()->create([
                'sender_id' => $request->user()->id,
                'body' => $validated['message'],
                'is_read' => false,
            ]);
            $conversation->touch();
        }

        return redirect()->route('account.inbox.chat', $conversation)
            ->with('status', 'Percakapan dengan penjual dibuka.');
    }

    public function chat(Request $request, Conversation $conversation): View
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);

        $conversation->load(['store', 'product', 'messages.sender']);

        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return view('account.inbox.chat', [
            'conversations' => $request->user()->conversations()->with(['store', 'product'])->latest('updated_at')->get(),
            'conversation' => $conversation,
        ]);
    }

    public function send(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:1000'],
        ], [
            'body.required' => 'Tulis pesan terlebih dahulu.',
            'body.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $validated['body'],
            'is_read' => false,
        ]);

        $conversation->touch();

        return redirect()->route('account.inbox.chat', $conversation)
            ->with('status', 'Pesan terkirim.');
    }

    public function reviews(Request $request): View
    {
        return view('account.inbox.reviews', [
            'reviews' => $request->user()->reviews()
                ->with(['product.store', 'product.images'])
                ->latest()
                ->paginate(10),
        ]);
    }
}
