<?php

namespace App\Http\Controllers;

use App\Models\Helper;
use App\Support\Upload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * A helper writes her profile and uploads the introduction letter from her street or village government.
 */
class ProfileController extends Controller
{
    public function edit(): View
    {
        abort_unless($this->user()->isHelper(), 404);

        return view('profile.edit', ['helper' => $this->user()->helper]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->user();
        abort_unless($user->isHelper(), 404);
        $helper = $user->helper ?? new Helper;
        $year = now()->year;

        $data = $request->validate([
            'birth_year' => ['required', 'integer', 'min:'.($year - 75), 'max:'.($year - Helper::MIN_AGE)],
            'region' => ['required', Rule::in(Helper::REGIONS)],
            'area' => ['required', 'string', 'max:100'],
            'skills' => ['required', 'array', 'min:1'],
            'skills.*' => [Rule::in(array_keys(Helper::SKILLS))],
            'experience' => ['required', 'integer', 'min:0', 'max:50'],
            'education' => ['nullable', Rule::in(array_keys(Helper::EDUCATION))],
            'stay' => ['required', Rule::in(array_keys(Helper::STAY))],
            'salary' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'about' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'max:8192'],
            'letter' => [$helper->exists ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
        ], [
            'birth_year.max' => __('You must be at least :age years old to use this app.', ['age' => Helper::MIN_AGE]),
            'letter.required' => __('Upload the introduction letter from your street or village government.'),
        ]);

        if (filled($data['about'] ?? null) && $this->hasContactDetails($data['about'])) {
            return back()->withErrors(['about' => __('Remove phone numbers and links. Households see your number through the app.')])->withInput();
        }

        $placeChanged = $helper->exists && ($helper->region !== $data['region'] || $helper->area !== $data['area']);
        $helper->fill(collect($data)->except(['photo', 'letter'])->all());
        $helper->skills = array_values($data['skills']);

        if ($request->hasFile('photo')) {
            Storage::disk('local')->delete(array_filter([$helper->photo]));
            $helper->photo = Upload::photo($request->file('photo'));
        }

        $newLetter = $request->hasFile('letter');
        if ($newLetter) {
            Storage::disk('local')->delete(array_filter([$helper->letter]));
            $helper->letter = Upload::letter($request->file('letter'));
        }

        $wasNew = ! $helper->exists;
        $recheck = $newLetter || $placeChanged;
        if ($recheck) {
            $helper->forceFill(['letter_status' => 'pending', 'letter_note' => null, 'checked_at' => null]);
        }

        $user->helper()->save($helper);

        return redirect()->route('dashboard')->with('status', match (true) {
            $wasNew => __('Your profile is sent. The admin will check your letter soon.'),
            $recheck => __('Saved. Your letter will be checked again before households see you.'),
            default => __('Saved.'),
        });
    }

    /**
     * Found a job, or looking again.
     */
    public function available(): RedirectResponse
    {
        $helper = $this->user()->helper;
        abort_if($helper === null, 404);
        $helper->forceFill(['available' => ! $helper->available])->save();

        return back()->with('status', $helper->available ? __('Households can see you again.') : __('Your profile is hidden. Congratulations on the job!'));
    }

    /**
     * Phone numbers and links in the description would let calls bypass the app's records.
     */
    private function hasContactDetails(string $text): bool
    {
        $digits = preg_replace('/[\s.\-()]/', '', $text);

        return preg_match('/\d{9,}/', (string) $digits) === 1
            || preg_match('~https?://|www\.|@|\b[a-z0-9-]+\.(com|co\.tz|tz|net|org|me)\b~iu', $text) === 1;
    }
}
