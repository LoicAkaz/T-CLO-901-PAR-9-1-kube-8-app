<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Staff-only management of user accounts: create staff, change roles, reset passwords. */
class TeamController extends Controller
{
    public const ROLES = ['staff' => 'Staff', 'customer' => 'Customer'];

    public function index(Request $request)
    {
        $role = in_array($request->role, array_keys(self::ROLES), true) ? $request->role : null;

        $users = User::query()
            ->withCount('rentals')
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('company', 'like', $term));
            })
            ->orderByRaw("case role when 'staff' then 0 else 1 end")
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('team-index', [
            'users' => $users,
            'role' => $role,
            'q' => $request->q,
            'counts' => [
                'all' => User::count(),
                'staff' => User::where('role', 'staff')->count(),
                'customer' => User::where('role', 'customer')->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('team-form', ['member' => new User(['role' => 'staff'])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $member = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
        ]);
        $member->role = 'staff'; // role is not mass-assignable on purpose
        $member->save();

        return redirect()->route('team.index')->with('success', "Staff account created for {$member->name}.");
    }

    public function edit(User $member)
    {
        return view('team-form', ['member' => $member]);
    }

    public function update(Request $request, User $member)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member)],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $member, $data) {
            if ($member->role === 'staff' && $data['role'] !== 'staff') {
                if ($member->id === $request->user()->id) {
                    throw ValidationException::withMessages(['role' => 'You cannot remove your own staff access. Ask another staff member.']);
                }

                // Lock the staff rows so two simultaneous demotions cannot leave nobody in charge.
                $others = User::where('role', 'staff')->where('id', '!=', $member->id)->lockForUpdate()->count();
                if ($others === 0) {
                    throw ValidationException::withMessages(['role' => 'At least one staff account must remain.']);
                }
            }

            $member->fill(collect($data)->only(['name', 'email', 'phone', 'company'])->all());
            $member->role = $data['role'];
            if (! empty($data['password'])) {
                $member->password = Hash::make($data['password']);
            }
            $member->save();
        });

        return redirect()->route('team.index')->with('success', "{$member->name} updated.");
    }
}
