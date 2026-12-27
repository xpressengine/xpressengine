<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\LanguagePackService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class LanguagePackController extends Controller
{
    public function __construct(private readonly LanguagePackService $packs)
    {
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $request->validate(['pack' => ['required', 'file', 'extensions:json', 'max:2048']]);

        try {
            $this->packs->install($request->file('pack')->get());
        } catch (DomainException $error) {
            throw ValidationException::withMessages(['pack' => $error->getMessage()]);
        }

        return $this->success();
    }

    public function destroy(string $locale): RedirectResponse
    {
        abort_unless(request()->user()?->isAdmin(), 403);

        try {
            $this->packs->remove($locale);
        } catch (DomainException $error) {
            throw ValidationException::withMessages(['pack' => $error->getMessage()]);
        }

        return $this->success();
    }

    private function success(): RedirectResponse
    {
        return redirect()->route('settings.lang.config')->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }
}
