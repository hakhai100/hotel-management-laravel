<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\HotelSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class HotelContactController extends Controller
{
    public function index(Request $request)
    {
        $hotelSetting = HotelSetting::first();
        $user = $request->user();
        $roleName = $user->role_name ?? '';
        $isStaff = in_array($roleName, ['Admin', 'Cashier'], true);

        $messages = collect();
        $myMessages = collect();

        if (Schema::hasTable('contact_messages')) {
            if ($isStaff) {
                $messages = ContactMessage::latest()->paginate(10)->withQueryString();
            } else {
                $myMessages = ContactMessage::where('user_id', $user->id)
                    ->latest()
                    ->paginate(10)
                    ->withQueryString();

                if (Schema::hasColumn('contact_messages', 'customer_seen')) {
                    ContactMessage::where('user_id', $user->id)
                        ->whereNotNull('admin_reply')
                        ->where('customer_seen', false)
                        ->update(['customer_seen' => true]);
                }
            }
        }

        return view('contact.index', compact('hotelSetting', 'messages', 'myMessages', 'isStaff'));
    }

    public function sendMessage(Request $request)
    {
        $validated = $request->validate([
            'sender_name' => ['required', 'string', 'max:150'],
            'sender_phone' => ['nullable', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        if (Schema::hasTable('contact_messages')) {
            $payload = [
                'user_id' => $request->user()->id ?? null,
                'sender_name' => $validated['sender_name'],
                'sender_phone' => $validated['sender_phone'] ?? null,
                'subject' => $validated['subject'],
                'message' => $validated['message'],
                'status' => 'UNREAD',
            ];

            if (Schema::hasColumn('contact_messages', 'customer_seen')) {
                $payload['customer_seen'] = true;
            }

            ContactMessage::create($payload);
        }

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record(
                'CONTACT_MESSAGE',
                "Message from {$validated['sender_name']} ({$validated['sender_phone']}): [{$validated['subject']}] {$validated['message']}"
            );
        }

        return back()->with('success', 'សាររបស់អ្នកត្រូវបានផ្ញើទៅកាន់សណ្ឋាគារដោយជោគជ័យ!');
    }

    public function replyMessage(Request $request, ContactMessage $contactMessage)
    {
        $user = $request->user();
        $roleName = $user->role_name ?? '';
        if (!in_array($roleName, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'max:2000'],
        ]);

        $replierLabel = ($user->name ?? 'Staff') . ' (' . $roleName . ')';

        $updateData = [
            'admin_reply' => $validated['admin_reply'],
            'replied_by' => $replierLabel,
            'replied_at' => now(),
            'status' => 'REPLIED',
        ];

        if (Schema::hasColumn('contact_messages', 'customer_seen')) {
            $updateData['customer_seen'] = false;
        }

        $contactMessage->update($updateData);

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record(
                'CONTACT_REPLIED',
                "{$replierLabel} replied to {$contactMessage->sender_name} on [{$contactMessage->subject}]: {$validated['admin_reply']}",
                $contactMessage
            );
        }

        return back()->with('success', 'បានផ្ញើការឆ្លើយតបទៅកាន់ ' . $contactMessage->sender_name . ' រួចរាល់។');
    }

    public function markRead(Request $request, ContactMessage $contactMessage)
    {
        $roleName = $request->user()->role_name ?? '';
        if (!in_array($roleName, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        $nextStatus = $contactMessage->status === 'UNREAD' ? 'READ' : 'UNREAD';
        $contactMessage->update(['status' => $nextStatus]);

        return back()->with('success', 'បានប្តូរស្ថានភាពសារទៅ ' . $nextStatus . '។');
    }

    public function destroyMessage(Request $request, ContactMessage $contactMessage)
    {
        $roleName = $request->user()->role_name ?? '';
        if (!in_array($roleName, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        $contactMessage->delete();

        return back()->with('success', 'បានលុបសាររួចរាល់។');
    }

    public function updateLinks(Request $request)
    {
        if (($request->user()->role_name ?? '') !== 'Admin') {
            abort(403);
        }

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:50'],
            'telegram_url' => ['nullable', 'string', 'max:255'],
            'facebook_url' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:150'],
        ]);

        $setting = HotelSetting::firstOrCreate([]);
        $setting->update($validated);

        return back()->with('success', 'បានរក្សាទុកព័ត៌មានទំនាក់ទំនង (Telegram / Facebook / Phone) រួចរាល់។');
    }
}