<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContactReplyMail;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $query = ContactMessage::query();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $messages = $query->latest()->paginate(12)->withQueryString();

        return view('admin.messages.index', compact('messages'));
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:unread,read,replied'],
            'admin_reply' => ['nullable', 'string', 'max:3000'],
        ]);

        $message->update([
            'status' => $validated['status'],
            'admin_reply' => $validated['admin_reply'] ?? $message->admin_reply,
            'replied_at' => $validated['status'] === 'replied' ? now() : $message->replied_at,
        ]);

        if ($validated['status'] === 'replied' && filled($message->admin_reply)) {
            try {
                Mail::to($message->email)->send(new ContactReplyMail($message));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Message updated.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }
}
