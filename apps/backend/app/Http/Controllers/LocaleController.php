<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocaleRequest;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    public function __invoke(LocaleRequest $request): RedirectResponse
    {
        $request->session()->put('locale', $request->validated('locale'));
        $previous = $request->session()->previousUrl();
        $origin = parse_url(config('app.url'));
        $target = is_string($previous) ? parse_url($previous) : false;
        $safe = $target && isset($target['host'], $target['scheme'])
            && ! isset($target['user']) && ! isset($target['pass'])
            && in_array($target['scheme'], ['http', 'https'], true)
            && strcasecmp($target['host'], $origin['host'] ?? '') === 0
            && $target['scheme'] === ($origin['scheme'] ?? '')
            && ($target['port'] ?? ($target['scheme'] === 'https' ? 443 : 80))
                === ($origin['port'] ?? (($origin['scheme'] ?? '') === 'https' ? 443 : 80));

        if ($safe) {
            return redirect()->to($previous);
        }

        return redirect()->route($request->user() ? 'dashboard' : 'login');
    }
}
