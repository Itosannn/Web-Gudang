<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManagementController extends Controller
{
    // ---- Pengguna ----------------------------------------------------------

    public function users(Request $request)
    {
        $users = User::with('unit')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$request->q}%")->orWhere('email', 'like', "%{$request->q}%")))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('management.users', compact('users'));
    }

    public function userCreate()
    {
        return view('management.user-form', ['user' => new User(['role' => User::ROLE_POLI, 'is_active' => true]), 'units' => Unit::orderBy('name')->get()]);
    }

    public function userStore(Request $request)
    {
        $data = $this->validateUser($request);
        User::create($data);

        return redirect()->route('management.users')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function userEdit(User $user)
    {
        return view('management.user-form', ['user' => $user, 'units' => Unit::orderBy('name')->get()]);
    }

    public function userUpdate(Request $request, User $user)
    {
        $data = $this->validateUser($request, $user);

        if ($user->id === auth()->id() && $data['role'] !== User::ROLE_MANAJEMEN) {
            return back()->withInput()->withErrors(['role' => 'Anda tidak dapat mengubah role akun Anda sendiri.']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('management.users')->with('success', 'Data pengguna diperbarui.');
    }

    public function userToggle(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    private function validateUser(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'unit_id' => ['nullable', 'exists:units,id', Rule::requiredIf($request->input('role') === User::ROLE_POLI)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'unit_id.required' => 'Unit wajib dipilih untuk role Staf Poli.',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        if ($data['role'] !== User::ROLE_POLI) {
            $data['unit_id'] = null;
        }

        return $data;
    }

    // ---- Unit / Poli --------------------------------------------------------

    public function units()
    {
        $units = Unit::withCount(['users', 'tickets'])->orderBy('name')->get();

        return view('management.units', compact('units'));
    }

    public function unitCreate()
    {
        return view('management.unit-form', ['unit' => new Unit()]);
    }

    public function unitStore(Request $request)
    {
        Unit::create($request->validate([
            'name' => 'required|string|max:255|unique:units,name',
            'code' => 'nullable|string|max:20|unique:units,code',
        ]));

        return redirect()->route('management.units')->with('success', 'Unit berhasil ditambahkan.');
    }

    public function unitEdit(Unit $unit)
    {
        return view('management.unit-form', compact('unit'));
    }

    public function unitUpdate(Request $request, Unit $unit)
    {
        $unit->update($request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('units', 'name')->ignore($unit->id)],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('units', 'code')->ignore($unit->id)],
        ]));

        return redirect()->route('management.units')->with('success', 'Unit diperbarui.');
    }

    public function unitDestroy(Unit $unit)
    {
        if ($unit->users()->exists() || $unit->tickets()->exists()) {
            return back()->withErrors(['unit' => 'Unit tidak dapat dihapus karena masih memiliki pengguna atau riwayat tiket.']);
        }

        $unit->delete();

        return back()->with('success', 'Unit dihapus.');
    }
}
