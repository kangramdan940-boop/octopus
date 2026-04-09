<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class RouteListController extends Controller
{
    public function index(Request $request)
    {
        $showAll = $request->boolean('all');

        /** @var Collection<int, LaravelRoute> $routes */
        $routes = collect(Route::getRoutes()->getRoutes());

        $rows = $routes
            ->filter(function (LaravelRoute $route) use ($showAll): bool {
                $uri = (string) $route->uri();
                if ($showAll) {
                    return true;
                }

                return str_starts_with($uri, 'api/');
            })
            ->map(function (LaravelRoute $route): array {
                $methods = array_values(array_filter($route->methods(), fn (string $m): bool => $m !== 'HEAD'));
                sort($methods);

                $middleware = $route->gatherMiddleware();
                sort($middleware);

                $action = $route->getActionName();
                $name = $route->getName();

                return [
                    'methods' => implode('|', $methods),
                    'uri' => '/'.ltrim((string) $route->uri(), '/'),
                    'name' => is_string($name) ? $name : null,
                    'action' => is_string($action) ? $action : null,
                    'middleware' => implode(', ', array_map('strval', $middleware)),
                ];
            })
            ->sortBy(fn (array $r): string => $r['uri'])
            ->values()
            ->all();

        return view('admin.routes.index', [
            'rows' => $rows,
            'showAll' => $showAll,
        ]);
    }
}