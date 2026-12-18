<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(FcmService $fcm): View
    {
        $workers = User::whereIn('role', ['pkl', 'magang', 'freelancer'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'fcm_token']);

        $registeredCount = $workers->filter(fn (User $u) => ! empty($u->fcm_token))->count();
        $isConfigured = $fcm->isConfigured();
        $history = PushNotification::with('sender')->latest()->limit(5)->get();

        return view('admin.notifications.index', compact(
            'workers',
            'registeredCount',
            'isConfigured',
            'history'
        ));
    }

    public function send(Request $request, FcmService $fcm): RedirectResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', 'in:all,role,user'],
            'target_role' => ['required_if:target_type,role', 'nullable', 'in:pkl,magang,freelancer'],
            'target_user_id' => ['required_if:target_type,user', 'nullable', 'exists:users,id'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:500'],
        ]);

        $query = User::whereIn('role', ['pkl', 'magang', 'freelancer'])->where('is_active', true);
        $targetValue = null;

        if ($validated['target_type'] === 'role') {
            $query->where('role', $validated['target_role']);
            $targetValue = $validated['target_role'];
        } elseif ($validated['target_type'] === 'user') {
            $query->where('id', $validated['target_user_id']);
            $targetValue = (string) $validated['target_user_id'];
        }

        $users = $query->get();
        $stats = $fcm->sendToUsers($users, $validated['title'], $validated['body'], [
            'type' => 'custom_admin',
        ]);

        PushNotification::create([
            'sent_by' => $request->user()->id,
            'target_type' => $validated['target_type'],
            'target_value' => $targetValue,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'recipients_count' => $stats['recipients'],
            'sent_count' => $stats['sent'],
            'failed_count' => $stats['failed'],
        ]);

        if (! $fcm->isConfigured()) {
            return redirect()->route('admin.notifications.index')
                ->with('success', 'Notifikasi tercatat, namun Firebase Service Account (storage/app/firebase-credentials.json) belum dipasang untuk pengiriman FCM.');
        }

        return redirect()->route('admin.notifications.index')
            ->with('success', "Notifikasi dikirim: {$stats['sent']} berhasil, {$stats['failed']} gagal (dari {$stats['recipients']} perangkat terdaftar).");
    }
}
