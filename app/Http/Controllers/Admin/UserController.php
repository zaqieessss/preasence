<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfficeLocation;
use App\Models\User;
use App\Models\WorkPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->get('role');
        $search = $request->get('search');

        $users = User::with(['workPolicy', 'officeLocation'])
            ->withCount('attendances')
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('institution_or_division', 'like', "%{$search}%");
            }))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $policies = WorkPolicy::orderBy('name')->get();
        $locations = OfficeLocation::where('is_active', true)->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'policies', 'locations', 'role', 'search'));
    }

    public function create(): View
    {
        $policies = WorkPolicy::orderBy('name')->get();
        $locations = OfficeLocation::where('is_active', true)->orderBy('name')->get();
        $supervisors = $this->supervisorOptions();

        return view('admin.users.create', compact('policies', 'locations', 'supervisors'));
    }

    public function show(User $user): View
    {
        $user->load(['workPolicy', 'officeLocation', 'supervisor']);

        $recentAttendances = $user->attendances()
            ->with('officeLocation')
            ->orderByDesc('date')
            ->paginate(10);

        $stats = [
            'total_present' => $user->attendances()->count(),
            'on_time' => $user->attendances()->where('check_in_status', 'on_time')->count(),
            'grace' => $user->attendances()->where('check_in_status', 'grace')->count(),
            'late' => $user->attendances()->where('check_in_status', 'late')->count(),
            'late_minutes' => (int) $user->attendances()->sum('late_minutes'),
            'work_minutes' => (int) $user->attendances()->sum('work_duration_minutes'),
        ];

        return view('admin.users.show', compact('user', 'recentAttendances', 'stats'));
    }

    public function edit(User $user): View
    {
        $policies = WorkPolicy::orderBy('name')->get();
        $locations = OfficeLocation::where('is_active', true)->orderBy('name')->get();
        $supervisors = $this->supervisorOptions($user->id);

        return view('admin.users.edit', compact('user', 'policies', 'locations', 'supervisors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,supervisor,pkl,magang,freelancer'],
            'institution_or_division' => ['nullable', 'string', 'max:255'],
            'work_policy_id' => ['nullable', 'exists:work_policies,id'],
            'office_location_id' => ['nullable', 'exists:office_locations,id'],
            'supervisor_name' => ['nullable', 'string', 'max:120'],
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = true;

        User::create($validated);

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:admin,supervisor,pkl,magang,freelancer'],
            'institution_or_division' => ['nullable', 'string', 'max:255'],
            'work_policy_id' => ['nullable', 'exists:work_policies,id'],
            'office_location_id' => ['nullable', 'exists:office_locations,id'],
            'supervisor_name' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        if ($user->id === auth()->id()) {
            unset($validated['is_active']);
        } elseif ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $user->update($validated);

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return back()->with('success', 'Status keaktifan akun berhasil diubah.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Tidak dapat menghapus akun Anda sendiri.']);
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$name} berhasil dihapus.");
    }

    private function supervisorOptions(?int $excludeUserId = null)
    {
        return User::whereIn('role', ['admin', 'supervisor'])
            ->where('is_active', true)
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'institution_or_division']);
    }
}
