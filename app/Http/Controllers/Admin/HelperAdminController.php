<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Helper;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
            'helpers' => $helpers = Helper::with(['user', 'checker'])->where('letter_status', $status)
                ->when($status === 'pending', fn ($query) => $query->oldest('updated_at'), fn ($query) => $query->latest('updated_at'))
                ->paginate(20)->withQueryString(),
            'shared' => $this->sharedNumbers($helpers->getCollection()),
        ]);
    }

    /**
     * Approve only after the letter is checked and both the leader and the parent confirmed her by phone.
     */
    public function approve(Request $request, Helper $helper): RedirectResponse
    {
        $data = $request->validate([
            'letter_ok' => ['accepted'],
            'leader_called' => ['accepted'],
            'parent_called' => ['accepted'],
            'check_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'letter_ok.accepted' => __('Tick that the letter is real.'),
            'leader_called.accepted' => __('Call the local leader first.'),
            'parent_called.accepted' => __('Call the parent or guardian first.'),
        ]);

        $helper->forceFill([
            'letter_status' => 'approved', 'letter_note' => null, 'check_note' => $data['check_note'] ?? null,
            'leader_called_at' => now(), 'parent_called_at' => now(), 'checked_at' => now(), 'checked_by' => $this->user()->id,
        ])->save();

        return back()->with('status', __(':name can now be seen by households.', ['name' => $helper->user->name]));
    }

    public function reject(Request $request, Helper $helper): RedirectResponse
    {
        $data = $request->validate(['letter_note' => ['required', 'string', 'max:300'], 'check_note' => ['nullable', 'string', 'max:1000']]);
        $note = $data['letter_note'];
        $helper->forceFill([
            'letter_status' => 'rejected', 'letter_note' => $note, 'check_note' => $data['check_note'] ?? $helper->check_note,
            'checked_at' => now(), 'checked_by' => $this->user()->id,
        ])->save();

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

    /**
     * A parent's number that other helpers also give, or that belongs to an account here,
     * may belong to an agent rather than family. A street leader serving many helpers is normal.
     *
     * @param  Collection<int, Helper>  $helpers
     * @return array<string, int> other uses of each parent number
     */
    private function sharedNumbers(Collection $helpers): array
    {
        $numbers = $helpers->pluck('parent_phone')->filter()->unique()->values()->all();
        if ($numbers === []) {
            return [];
        }

        $counts = Helper::query()->whereIn('parent_phone', $numbers)->selectRaw('parent_phone, count(*) - 1 as total')->groupBy('parent_phone')->pluck('total', 'parent_phone')->map(fn ($total) => (int) $total)->all();
        foreach (User::query()->whereIn('phone', $numbers)->pluck('phone') as $phone) {
            $counts[$phone] = ($counts[$phone] ?? 0) + 1;
        }

        return array_filter($counts, fn (int $total) => $total > 0);
    }
}
