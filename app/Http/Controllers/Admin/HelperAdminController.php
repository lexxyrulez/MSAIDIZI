<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Helper;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The admin opens each letter, then approves or refuses the profile.
 */
class HelperAdminController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(array_keys(Helper::STATUSES))]])['status'] ?? 'pending';

        return view('admin.helpers', [
            'status' => $status,
            'counts' => Helper::query()->selectRaw('letter_status, count(*) as total')->groupBy('letter_status')->pluck('total', 'letter_status'),
            'helpers' => Helper::with('user')->where('letter_status', $status)
                ->when($status === 'pending', fn ($query) => $query->oldest('updated_at'), fn ($query) => $query->latest('updated_at'))
                ->paginate(20)->withQueryString(),
        ]);
    }

    public function approve(Helper $helper): RedirectResponse
    {
        $helper->forceFill(['letter_status' => 'approved', 'letter_note' => null, 'checked_at' => now()])->save();

        return back()->with('status', __(':name can now be seen by households.', ['name' => $helper->user->name]));
    }

    public function reject(Request $request, Helper $helper): RedirectResponse
    {
        $note = $request->validate(['letter_note' => ['required', 'string', 'max:300']])['letter_note'];
        $helper->forceFill(['letter_status' => 'rejected', 'letter_note' => $note, 'checked_at' => now()])->save();

        return back()->with('status', __('Refused. :name will see your reason.', ['name' => $helper->user->name]));
    }

    public function reports(): View
    {
        return view('admin.reports', ['reports' => Report::with(['user', 'reported'])->latest()->paginate(30)]);
    }

    public function dismiss(Report $report): RedirectResponse
    {
        $report->delete();

        return back()->with('status', __('Report removed.'));
    }
}
