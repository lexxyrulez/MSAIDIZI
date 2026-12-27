<?php

namespace App\Http\Controllers;

use App\Models\Helper;
use App\Models\User;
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
        $request->merge([
            'leader_phone' => User::normalisePhone($request->input('leader_phone')),
            'parent_phone' => User::normalisePhone($request->input('parent_phone')),
        ]);
        $phone = ['required', 'regex:/^0[67]\d{8}$/', 'not_in:'.$user->phone];

        $rules = [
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
            'letter' => [$helper->exists ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
            'leader_name' => ['required', 'string', 'max:100'],
            'leader_title' => ['required', Rule::in(array_keys(Helper::LEADER_TITLES))],
            'leader_phone' => $phone,
            'parent_name' => ['required', 'string', 'max:100'],
            'parent_relation' => ['required', Rule::in(array_keys(Helper::RELATIONS))],
            'parent_phone' => [...$phone, 'different:leader_phone'],
        ];
        foreach (array_keys(Helper::PHOTOS) as $slot) {
            $rules["photos.{$slot}"] = [$helper->hasPhoto($slot) ? 'nullable' : 'required', 'image', 'max:8192'];
        }

        $data = $request->validate($rules, [
            'birth_year.max' => __('You must be at least :age years old to use this app.', ['age' => Helper::MIN_AGE]),
            'letter.required' => __('Upload the introduction letter from your street or village government.'),
            'photos.*.required' => __('Add all three photos.'),
            'leader_phone.not_in' => __('Give the number of your leader, not your own number.'),
            'parent_phone.not_in' => __('Give the number of your parent or guardian, not your own number.'),
            'parent_phone.different' => __('Your parent and your leader must have different numbers.'),
            'leader_phone.regex' => __('Write a phone number like 0712 345 678.'),
            'parent_phone.regex' => __('Write a phone number like 0712 345 678.'),
        ]);

        if (filled($data['about'] ?? null) && $this->hasContactDetails($data['about'])) {
            return back()->withErrors(['about' => __('Remove phone numbers and links. Households see your number through the app.')])->withInput();
        }

        $helper->fill(collect($data)->except(['photos', 'letter'])->all());
        $helper->skills = array_values($data['skills']);
        $detailsChanged = $helper->exists && $helper->isDirty(Helper::CHECKED_FIELDS);

        $photos = $helper->photos ?? [];
        foreach (array_keys(Helper::PHOTOS) as $slot) {
            if ($request->hasFile("photos.{$slot}")) {
                Storage::disk('local')->delete(array_filter([$photos[$slot] ?? null]));
                $photos[$slot] = Upload::photo($request->file("photos.{$slot}"));
            }
        }
        $newPhotos = $photos !== ($helper->photos ?? []);
        $helper->photos = $photos;

        $newLetter = $request->hasFile('letter');
        if ($newLetter) {
            Storage::disk('local')->delete(array_filter([$helper->letter]));
            $helper->letter = Upload::letter($request->file('letter'));
        }

        $wasNew = ! $helper->exists;
        $recheck = ! $wasNew && ($newLetter || $newPhotos || $detailsChanged);
        if ($recheck) {
            $helper->forceFill([
                'letter_status' => 'pending', 'letter_note' => null, 'checked_at' => null, 'checked_by' => null,
                'leader_called_at' => null, 'parent_called_at' => null,
            ]);
        }

        $user->helper()->save($helper);

        return redirect()->route('dashboard')->with('status', match (true) {
            $wasNew => __('Your profile is sent. The admin will call your leader and your parent, then approve you.'),
            $recheck => __('Saved. The admin will check you again before households see you.'),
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
