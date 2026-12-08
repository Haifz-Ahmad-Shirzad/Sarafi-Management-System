@php($languages = ['en' => ['English', 'en'], 'ps' => ['پښتو', 'ps-AF'], 'fa' => ['دری', 'fa-AF']])
<details class="language-switcher language-switcher--dropdown">
    <summary class="language-switcher__toggle" aria-label="{{ __('ui.language') }}">
        <span>{{ $languages[app()->getLocale()][0] ?? 'English' }}</span>
        <span class="language-switcher__chevron" aria-hidden="true"></span>
    </summary>
    <div class="language-switcher__menu" role="group" aria-label="{{ __('ui.language') }}">
        @foreach ($languages as $locale => [$label, $languageTag])
            <a href="{{ route('locale.switch', $locale) }}" lang="{{ $languageTag }}" hreflang="{{ $languageTag }}" @class(['is-active' => app()->getLocale() === $locale]) @if (app()->getLocale() === $locale) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </div>
</details>
