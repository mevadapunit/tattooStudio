<?php

namespace App\Http\Controllers;

use App\Spa\SpaSession;
use Illuminate\Http\Request;

/**
 * Old Blade URLs (routes/legacy.php). Every old route keeps its URL and name, so route('…') in
 * emails, commands and middleware still builds the same links. Opening one sends the browser to
 * the matching Vue page (route default `spaTarget`, {param} filled from the old route); without
 * a target, or when the target is this very path, the Vue app is served here.
 *
 * Targets under /admin or /studio follow the signed-in role (the old URLs served several panels).
 */
class LegacyRedirectController extends Controller
{
    public function __invoke(Request $request)
    {
        $route = $request->route();
        $target = $route->defaults['spaTarget'] ?? null;
        if (!$target) {
            return view('spa');
        }

        foreach ($route->parameters() as $key => $value) {
            if ($key === 'spaTarget') {
                continue;
            }
            $target = str_replace('{' . $key . '}', rawurlencode(is_object($value) ? $value->getRouteKey() : (string) $value), $target);
        }
        $target = preg_replace('#/?\{[^}]+\}#', '', $target);

        $root = ['ADMIN' => '/admin', 'SALES' => '/studio', 'ARTIST' => '/studio', 'CUSTOMER' => '/account'][SpaSession::role()] ?? null;
        if ($root && preg_match('#^/(admin|studio)(?=/|$|\?)#', $target)) {
            $target = preg_replace('#^/(admin|studio)#', $root, $target);
        }

        [$path, $query] = array_pad(explode('?', $target, 2), 2, '');
        parse_str($query, $fixed);
        $merged = $fixed + $request->query();

        if (rtrim($path, '/') === rtrim('/' . ltrim($request->path(), '/'), '/') && array_diff_assoc($fixed, $request->query()) === []) {
            return view('spa');
        }

        $qs = http_build_query($merged);
        return redirect(url($path ?: '/') . ($qs ? "?{$qs}" : ''));
    }
}
