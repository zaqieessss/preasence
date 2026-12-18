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
            ->limit(15)
            ->get();

        $leaveRequests = LeaveRequest::with(['user', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->limit(15)
            ->get();

        $corrections = AttendanceCorrection::with(['user', 'attendance', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->limit(15)
            ->get();

        $overtimeRequests = OvertimeRequest::with(['user', 'attendance', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('date')
            ->latest()
            ->limit(15)
            ->get();

        $pendingCheckinsCount = Attendance::where('approval_status', 'pending')->count();
        $pendingLeavesCount = LeaveRequest::where('status', 'pending')->count();
        $pendingCorrectionsCount = AttendanceCorrection::where('status', 'pending')->count();
        $pendingOvertimesCount = OvertimeRequest::where('status', 'pending')->count();

        return view('admin.approvals.index', compact(
            'tab',
            'status',
            'checkins',
            'leaveRequests',
            'corrections',
            'overtimeRequests',
            'pendingCheckinsCount',
            'pendingLeavesCount',
            'pendingCorrectionsCount',
            'pendingOvertimesCount'
        ));
    }

    public function reviewCheckin(Request $request, Attendance $attendance): RedirectResponse
    {
        if ($attendance->approval_status !== 'pending') {
            return back()->withErrors([
                'approval' => 'Check-in ini sudah diverifikasi sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'approval_note' => ['nullable', 'string', 'max:500'],
        ]);

        $attendance->update([
            'approval_status' => $validated['decision'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'approval_note' => $validated['approval_note'] ?? null,
        ]);

        return back()->with('success', 'Status persetujuan check-in berhasil diperbarui.');
    }

    public function reviewLeave(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        if ($leaveRequest->status !== 'pending') {
            return back()->withErrors([
                'approval' => 'Pengajuan izin/sakit ini sudah diverifikasi sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $leaveRequest->update([
            'status' => $validated['decision'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'] ?? null,
        ]);

        return back()->with('success', 'Status pengajuan berhasil diperbarui.');
    }

    public function reviewCorrection(Request $request, AttendanceCorrection $correction): RedirectResponse
    {
        if ($correction->status !== 'pending') {
            return back()->withErrors([
                'approval' => 'Pengajuan koreksi ini sudah diverifikasi sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $correction, $validated): void {
            $this->applyCorrectionDecision(
                $correction,
                $request->user()->id,
                $validated['decision'],
                $validated['review_note'] ?? null
            );
        });

        return back()->with('success', 'Koreksi absensi berhasil diproses.');
    }

    public function reviewOvertime(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        if ($overtimeRequest->status !== 'pending') {
            return back()->withErrors([
                'approval' => 'Pengajuan lembur ini sudah diverifikasi sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $overtimeRequest->update([
            'status' => $validated['decision'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'] ?? null,
        ]);

        return back()->with('success', 'Status pengajuan lembur berhasil diperbarui.');
    }

    public function bulkReview(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tab' => ['required', 'in:checkins,leaves,corrections,overtime'],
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
        } elseif ($validated['tab'] === 'leaves') {
            $processed = LeaveRequest::whereIn('id', $ids)
                ->where('status', 'pending')
                ->update([
                    'status' => $decision,
                    'reviewed_by' => $reviewerId,
                    'reviewed_at' => now(),
                ]);
        } elseif ($validated['tab'] === 'overtime') {
            $processed = OvertimeRequest::whereIn('id', $ids)
                ->where('status', 'pending')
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
                $attendance->check_in_status = $attendance->check_in_status ?? 'on_time';
            }
            if ($correction->requested_check_out_at) {
                $attendance->check_out_at = $correction->requested_check_out_at;
            }
            if ($attendance->check_in_at && $attendance->check_out_at) {
                $attendance->work_duration_minutes = (int) Carbon::parse($attendance->check_in_at)
                    ->diffInMinutes(Carbon::parse($attendance->check_out_at));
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
}
