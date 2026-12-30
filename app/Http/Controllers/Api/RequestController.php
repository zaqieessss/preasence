<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\OvertimeWorkflowService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $canOvertime = in_array($user->role, ['magang', 'freelancer'], true);
        $overtimes = $canOvertime
            ? OvertimeRequest::where('user_id', $user->id)
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (OvertimeRequest $ot) => [
                    'id' => $ot->id,
                    'date' => $ot->date?->toDateString(),
                    'date_label' => $ot->date?->translatedFormat('d M Y'),
                    'start_time' => $ot->check_in_at?->format('H:i') ?? ($ot->start_time ? substr((string) $ot->start_time, 0, 5) : null),
                    'estimated_end_time' => $ot->end_time ? substr((string) $ot->end_time, 0, 5) : null,
                    'end_time' => $ot->check_out_at?->format('H:i'),
                    'overtime_minutes' => (int) $ot->overtime_minutes,
                    'supervisor_name' => $ot->supervisor_name,
                    'reason' => $ot->reason,
                    'proof_url' => $ot->proof_attachment ? url(Storage::url($ot->proof_attachment)) : null,
                    'has_proof' => (bool) $ot->proof_attachment,
                    'proof_expired' => $ot->isProofExpired(),
                    'proof_days_remaining' => $ot->proofDaysRemaining(),
                    'status' => $ot->status,
                    'review_note' => $ot->review_note,
                ])
            : collect();

        return response()->json([
            'can_overtime' => $canOvertime,
            'leave_requests' => $leaveRequests,
            'corrections' => $corrections,
            'overtime_requests' => $overtimes,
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

        $startDate = Carbon::parse($validated['start_date'])->toDateString();
        $endDate = $isHalfDay ? $startDate : Carbon::parse($validated['end_date'])->toDateString();

        $attachmentPath = null;
        $leave = DB::transaction(function () use ($request, $validated, $isHalfDay, $startDate, $endDate, &$attachmentPath): ?LeaveRequest {
            User::whereKey($request->user()->id)->lockForUpdate()->first();

            $overlap = LeaveRequest::where('user_id', $request->user()->id)
                ->where('status', '!=', 'rejected')
                ->whereDate('start_date', '<=', $endDate)
                ->whereDate('end_date', '>=', $startDate)
                ->exists();

            if ($overlap) {
                return null;
            }

            $attachmentPath = $request->hasFile('attachment')
                ? $request->file('attachment')->store('leave-attachments', 'public')
                : null;

            return LeaveRequest::create([
                'user_id' => $request->user()->id,
                'type' => $validated['type'],
                'is_half_day' => $isHalfDay,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'start_time' => $isHalfDay ? $validated['start_time'] : null,
                'end_time' => $isHalfDay ? $validated['end_time'] : null,
                'reason' => $validated['reason'],
                'attachment_path' => $attachmentPath,
                'status' => 'pending',
            ]);
        });

        if (! $leave) {
            return response()->json([
                'message' => 'Anda sudah memiliki pengajuan izin/sakit yang mencakup tanggal tersebut.',
            ], 422);
        }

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

        if (! empty($validated['requested_check_in']) && ! empty($validated['requested_check_out']) && $validated['requested_check_out'] <= $validated['requested_check_in']) {
            return response()->json([
                'message' => 'Jam pulang koreksi harus lebih akhir dari jam masuk.',
            ], 422);
        }

        $date = Carbon::parse($validated['date']);
        $corr = DB::transaction(function () use ($request, $validated, $date): ?AttendanceCorrection {
            User::whereKey($request->user()->id)->lockForUpdate()->first();

            $duplicate = AttendanceCorrection::where('user_id', $request->user()->id)
                ->whereDate('date', $date->toDateString())
                ->where('status', '!=', 'rejected')
                ->exists();

            if ($duplicate) {
                return null;
            }

            $attendance = Attendance::where('user_id', $request->user()->id)
                ->whereDate('date', $date->toDateString())
                ->first();

            return AttendanceCorrection::create([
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
        });

        if (! $corr) {
            return response()->json([
                'message' => 'Anda sudah memiliki pengajuan koreksi absen untuk tanggal tersebut.',
            ], 422);
        }

        return response()->json([
            'message' => 'Pengajuan koreksi absen berhasil dikirim dan menunggu persetujuan Admin.',
            'correction' => [
                'id' => $corr->id,
                'date' => $corr->date?->toDateString(),
                'status' => $corr->status,
            ],
        ], 201);
    }

    public function storeOvertime(Request $request, OvertimeWorkflowService $overtimeService): JsonResponse
    {
        $user = $request->user();
        if (! $overtimeService->isEligible($user)) {
            return response()->json(['message' => 'Pengajuan lembur hanya tersedia untuk Magang Hub dan Freelancer.'], 422);
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'supervisor_name' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:1000'],
            'end_time' => ['required', 'date_format:H:i'],
            'proof_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $dateStr = Carbon::parse($validated['date'])->toDateString();

        $overtime = DB::transaction(function () use ($request, $user, $validated, $dateStr, $overtimeService): ?OvertimeRequest {
            User::whereKey($user->id)->lockForUpdate()->first();

            $exists = OvertimeRequest::where('user_id', $user->id)
                ->whereDate('date', $dateStr)
                ->where('status', '!=', 'rejected')
                ->exists();

            if ($exists) {
                return null;
            }

            $attendance = Attendance::where('user_id', $user->id)->whereDate('date', $dateStr)->first();
            $proofPath = $overtimeService->storeProofAttachment($request, 'proof_attachment');

            return OvertimeRequest::create([
                'user_id' => $user->id,
                'attendance_id' => $attendance?->id,
                'date' => $dateStr,
                'start_time' => null,
                'end_time' => $validated['end_time'].':00',
                'overtime_minutes' => 0,
                'reason' => $validated['reason'],
                'supervisor_name' => $validated['supervisor_name'],
                'proof_attachment' => $proofPath,
                'proof_deadline_at' => now()->addDays(3)->endOfDay(),
                'status' => 'pending',
            ]);
        });

        if (! $overtime) {
            return response()->json(['message' => 'Anda sudah memiliki pengajuan lembur pada tanggal tersebut.'], 422);
        }

        return response()->json([
            'message' => 'Pengajuan lembur berhasil dikirim.',
            'overtime_id' => $overtime->id,
        ], 201);
    }

    public function uploadOvertimeProof(Request $request, OvertimeRequest $overtimeRequest, OvertimeWorkflowService $overtimeService): JsonResponse
    {
        abort_if($overtimeRequest->user_id !== $request->user()->id, 403);

        if ($overtimeRequest->status === 'rejected') {
            return response()->json(['message' => 'Pengajuan lembur yang ditolak tidak dapat diunggah buktinya.'], 422);
        }

        if ($overtimeRequest->isProofExpired()) {
            return response()->json(['message' => 'Batas waktu upload bukti lembur (3 hari) sudah terlewati.'], 422);
        }

        $request->validate([
            'proof_attachment' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        if ($overtimeRequest->proof_attachment) {
            Storage::disk('public')->delete($overtimeRequest->proof_attachment);
        }

        $path = $overtimeService->storeProofAttachment($request, 'proof_attachment');
        $overtimeRequest->update(['proof_attachment' => $path]);

        return response()->json(['message' => 'Bukti chat WA atasan berhasil diunggah.']);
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
