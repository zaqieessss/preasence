<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\OvertimeWorkflowService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $canOvertime = in_array($user->role, ['magang', 'freelancer'], true);
        $overtimes = OvertimeRequest::with('reviewer')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10, ['*'], 'overtimes_page')
            ->withQueryString();

        return view('worker.requests.index', compact('tab', 'leaveRequests', 'corrections', 'overtimes', 'canOvertime'));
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

        $startDate = Carbon::parse($validated['start_date'])->toDateString();
        $endDate = $isHalfDay ? $startDate : Carbon::parse($validated['end_date'])->toDateString();

        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('leave-attachments', 'public')
            : null;

        $created = DB::transaction(function () use ($request, $validated, $isHalfDay, $startDate, $endDate, $attachmentPath): bool {
            User::whereKey($request->user()->id)->lockForUpdate()->first();

            $overlap = LeaveRequest::where('user_id', $request->user()->id)
                ->where('status', '!=', 'rejected')
                ->whereDate('start_date', '<=', $endDate)
                ->whereDate('end_date', '>=', $startDate)
                ->exists();

            if ($overlap) {
                return false;
            }

            LeaveRequest::create([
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

            return true;
        });

        if (! $created) {
            if ($attachmentPath) {
                Storage::disk('public')->delete($attachmentPath);
            }

            return back()->withErrors([
                'start_date' => 'Anda sudah memiliki pengajuan izin/sakit yang mencakup tanggal tersebut.',
            ])->withInput();
        }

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

        if (! empty($validated['requested_check_in']) && ! empty($validated['requested_check_out']) && $validated['requested_check_out'] <= $validated['requested_check_in']) {
            return back()->withErrors(['requested_check_out' => 'Jam pulang koreksi harus lebih akhir dari jam masuk.'])->withInput();
        }

        $date = Carbon::parse($validated['date']);
        $created = DB::transaction(function () use ($request, $validated, $date): bool {
            User::whereKey($request->user()->id)->lockForUpdate()->first();

            $duplicate = AttendanceCorrection::where('user_id', $request->user()->id)
                ->whereDate('date', $date->toDateString())
                ->where('status', '!=', 'rejected')
                ->exists();

            if ($duplicate) {
                return false;
            }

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

            return true;
        });

        if (! $created) {
            return back()->withErrors([
                'date' => 'Anda sudah memiliki pengajuan koreksi absen untuk tanggal tersebut.',
            ])->withInput();
        }

        return redirect()->route('worker.requests.index', ['tab' => 'corrections'])
            ->with('success', 'Pengajuan koreksi absen berhasil dikirim dan menunggu persetujuan Admin.');
    }

    public function storeOvertime(Request $request, OvertimeWorkflowService $overtimeService): RedirectResponse
    {
        $user = $request->user();
        if (! $overtimeService->isEligible($user)) {
            return redirect()->route('worker.requests.index', ['tab' => 'overtimes'])
                ->withErrors(['overtime' => 'Pengajuan lembur hanya tersedia untuk Magang Hub dan Freelancer.']);
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'supervisor_name' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:1000'],
            'end_time' => ['required', 'date_format:H:i'],
            'proof_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'date.required' => 'Tanggal lembur wajib diisi.',
            'supervisor_name.required' => 'Nama atasan wajib diisi.',
            'reason.required' => 'Alasan lembur wajib diisi.',
            'end_time.required' => 'Estimasi jam selesai lembur wajib diisi.',
        ]);

        $dateStr = Carbon::parse($validated['date'])->toDateString();
        $proofPath = $overtimeService->storeProofAttachment($request, 'proof_attachment');

        $created = DB::transaction(function () use ($user, $dateStr, $validated, $proofPath): bool {
            User::whereKey($user->id)->lockForUpdate()->first();

            $exists = OvertimeRequest::where('user_id', $user->id)
                ->whereDate('date', $dateStr)
                ->where('status', '!=', 'rejected')
                ->exists();

            if ($exists) {
                return false;
            }

            $attendance = Attendance::where('user_id', $user->id)->whereDate('date', $dateStr)->first();

            OvertimeRequest::create([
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

            return true;
        });

        if (! $created) {
            if ($proofPath) {
                Storage::disk('public')->delete($proofPath);
            }

            return redirect()->route('worker.requests.index', ['tab' => 'overtimes'])
                ->withErrors(['date' => 'Anda sudah memiliki pengajuan lembur pada tanggal tersebut.']);
        }

        return redirect()->route('worker.requests.index', ['tab' => 'overtimes'])
            ->with('success', 'Pengajuan lembur berhasil dikirim. Jangan lupa melakukan Foto + GPS Mulai & Selesai Lembur pada tanggal tersebut.');
    }

    public function uploadOvertimeProof(Request $request, OvertimeRequest $overtimeRequest, OvertimeWorkflowService $overtimeService): RedirectResponse
    {
        abort_if($overtimeRequest->user_id !== $request->user()->id, 403);

        if ($overtimeRequest->status === 'rejected') {
            return back()->withErrors(['proof_attachment' => 'Pengajuan lembur yang sudah ditolak tidak dapat diunggah buktinya.']);
        }

        if ($overtimeRequest->isProofExpired()) {
            return back()->withErrors(['proof_attachment' => 'Batas waktu upload bukti lembur (maksimal 3 hari setelah pengajuan) sudah terlewati.']);
        }

        $request->validate([
            'proof_attachment' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'proof_attachment.required' => 'Pilih file screenshot chat WA atasan terlebih dahulu.',
        ]);

        if ($overtimeRequest->proof_attachment) {
            Storage::disk('public')->delete($overtimeRequest->proof_attachment);
        }

        $path = $overtimeService->storeProofAttachment($request, 'proof_attachment');
        $overtimeRequest->update(['proof_attachment' => $path]);

        return back()->with('success', 'Bukti chat WA atasan berhasil diunggah.');
    }
}
