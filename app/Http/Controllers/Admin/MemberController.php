<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(): View
    {
        return view('admin.members', ['members' => Member::latest()->get()]);
    }

    public function updateStatus(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Member::STATUSES))],
        ]);

        $member->update($data);

        return back()->with('success', "Status {$member->name} diubah ke \"{$member->status_label}\".");
    }
}
