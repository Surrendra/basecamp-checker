<form method="POST" action="{{ route('locale.update') }}" class="flex shrink-0 items-center gap-1">
    @csrf
    <label for="ui-locale" class="sr-only">{{ __('common.language') }}</label>
    <select id="ui-locale" name="locale" class="field !mt-0 !min-h-10 !w-auto max-w-28 !px-2 !py-2 sm:max-w-44"
        aria-label="{{ __('common.language') }}">
        <option value="id" @selected(app()->getLocale() === 'id') lang="id">{{ __('common.indonesian') }}</option>
        <option value="en" @selected(app()->getLocale() === 'en') lang="en">{{ __('common.english') }}</option>
    </select>
    <button type="submit" class="icon-button" aria-label="{{ __('common.change_language') }}"
        title="{{ __('common.change_language') }}">
        <x-admin.icon name="check" class="size-4" />
    </button>
</form>
