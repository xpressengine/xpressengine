@php
    use App\Facades\XeFrontend;
    use App\Facades\XeLang;

    /**
     * @var string $locale
     */

    XeFrontend::css('/assets/core/xe-ui-component/xe-ui-component.css')->load();
@endphp

<div class="xe-dropup">
    <button
            class="xe-btn"
            type="button"
            id="dropdownMenu1"
            data-toggle="xe-dropdown"
            aria-expanded="true"
    >
        <i
                @class(['south '.e(XeLang::getLocale()).' flag'])
                data-locale="{{ XeLang::getLocale() }}"
        ></i>{{ XeLang::getLocaleText(XeLang::getLocale()) }}
    </button>
    <div class="xe-dropdown-menu">
        <ul>
            @foreach (XeLang::getLocales() as $locale)
                <li @class(['on' => XeLang::getLocale() == $locale])>
                    <a href="{{ locale_url($locale) }}">
                        <i
                                @class(['south '.e($locale).' flag'])
                                data-locale="{{ $locale }}"
                        ></i>{{ XeLang::getLocaleText($locale) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>

<script type="text/javascript">
    (function (XE, $) {
        $('[data-locale]').each(function () {
            const $flag = $(this);
            const locale = $flag.data('locale');
            const languageCode = XE.Lang.getLangCode(locale);
            const regionClass = languageCode.split('-')[1].toLowerCase();

            $flag.addClass(regionClass);
        });
    })(XE, jQuery);
</script>
