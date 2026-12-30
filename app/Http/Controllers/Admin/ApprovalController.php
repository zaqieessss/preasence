<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->get('tab', 'checkins');
        $status = $request->get('status', 'pending');

        $checkins = Attendance::with(['user', 'officeLocation', 'approver'])
            ->when($status !== 'all', fn ($q) => $q->where('approval_status', $status))
            ->orderByDesc('date')
            ->orderByDesc('check_in_at')
            ->paginate(25, ['*'], 'checkins_page')
            ->withQueryString();

        $checkouts = Attendance::with(['user', 'officeLocation', 'checkoutApprover'])
            ->whereNotNull('check_out_at')
            ->when($status !== 'all', fn ($q) => $q->where('checkout_approval_status', $status))
            ->orderByDesc('date')
            ->orderByDesc('check_out_at')
            ->paginate(25, ['*'], 'checkouts_page')
            ->withQueryString();

        $leaveRequests = LeaveRequest::with(['user', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(25, ['*'], 'leaves_page')
            ->withQueryString();

        $corrections = AttendanceCorrection::with(['user', 'attendance', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(25, ['*'], 'corrections_page')
            ->withQueryString();

        $overtimeRequests = OvertimeRequest::with(['user', 'attendance', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('date')
            ->latest()
            ->paginate(25, ['*'], 'overtimes_page')
            ->withQueryString();

        $pendingCheckinsCount = Attendance::where('approval_status', 'pending')->count();
        $pendingCheckoutsCount = Attendance::whereNotNull('check_out_at')->where('checkout_approval_status', 'pending')->count();
        $pendingLeavesCount = LeaveRequest::where('status', 'pending')->count();
        $pendingCorrectionsCount = AttendanceCorrection::where('status', 'pending')->count();
        $pendingOvertimesCount = OvertimeRequest::where('status', 'pending')->count();

        return view('admin.approvals.index', compact(
            'tab',
            'status',
            'checkins',
            'checkouts',
            'leaveRequests',
            'corrections',
            'overtimeRequests',
            'pendingCheckinsCount',
            'pendingCheckoutsCount',
            'pendingLeavesCount',
            'pendingCorrectionsCount',
            'pendingOvertimesCount'
        ));
    }

    public function reviewCheckin(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'approval_note' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = DB::transaction(function () use ($request, $attendance, $validated): bool {
            $locked = Attendance::whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            if ($locked->approval_status !== 'pending') {
                return false;
            }

            $locked->update([
                'approval_status' => $validated['decision'],
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'approval_note' => $validated['approval_note'] ?? null,
            ]);

            if ($validated['decision'] === 'rejected') {
                OvertimeRequest::where('attendance_id', $locked->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'rejected',
                        'reviewed_by' => $request->user()->id,
                        'reviewed_at' => now(),
                        'review_note' => 'Ditolak otomatis karena check-in presensi ditolak.',
                    ]);
            }

            return true;
        });

        if (! $updated) {
            return back()->withErrors([
                'approval' => 'Check-in ini sudah diverifikasi sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        return back()->with('success', 'Status persetujuan check-in berhasil diperbarui.');
    }

    public function reviewCheckout(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'approval_note' => ['nullable', 'string', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($request, $attendance, $validated): string {
            $locked = Attendance::whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            if (! $locked->check_out_at) {
                return 'no_checkout';
            }
            if (($locked->checkout_approval_status ?? 'pending') !== 'pending') {
                return 'already_reviewed';
            }

            $locked->update([
                'checkout_approval_status' => $validated['decision'],
                'checkout_approved_by' => $request->user()->id,
                'checkout_approved_at' => now(),
                'checkout_approval_note' => $validated['approval_note'] ?? null,
            ]);

            return 'ok';
        });

        if ($result === 'no_checkout') {
            return back()->withErrors([
                'approval' => 'Peserta belum melakukan check-out.',
            ]);
        }

        if ($result === 'already_reviewed') {
            return back()->withErrors([
                'approval' => 'Check-out ini sudah diverifikasi sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        return back()->with('success', 'Status persetujuan check-out berhasil diperbarui.');
    }

    public function reviewLeave(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = DB::transaction(function () use ($request, $leaveRequest, $validated): bool {
            $locked = LeaveRequest::whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return false;
            }

            $locked->update([
                'status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'] ?? null,
            ]);

            if ($validated['decision'] === 'approved' && $locked->is_half_day) {
                $this->recalculateAttendanceAfterHalfDayLeave($locked);
            }

            return true;
        });

        if (! $updated) {
            return back()->withErrors([
                'approval' => 'Pengajuan izin/sakit ini sudah diverifikasi sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        return back()->with('success', 'Status pengajuan berhasil diperbarui.');
    }

    public function reviewCorrection(Request $request, AttendanceCorrection $correction): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $processed = DB::transaction(function () use ($request, $correction, $validated): bool {
            $locked = AttendanceCorrection::whereKey($correction->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return false;
            }

            $this->applyCorrectionDecision(
                $locked,
                $request->user()->id,
                $validated['decision'],
                $validated['review_note'] ?? null
            );

            return true;
        });

        if (! $processed) {
            return back()->withErrors([
                'approval' => 'Pengajuan koreksi ini sudah diverifikasi sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        return back()->with('success', 'Koreksi absensi berhasil diproses.');
    }

    public function reviewOvertime(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $statusResult = DB::transaction(function () use ($request, $overtimeRequest, $validated): string {
            $locked = OvertimeRequest::whereKey($overtimeRequest->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return 'already_reviewed';
            }

            if ($validated['decision'] === 'approved' && ! $locked->proof_attachment) {
                return 'missing_proof';
            }

            $locked->update([
                'status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'] ?? null,
            ]);

            return 'ok';
        });

        if ($statusResult === 'already_reviewed') {
            return back()->withErrors([
                'approval' => 'Pengajuan lembur ini sudah diverifikasi sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        if ($statusResult === 'missing_proof') {
            return back()->withErrors([
                'approval' => 'Pengajuan lembur belum dapat di-approve sebelum bukti chat WA atasan diunggah.',
            ]);
        }

        return back()->with('success', 'Status pengajuan lembur berhasil diperbarui.');
    }

    public function updateOvertimeTimes(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $editField = $request->input('edit_field', 'both');
        if (! in_array($editField, ['in', 'out', 'both'], true)) {
            $editField = 'both';
        }

        $validated = $request->validate([
            'edit_field' => ['nullable', 'in:in,out,both'],
            'check_in_time' => [$editField === 'out' ? 'nullable' : 'required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'check_out_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
        ], [
            'check_in_time.required' => 'Jam mulai lembur wajib diisi.',
            'check_in_time.regex' => 'Format jam mulai harus HH:MM.',
            'check_out_time.regex' => 'Format jam selesai harus HH:MM.',
        ]);

        $dateBase = $overtimeRequest->date->copy();
        $newStart = $overtimeRequest->check_in_at?->copy()
            ?? ($overtimeRequest->start_time ? $dateBase->copy()->setTimeFromTimeString($overtimeRequest->start_time) : null);

        if ($editField !== 'out') {
            $startStr = strlen($validated['check_in_time']) === 5
                ? $validated['check_in_time'].':00'
                : $validated['check_in_time'];
            $newStart = $dateBase->copy()->setTimeFromTimeString($startStr);
        }

        $newEnd = $overtimeRequest->check_out_at?->copy();
        if ($editField !== 'in') {
            $rawEnd = trim((string) ($validated['check_out_time'] ?? ''));
            if ($rawEnd !== '') {
                $endStr = strlen($rawEnd) === 5 ? $rawEnd.':00' : $rawEnd;
                $newEnd = $dateBase->copy()->setTimeFromTimeString($endStr);
            } else {
                $newEnd = null;
            }
        }

        if ($newStart && $newEnd && $newEnd->lt($newStart)) {
            return back()->withErrors([
                'check_out_time' => 'Jam selesai lembur tidak boleh lebih awal dari jam mulai lembur.',
            ]);
        }

        $overtimeMinutes = ($newStart && $newEnd)
            ? max(0, (int) $newStart->diffInMinutes($newEnd))
            : 0;

        $now = now();
        $payload = [
            'start_time' => $newStart?->format('H:i:s'),
            'check_in_at' => $newStart,
            'check_out_at' => $newEnd,
            'overtime_minutes' => $overtimeMinutes,
        ];

        if ($editField === 'in' || $editField === 'both') {
            $payload['start_time_edited_at'] = $now;
        }
        if ($editField === 'out' || $editField === 'both') {
            $payload['end_time_edited_at'] = $now;
        }

        $overtimeRequest->update($payload);

        return back()->with('success', 'Jam lembur berhasil diperbarui dan durasi lembur telah dihitung ulang otomatis.');
    }

    public function bulkReview(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tab' => ['required', 'in:checkins,checkouts,leaves,corrections,overtime'],
            'decision' => ['required', 'in:approved,rejected'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $reviewerId = $request->user()->id;
        $decision = $validated['decision'];
        $ids = $validated['ids'];
        $processed = 0;

        if ($validated['tab'] === 'checkins') {
            $processed = Attendance::whereIn('id', $ids)
                ->where('approval_status', 'pending')
                ->update([
                    'approval_status' => $decision,
                    'approved_by' => $reviewerId,
                    'approved_at' => now(),
                ]);
        } elseif ($validated['tab'] === 'checkouts') {
            $processed = Attendance::whereIn('id', $ids)
                ->whereNotNull('check_out_at')
                ->where('checkout_approval_status', 'pending')
                ->update([
                    'checkout_approval_status' => $decision,
                    'checkout_approved_by' => $reviewerId,
                    'checkout_approved_at' => now(),
                ]);
        } elseif ($validated['tab'] === 'leaves') {
            $leaves = LeaveRequest::whereIn('id', $ids)
                ->where('status', 'pending')
                ->get();

            foreach ($leaves as $leave) {
                $leave->update([
                    'status' => $decision,
                    'reviewed_by' => $reviewerId,
                    'reviewed_at' => now(),
                ]);
                if ($decision === 'approved' && $leave->is_half_day) {
                    $this->recalculateAttendanceAfterHalfDayLeave($leave);
                }
                $processed++;
            }
        } elseif ($validated['tab'] === 'overtime') {
            $processed = OvertimeRequest::whereIn('id', $ids)
                ->where('status', 'pending')
                ->when($decision === 'approved', fn ($q) => $q->whereNotNull('proof_attachment'))
                ->update([
                    'status' => $decision,
                    'reviewed_by' => $reviewerId,
                    'reviewed_at' => now(),
                ]);
        } else {
            DB::transaction(function () use ($ids, $reviewerId, $decision, &$processed): void {
                $corrections = AttendanceCorrection::whereIn('id', $ids)
                    ->where('status', 'pending')
                    ->get();

                foreach ($corrections as $correction) {
                    $this->applyCorrectionDecision($correction, $reviewerId, $decision, null);
                    $processed++;
                }
            });
        }

        if ($processed === 0) {
            return back()->withErrors(['approval' => 'Tidak ada item pending yang dapat diproses.']);
        }

        $actionLabel = $decision === 'approved' ? 'disetujui' : 'ditolak';

        return back()->with('success', "{$processed} item berhasil {$actionLabel} secara massal.");
    }

    private function applyCorrectionDecision(
        AttendanceCorrection $correction,
        int $reviewerId,
        string $decision,
        ?string $reviewNote
    ): void {
        $correction->update([
            'status' => $decision,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now(),
            'review_note' => $reviewNote,
        ]);

        if ($decision === 'approved') {
            $attendance = $correction->attendance ?? Attendance::firstOrNew([
                'user_id' => $correction->user_id,
                'date' => $correction->date->toDateString(),
            ]);

            if ($correction->requested_check_in_at) {
                $attendance->check_in_at = $correction->requested_check_in_at;
                $policy = $correction->user?->workPolicy ?? \App\Models\WorkPolicy::first();
                $dateBase = $correction->date->copy();
                $startTime = LeaveRequest::effectiveCheckInStartTime(
                    $correction->user_id,
                    $dateBase,
                    $policy?->start_time ?? '08:00:00'
                );
                $onTimeCutoff = $startTime->copy()->addSeconds(59);
                $checkInCarbon = Carbon::parse($correction->requested_check_in_at);

                if ($checkInCarbon->lte($onTimeCutoff)) {
                    $attendance->check_in_status = 'on_time';
                    $attendance->late_minutes = 0;
                } else {
                    $attendance->check_in_status = 'late';
                    $attendance->late_minutes = max(1, (int) $startTime->diffInMinutes($checkInCarbon));
                }
                $attendance->used_grace_tolerance = false;
            }
            if ($correction->requested_check_out_at) {
                $attendance->check_out_at = $correction->requested_check_out_at;
            }
            if ($attendance->check_in_at && $attendance->check_out_at) {
                $inAt = Carbon::parse($attendance->check_in_at);
                $outAt = Carbon::parse($attendance->check_out_at);
                $attendance->work_duration_minutes = $outAt->gte($inAt)
                    ? (int) $inAt->diffInMinutes($outAt)
                    : 0;
            }

            $attendance->approval_status = 'approved';
            $attendance->approved_by = $reviewerId;
            $attendance->approved_at = now();
            $attendance->is_corrected = true;
            $attendance->save();

            if (! $correction->attendance_id) {
                $correction->update(['attendance_id' => $attendance->id]);
            }
        }
    }

    private function recalculateAttendanceAfterHalfDayLeave(LeaveRequest $leave): void
    {
        $attendance = Attendance::with('user.workPolicy')
            ->where('user_id', $leave->user_id)
            ->whereDate('date', $leave->start_date->toDateString())
            ->first();

        if (! $attendance || ! $attendance->check_in_at) {
            return;
        }

        $policy = $attendance->user?->workPolicy ?? \App\Models\WorkPolicy::first();
        $dateBase = $attendance->date->copy();
        $effectiveStart = LeaveRequest::effectiveCheckInStartTime(
            $attendance->user_id,
            $dateBase,
            $policy?->start_time ?? '08:00:00'
        );
        $onTimeCutoff = $effectiveStart->copy()->addSeconds(59);
        $checkInAt = Carbon::parse($attendance->check_in_at);

        if ($checkInAt->lte($onTimeCutoff)) {
            $attendance->update([
                'check_in_status' => 'on_time',
                'late_minutes' => 0,
                'used_grace_tolerance' => false,
            ]);
        } else {
            $attendance->update([
                'check_in_status' => 'late',
                'late_minutes' => max(1, (int) $effectiveStart->diffInMinutes($checkInAt)),
                'used_grace_tolerance' => false,
            ]);
        }
    }
}
