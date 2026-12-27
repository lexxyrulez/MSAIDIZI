<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * A helper sees her profile and who opened her number; a household sees the helpers it contacted.
 */
class DashboardController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        $user = $this->user();

        if ($user->isHelper()) {
            if ($user->helper === null) {
                return redirect()->route('profile.edit');
            }

            return view('dashboard.helper', [
                'helper' => $user->helper,
                'contacts' => $user->helper->contacts()->with('user')->latest()->get(),
            ]);
        }

        return view('dashboard.employer', [
            'contacts' => $user->contacts()->with('helper.user')->latest()->paginate(20),
        ]);
    }
}
