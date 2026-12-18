<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->get('tab', 'leaves');

        $leaveRequests = LeaveRequest::with('reviewer')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10, ['*'], 'leaves_page')
            ->withQueryString();

        $corrections = AttendanceCorrection::with('reviewer')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10, ['*'], 'corrections_page')
            ->withQueryString();

        return view('worker.requests.index', compact('tab', 'leaveRequests', 'corrections'));
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $isHalfDay = $request->boolean('is_half_day');

        $rules = [
            'type' => ['required', 'in:sick,permit'],
            'is_half_day' => ['nullable', 'boolean'],
            'start_date' => ['required', 'date'],
            'end_date' => $isHalfDay ? ['nullable', 'date'] : ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ];

        if ($isHalfDay) {
            $rules['start_time'] = ['required', 'date_format:H:i'];
            $rules['end_time'] = ['required', 'date_format:H:i', 'after:start_time'];
        }

        $validated = $request->validate($rules, [
            'start_time.required' => 'Jam mulai wajib diisi untuk izin setengah hari.',
            'end_time.required' => 'Jam selesai wajib diisi untuk izin setengah hari.',
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ]);

        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('leave-attachments', 'public')
            : null;

        LeaveRequest::create([
            'user_id' => $request->user()->id,
            'type' => $validated['type'],
            'is_half_day' => $isHalfDay,
            'start_date' => $validated['start_date'],
            'end_date' => $isHalfDay ? $validated['start_date'] : $validated['end_date'],
            'start_time' => $isHalfDay ? $validated['start_time'] : null,
            'end_time' => $isHalfDay ? $validated['end_time'] : null,
            'reason' => $validated['reason'],
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        return redirect()->route('worker.requests.index', ['tab' => 'leaves'])
            ->with('success', 'Pengajuan izin/sakit berhasil dikirim dan menunggu persetujuan Admin.');
    }

    public function uploadLeaveAttachment(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_if($leaveRequest->user_id !== $request->user()->id, 403);

        if ($leaveRequest->status === 'rejected') {
            return redirect()->route('worker.requests.index', ['tab' => 'leaves'])
                ->withErrors(['attachment' => 'Pengajuan yang sudah ditolak tidak dapat diunggah lampirannya.']);
        }

        $request->validate([
            'attachment' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [
            'attachment.required' => 'Pilih file surat sakit / bukti terlebih dahulu.',
        ]);

        if ($leaveRequest->attachment_path) {
            Storage::disk('public')->delete($leaveRequest->attachment_path);
        }

        $path = $request->file('attachment')->store('leave-attachments', 'public');

        $leaveRequest->update([
            'attachment_path' => $path,
        ]);

        return redirect()->route('worker.requests.index', ['tab' => 'leaves'])
            ->with('success', 'Surat / bukti lampiran berhasil diunggah.');
    }

    public function storeCorrection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'requested_check_in' => ['nullable', 'date_format:H:i'],
            'requested_check_out' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if (empty($validated['requested_check_in']) && empty($validated['requested_check_out'])) {
            return back()->withErrors(['requested_check_in' => 'Isi minimal jam masuk atau jam pulang yang ingin dikoreksi.']);
        }

        $date = Carbon::parse($validated['date']);
        $attendance = Attendance::where('user_id', $request->user()->id)
            ->whereDate('date', $date->toDateString())
            ->first();

        AttendanceCorrection::create([
            'user_id' => $request->user()->id,
            'attendance_id' => $attendance?->id,
            'date' => $date->toDateString(),
            'requested_check_in_at' => ! empty($validated['requested_check_in'])
                ? $date->copy()->setTimeFromTimeString($validated['requested_check_in'])
                : null,
            'requested_check_out_at' => ! empty($validated['requested_check_out'])
                ? $date->copy()->setTimeFromTimeString($validated['requested_check_out'])
                : null,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()->route('worker.requests.index', ['tab' => 'corrections'])
            ->with('success', 'Pengajuan koreksi absen berhasil dikirim dan menunggu persetujuan Admin.');
    }
}
