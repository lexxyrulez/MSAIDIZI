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
            <p class="muted small">{{ __('The leader who signed the letter. The admin will call to confirm that they know you.') }}</p>
            <div class="form-row">
                <x-field name="leader_name" :label="__('Leader\'s name')" :value="$helper?->leader_name" required maxlength="100" />
                <x-pick name="leader_title" :label="__('Position')" :options="array_map(fn ($title) => __($title), \App\Models\Helper::LEADER_TITLES)" :value="$helper?->leader_title" :empty="__('Choose')" required />
                <x-field name="leader_phone" type="tel" :label="__('Leader\'s phone number')" :value="$helper?->leader_phone" required />
            </div>
        </fieldset>

        <fieldset class="field-group">
            <legend>👪 {{ __('Your parent or guardian') }}</legend>
            <p class="muted small">{{ __('The admin will call them to confirm who you are. Only the admin sees this.') }}</p>
            <div class="form-row">
                <x-field name="parent_name" :label="__('Full name')" :value="$helper?->parent_name" required maxlength="100" />
                <x-pick name="parent_relation" :label="__('They are your')" :options="array_map(fn ($relation) => __($relation), \App\Models\Helper::RELATIONS)" :value="$helper?->parent_relation" :empty="__('Choose')" required />
                <x-field name="parent_phone" type="tel" :label="__('Their phone number')" :value="$helper?->parent_phone" required />
            </div>
        </fieldset>

        <fieldset class="field-group">
            <legend>📷 {{ __('Three photos of you') }}</legend>
            <p class="muted small">{{ __('All three are required. Households see them after the admin approves you. New photos are checked again.') }}</p>
            <div class="photo-slots">
                @foreach (\App\Models\Helper::PHOTOS as $slot => $label)
                    <label class="upload-box photo-slot">
                        @if ($helper?->hasPhoto($slot))
                            <img src="{{ route('helpers.photo', [$helper, $slot]) }}" alt="">
                        @else
                            <span class="photo-slot-empty">{{ $loop->iteration }}</span>
                        @endif
                        <span>{{ __($label) }}</span>
                        <input type="file" name="photos[{{ $slot }}]" accept="image/*" @required(! $helper?->hasPhoto($slot))>
                    </label>
                @endforeach
            </div>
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

        @if ($helper?->letter_status === 'approved')
            <p class="muted small">{{ __('Changing your place, letter, photos, leader or parent means the admin checks you again.') }}</p>
        @endif
        <button class="button button-primary button-wide" type="submit">{{ $helper ? __('Save changes') : __('Send for checking') }}</button>
    </form>
@endsection
