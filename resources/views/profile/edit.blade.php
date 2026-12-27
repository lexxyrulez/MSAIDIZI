@extends('layouts.app')

@section('title', $helper ? __('Edit profile') : __('Create your profile'))

@section('content')
    <x-heading :title="'✏️ '.($helper ? __('Edit profile') : __('Create your profile'))" :back="$helper ? route('dashboard') : null" />

    @if ($helper?->letter_status === 'rejected')
        <div class="notice notice-error"><strong>{{ __('Your letter was refused.') }}</strong> {{ $helper->letter_note }}</div>
    @endif

    <form class="card form-stack" method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <fieldset class="field-group">
            <legend>📄 {{ __('Letter from your local government') }}</legend>
            <p class="muted small">{{ __('An introduction letter from the chairperson or executive officer of the street (mtaa) or village where you live, with its stamp. Only you and the admin can see it.') }}</p>
            @if ($helper)
                <p class="small"><a class="text-link" href="{{ route('helpers.letter', $helper) }}" target="_blank">📎 {{ __('See the letter you uploaded') }}</a> · {{ __(\App\Models\Helper::STATUSES[$helper->letter_status]) }}</p>
            @endif
            <label class="upload-box">
                <span>{{ $helper ? __('Upload a new letter') : __('Upload the letter') }}</span>
                <input type="file" name="letter" accept="image/*,application/pdf" @required(! $helper)>
                <small class="muted">{{ __('A clear photo or a PDF. A new letter is checked again.') }}</small>
            </label>
        </fieldset>

        <div class="form-row">
            <x-pick name="birth_year" :label="__('Year you were born')" :options="array_combine($years = range(now()->year - \App\Models\Helper::MIN_AGE, now()->year - 75), $years)" :value="$helper?->birth_year" :empty="__('Choose')" required :hint="__('You must be :age or older', ['age' => \App\Models\Helper::MIN_AGE])" />
            <x-pick name="region" :label="__('Region where you live')" :options="array_combine(\App\Models\Helper::REGIONS, \App\Models\Helper::REGIONS)" :value="$helper?->region" :empty="__('Choose')" required />
            <x-field name="area" :label="__('District and street')" :hint="__('As on your letter, e.g. Kinondoni, Mwananyamala')" :value="$helper?->area" required maxlength="100" />
        </div>

        <fieldset class="field-group">
            <legend>{{ __('Work you can do') }}</legend>
            <div class="check-grid">
                @foreach (\App\Models\Helper::SKILLS as $key => $skill)
                    <label class="check"><input type="checkbox" name="skills[]" value="{{ $key }}" @checked(in_array($key, old('skills', $helper?->skills ?? []), true))> {{ __($skill) }}</label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="field-group">
            <legend>{{ __('Living') }}</legend>
            <div class="choice-grid">
                @foreach (\App\Models\Helper::STAY as $key => $stay)
                    <label class="choice"><input type="radio" name="stay" value="{{ $key }}" @checked(old('stay', $helper?->stay ?? 'either') === $key) required><span>{{ __($stay) }}</span></label>
                @endforeach
            </div>
        </fieldset>

        <div class="form-row">
            <x-field name="experience" type="number" :label="__('Years of experience')" :value="$helper?->experience ?? 0" required max="50" />
            <x-pick name="education" :label="__('School')" :options="array_map(fn ($level) => __($level), \App\Models\Helper::EDUCATION)" :value="$helper?->education" :empty="__('Prefer not to say')" />
            <x-field name="salary" type="number" :label="__('Pay you ask per month (TSh)')" :hint="__('Optional')" :value="$helper?->salary" max="5000000" />
        </div>

        <label>{{ __('About you') }} <small>{{ __('Optional. No phone numbers or links.') }}</small>
            <textarea name="about" rows="4" maxlength="500" data-count="500" placeholder="{{ __('E.g. I am honest, I love children and I cook well.') }}">{{ old('about', $helper?->about) }}</textarea>
            <small class="muted" data-counter></small>
        </label>

        <label class="upload-box">
            <span>📷 {{ $helper?->photo ? __('Change your photo') : __('Add your photo') }}</span>
            <input type="file" name="photo" accept="image/*">
            <small class="muted">{{ __('Optional, but households call helpers with a clear photo more often.') }}</small>
        </label>

        @if ($helper?->letter_status === 'approved')
            <p class="muted small">{{ __('Changing your region, district or letter means the admin checks you again.') }}</p>
        @endif
        <button class="button button-primary button-wide" type="submit">{{ $helper ? __('Save changes') : __('Send for checking') }}</button>
    </form>
@endsection
