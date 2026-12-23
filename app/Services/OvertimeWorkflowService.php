<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\OfficeLocation;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Models\WorkPolicy;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OvertimeWorkflowService
{
    public function __construct(
        private readonly ImageCompressionService $imageCompressor,
    ) {}

    public function isEligible(User $user): bool
    {
        return in_array($user->role, ['magang', 'freelancer'], true);
    }

    public function canStartOvertimeOnDate(User $user, Carbon $date, ?Attendance $attendance): ?string
    {
        if (! $this->isEligible($user)) {
            return 'Fitur lembur hanya tersedia untuk Magang Hub dan Freelancer.';
        }

        $user->loadMissing('workPolicy');
        $policy = $user->workPolicy ?? WorkPolicy::first();
        $workingDays = $policy?->working_days ?? [1, 2, 3, 4, 5];
        $calendarEntry = Holiday::whereDate('date', $date)->first();
        $isHoliday = $calendarEntry?->type === 'holiday';
        $isWorkdayOverride = $calendarEntry?->isWorkdayForUser($user) ?? false;
        $isWeekend = ! in_array($date->dayOfWeekIso, $workingDays, true);
        $isWorkingDay = $isWorkdayOverride || (! $isHoliday && ! $isWeekend);

        if ($isWorkingDay && (! $attendance || ! $attendance->check_out_at)) {
            return 'Anda wajib melakukan check-out jam kerja reguler terlebih dahulu sebelum memulai lembur.';
        }

        if ($attendance && $attendance->approval_status !== 'rejected' && ! $attendance->check_out_at) {
            return 'Anda wajib melakukan check-out jam kerja reguler terlebih dahulu sebelum memulai lembur.';
        }

        $alreadyStarted = OvertimeRequest::where('user_id', $user->id)
            ->whereDate('date', $date->toDateString())
            ->where('status', '!=', 'rejected')
            ->whereNotNull('check_in_at')
            ->exists();

        if ($alreadyStarted) {
            return 'Anda sudah memulai/mencatat lembur untuk hari ini.';
        }

        return null;
    }

    public function validateGpsRadius(User $user, float $latitude, float $longitude): ?string
    {
        $user->loadMissing(['workPolicy', 'officeLocation']);
        $policy = $user->workPolicy ?? WorkPolicy::first();
        $office = $user->officeLocation ?? OfficeLocation::where('is_active', true)->first();

        if (($policy?->require_gps_radius ?? true) && $office) {
            $distance = $this->calculateDistanceMeters(
                $office->latitude,
                $office->longitude,
                $latitude,
                $longitude,
            );

            if ($distance > $office->radius_meters) {
                return "Anda berada {$distance}m dari {$office->name} (batas radius {$office->radius_meters}m).";
            }
        }

        return null;
    }

    public function storePhoto(
        Request $request,
        string $fileField = 'photo',
        string $base64Field = 'photo_data',
        string $directory = 'overtime-photos',
        string $prefix = 'ot',
    ): ?string {
        if ($request->hasFile($fileField)) {
            return $this->imageCompressor->storeUploadedImage(
                $request->file($fileField),
                $directory,
                $prefix,
            );
        }

        if ($request->filled($base64Field)) {
            return $this->imageCompressor->storeBase64Image(
                (string) $request->input($base64Field),
                $directory,
                $prefix,
            );
        }

        return null;
    }

    public function storeProofAttachment(Request $request, string $field = 'proof_attachment'): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $file = $request->file($field);
        $ext = strtolower($file->getClientOriginalExtension() ?: '');

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return $this->imageCompressor->storeUploadedImage($file, 'overtime-proofs', 'proof', 1200, 82);
        }

        return $file->store('overtime-proofs', 'public');
    }

    private function calculateDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLng / 2) ** 2);

        return (int) round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
