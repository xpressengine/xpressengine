<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use App\Http\Requests\Lang\UpdateLanguageSettingsRequest;
use App\Services\LanguagePackService;
use App\Services\LanguageSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Xpressengine\Translation\LocaleUrlGenerator;

final class LanguageSettingsController extends Controller
{
    public function edit(Request $request, LanguagePackService $packs): mixed
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return XePresenter::make('lang.config', [
            'settings' => config('xe.lang'),
            'packs' => $packs->installed(),
        ]);
    }

    public function update(UpdateLanguageSettingsRequest $request, LanguageSettings $settings): RedirectResponse
    {
        $settings->save($request->validated());

        return $this->redirectToSettings($request);
    }

    public function reset(Request $request, LanguageSettings $settings): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $settings->reset();

        return $this->redirectToSettings($request);
    }

    private function redirectToSettings(Request $request): RedirectResponse
    {
        $enabled = config('xe.lang.locales');
        $locale = in_array($request->getLocale(), $enabled, true) ? $request->getLocale() : $enabled[0];
        $path = '/'.config('xe.routing.settingsPrefix').'/lang/config';
        $url = app(LocaleUrlGenerator::class)->switchUrl($locale, $request, [], $path);

        return redirect()->to($url ?? $request->root().$path)->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::localeSaved'),
        ]);
    }
}
