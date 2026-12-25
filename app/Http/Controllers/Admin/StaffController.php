<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    /**
     * @var list<string>
     */
    private const STAFF_ROLES = ['assistant', 'doctor', 'admin'];

    public function index(): View
    {
        $doctor = currentDoctor();
        abort_if(! $doctor, 404);

        $staff = User::query()
            ->where('doctor_id', $doctor->id)
            ->whereIn('role', self::STAFF_ROLES)
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'doctor' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        return view('admin.staff.index', [
            'doctor' => $doctor,
            'staff' => $staff,
            'roles' => self::STAFF_ROLES,
            'locales' => ['fr', 'en', 'ar'],
            'locale' => app()->getLocale(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $doctor = currentDoctor();
        abort_if(! $doctor, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:64'],
            'role' => ['required', 'string', Rule::in(self::STAFF_ROLES)],
            'locale' => ['required', 'string', Rule::in(['fr', 'en', 'ar'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $member = new User([
            'doctor_id' => $doctor->id,
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null,
            'role' => $validated['role'],
            'locale' => $validated['locale'],
            'password' => Hash::make($validated['password']),
        ]);
        $member->is_platform_admin = false;
        $member->email_verified_at = now();
        $member->save();

        return redirect()
            ->route('admin.staff.index')
            ->with('status', __('admin_staff_created_notice'));
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $doctor = currentDoctor();
        abort_if(! $doctor, 404);

        $this->ensureManageableStaff($staff, $doctor);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'role' => ['required', 'string', Rule::in(self::STAFF_ROLES)],
            'locale' => ['required', 'string', Rule::in(['fr', 'en', 'ar'])],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if ((int) $staff->id === (int) $request->user()->id && $validated['role'] !== $staff->role) {
            throw ValidationException::withMessages([
                'role' => __('admin_staff_cannot_demote_self'),
            ]);
        }

        $updates = [
            'name' => trim($validated['name']),
            'phone' => filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null,
            'role' => $validated['role'],
            'locale' => $validated['locale'],
        ];

        if (filled($validated['password'] ?? null)) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $staff->update($updates);

        return redirect()
            ->route('admin.staff.index')
            ->with('status', __('admin_staff_updated_notice'));
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        $doctor = currentDoctor();
        abort_if(! $doctor, 404);

        $this->ensureManageableStaff($staff, $doctor);

        if ((int) $staff->id === (int) $request->user()->id) {
            return redirect()
                ->route('admin.staff.index')
                ->withErrors(['staff' => __('admin_staff_cannot_delete_self')]);
        }

        $staff->delete();

        return redirect()
            ->route('admin.staff.index')
            ->with('status', __('admin_staff_deleted_notice'));
    }

    private function ensureManageableStaff(User $staff, Doctor $doctor): void
    {
        if (
            (int) $staff->doctor_id !== (int) $doctor->id
            || $staff->isPlatformAdmin()
            || ! in_array($staff->role, self::STAFF_ROLES, true)
        ) {
            abort(403, 'Unauthorized staff management action.');
        }
    }
}
