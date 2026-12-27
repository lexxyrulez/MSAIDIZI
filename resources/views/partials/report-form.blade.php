<form class="form-stack" method="post" action="{{ route('users.report', $reported) }}">
    @csrf
    <x-pick name="reason" :label="__('What happened?')" :options="array_map(fn ($reason) => __($reason), \App\Models\Report::REASONS)" required />
    <x-field name="details" type="textarea" :label="__('Tell us more')" :hint="__('Optional')" maxlength="500" />
    <button class="button button-danger button-small" type="submit">{{ __('Send the report') }}</button>
</form>
