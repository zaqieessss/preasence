<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $leaveRequests = LeaveRequest::with('reviewer')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (LeaveRequest $leave) => $this->formatLeave($leave));

        $corrections = AttendanceCorrection::with('reviewer')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (AttendanceCorrection $corr) => [
                'id' => $corr->id,
                'date' => $corr->date?->toDateString(),
                'date_label' => $corr->date?->translatedFormat('d M Y'),
                'requested_check_in' => $corr->requested_check_in_at?->format('H:i'),
                'requested_check_out' => $corr->requested_check_out_at?->format('H:i'),
                'reason' => $corr->reason,
                'status' => $corr->status,
                'review_note' => $corr->review_note,
            ]);

        return response()->json([
            'leave_requests' => $leaveRequests,
            'corrections' => $corrections,
        ]);
    }

    public function storeLeave(Request $request): JsonResponse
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

        $leave = LeaveRequest::create([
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

        return response()->json([
            'message' => 'Pengajuan izin/sakit berhasil dikirim dan menunggu persetujuan Admin.',
            'leave_request' => $this->formatLeave($leave),
        ], 201);
    }

    public function uploadLeaveAttachment(Request $request, LeaveRequest $leaveRequest): JsonResponse
    {
        abort_if($leaveRequest->user_id !== $request->user()->id, 403);

        if ($leaveRequest->status === 'rejected') {
            return response()->json([
                'message' => 'Pengajuan yang sudah ditolak tidak dapat diunggah lampirannya.',
            ], 422);
        }

        $request->validate([
            'attachment' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        if ($leaveRequest->attachment_path) {
            Storage::disk('public')->delete($leaveRequest->attachment_path);
        }

        $path = $request->file('attachment')->store('leave-attachments', 'public');
        $leaveRequest->update(['attachment_path' => $path]);

        return response()->json([
            'message' => 'Surat / bukti lampiran berhasil diunggah.',
            'leave_request' => $this->formatLeave($leaveRequest->fresh()),
        ]);
    }

    public function storeCorrection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'requested_check_in' => ['nullable', 'date_format:H:i'],
            'requested_check_out' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if (empty($validated['requested_check_in']) && empty($validated['requested_check_out'])) {
            return response()->json([
                'message' => 'Isi minimal jam masuk atau jam pulang yang ingin dikoreksi.',
            ], 422);
        }

        $date = Carbon::parse($validated['date']);
        $attendance = Attendance::where('user_id', $request->user()->id)
            ->whereDate('date', $date->toDateString())
            ->first();

        $corr = AttendanceCorrection::create([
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

        return response()->json([
            'message' => 'Pengajuan koreksi absen berhasil dikirim dan menunggu persetujuan Admin.',
            'correction' => [
                'id' => $corr->id,
                'date' => $corr->date?->toDateString(),
                'status' => $corr->status,
            ],
        ], 201);
    }

    private function formatLeave(LeaveRequest $leave): array
    {
        return [
            'id' => $leave->id,
            'type' => $leave->type,
            'is_half_day' => (bool) $leave->is_half_day,
            'start_date' => $leave->start_date?->toDateString(),
            'end_date' => $leave->end_date?->toDateString(),
            'date_label' => $leave->is_half_day
                ? $leave->start_date?->format('d M Y')
                : $leave->start_date?->format('d M Y').' – '.$leave->end_date?->format('d M Y'),
            'time_range' => $leave->formattedTimeRange(),
            'reason' => $leave->reason,
            'attachment_url' => $leave->attachment_path ? url(Storage::url($leave->attachment_path)) : null,
            'has_attachment' => (bool) $leave->attachment_path,
            'status' => $leave->status,
            'review_note' => $leave->review_note,
        ];
    }
}
