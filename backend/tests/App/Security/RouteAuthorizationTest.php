<?php

declare(strict_types=1);

namespace Tests\App\Security;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/**
 * Guards the route table itself (ADR-0006, SPEC §8): a new endpoint cannot forget to
 * require a login, or to check that the record in its URL belongs to the learner.
 */
final class RouteAuthorizationTest extends TestCase
{
    /** Public by design: health check and Fortify's login, registration and password reset. */
    private const array PUBLIC_URIS = ['api/health', 'api/login', 'api/register', 'api/forgot-password', 'api/reset-password'];

    /** URL parameters that are not records: checked inside the action instead. */
    private const array NON_MODEL_PARAMETERS = ['questionId'];

    public function test_every_api_route_requires_a_login(): void
    {
        foreach ($this->apiRoutes() as $route) {
            if (in_array($route->uri(), self::PUBLIC_URIS, true)) {
                continue;
            }

            $middleware = implode(' ', array_filter($route->gatherMiddleware(), is_string(...)));
            $this->assertMatchesRegularExpression('/auth(:|enticate)/i', $middleware, "{$route->uri()} must require a login.");
        }
    }

    public function test_every_record_in_a_url_is_checked_against_its_owner(): void
    {
        foreach ($this->apiRoutes() as $route) {
            foreach (array_filter($route->parameterNames(), is_string(...)) as $parameter) {
                if (in_array($parameter, self::NON_MODEL_PARAMETERS, true)) {
                    continue;
                }

                $this->assertContains(
                    $parameter,
                    $this->authorizedParameters($route),
                    "{$route->methods()[0]} {$route->uri()} must authorise {{$parameter}} with ->can().",
                );
            }
        }
    }

    /**
     * @return list<Route>
     */
    private function apiRoutes(): array
    {
        return array_values(array_filter(
            Router::getRoutes()->getRoutes(),
            fn (Route $route): bool => str_starts_with($route->uri(), 'api/'),
        ));
    }

    /**
     * @return list<string>
     */
    private function authorizedParameters(Route $route): array
    {
        $parameters = [];
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && preg_match('/^can:\w+,(\w+)$/', $middleware, $match) === 1) {
                $parameters[] = $match[1];
            }
        }

        return $parameters;
    }
}
