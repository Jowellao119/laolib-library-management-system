<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $members = User::query()
            ->withCount([
                'borrowings',
                'borrowings as active_borrowings_count' => fn ($q) => $q->whereNull('returned_at'),
            ])
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->when($request->role, fn ($q, $role) => $q->where('role', $role))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('members.index', compact('members'));
    }

    public function show(User $member)
    {
        return view('members.show', [
            'member' => $member,
            'borrowings' => $member->borrowings()->with('book')->latest('borrowed_at')->latest('id')->paginate(10),
            'activeCount' => $member->borrowings()->active()->count(),
            'overdueCount' => $member->borrowings()->overdue()->count(),
            'totalCount' => $member->borrowings()->count(),
        ]);
    }

    public function update(Request $request, User $member)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['admin', 'staff'])],
        ]);

        if ($member->is($request->user())) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $old = $member->role;
        $member->update($data);

        ActivityLog::record('member.role_changed', "Changed {$member->name}'s role from {$old} to {$member->role}.");

        return back()->with('success', "{$member->name} is now {$member->role}.");
    }
}
