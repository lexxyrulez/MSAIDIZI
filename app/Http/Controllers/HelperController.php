<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Helper;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The public list of checked helpers. Numbers are shown only to signed-in households,
 * and every number opened is recorded.
 */
class HelperController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'region' => ['nullable', Rule::in(Helper::REGIONS)],
            'skill' => ['nullable', Rule::in(array_keys(Helper::SKILLS))],
            'stay' => ['nullable', Rule::in(['live_in', 'day'])],
        ]);

        $helpers = Helper::listed()->with('user')
            ->when($filters['region'] ?? null, fn ($query, string $region) => $query->where('region', $region))
            ->when($filters['skill'] ?? null, fn ($query, string $skill) => $query->whereJsonContains('skills', $skill))
            ->when($filters['stay'] ?? null, fn ($query, string $stay) => $query->whereIn('stay', [$stay, 'either']))
            ->latest('checked_at')
            ->paginate(24)
            ->withQueryString();

        return view('home', ['helpers' => $helpers, 'filters' => $filters]);
    }

    public function show(Helper $helper): View
    {
        $viewer = auth()->user();
        $isOwner = $viewer !== null && $helper->user_id === $viewer->id;
        abort_unless($helper->isListed() || $isOwner || $viewer?->is_admin, 404);

        if (! $isOwner && $helper->isListed()) {
            $helper->increment('views');
        }

        return view('helpers.show', [
            'helper' => $helper,
            'isOwner' => $isOwner,
            'opened' => $viewer !== null && $helper->contacts()->where('user_id', $viewer->id)->exists(),
            'reported' => $viewer !== null && Report::where('user_id', $viewer->id)->where('reported_id', $helper->user_id)->exists(),
        ]);
    }

    /**
     * A household opens the helper's number. Recorded once per household and helper.
     */
    public function contact(Helper $helper): RedirectResponse
    {
        abort_unless($helper->isListed(), 404);
        $user = $this->user();

        if (! $user->isEmployer()) {
            return back()->withErrors(['contact' => __('Only household accounts can see the numbers of helpers.')]);
        }

        if (! $helper->contacts()->where('user_id', $user->id)->exists()) {
            if ($user->contacts()->where('created_at', '>=', now()->subDay())->count() >= Contact::DAILY_LIMIT) {
                return back()->withErrors(['contact' => __('You have opened :count numbers today. Try again tomorrow.', ['count' => Contact::DAILY_LIMIT])]);
            }

            $helper->contacts()->create(['user_id' => $user->id]);
        }

        return redirect(route('helpers.show', $helper).'#contact');
    }

    /**
     * A household reports a helper it saw, or a helper reports a household that opened her number.
     */
    public function report(Request $request, User $user): RedirectResponse
    {
        $reporter = $this->user();
        $allowed = match (true) {
            $reporter->id === $user->id => false,
            $reporter->isEmployer() => $user->helper !== null && $user->helper->isListed(),
            $reporter->isHelper() => $reporter->helper !== null && $reporter->helper->contacts()->where('user_id', $user->id)->exists(),
            default => false,
        };
        abort_unless($allowed, 404);

        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(Report::REASONS))],
            'details' => ['nullable', 'string', 'max:500'],
        ]);

        Report::updateOrCreate(['user_id' => $reporter->id, 'reported_id' => $user->id], $data);

        return back()->with('status', __('Thank you. The admin will look into it.'));
    }
}
