<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enables Precognition for controllers that validate inline with
 * `$request->validate()` instead of a Form Request.
 *
 * Laravel's official middleware replaces the controller dispatcher, so inline
 * rules would never run. Here we only mark the request as precognitive; the
 * framework's request validation macro then filters the rules to the fields
 * named by `Precognition-Validate-Only` and aborts with 204 once they pass.
 * The controller is stopped inside validate(), before any write can happen.
 */
class HandleInlinePrecognitiveRequests
{
    private const MUTATION_PATTERN = '/(::create\(|::insert\(|::upsert\(|->save\(|->update\(|->delete\(|->destroy\(|DB::|ActivityLogger::|Storage::|->store\(|->move\(|->put\()/i';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isAttemptingPrecognition() || $request->isPrecognitive()) {
            return $next($request);
        }

        $validateOnly = trim((string) $request->header('Precognition-Validate-Only', ''));

        if ($validateOnly === '' || ! $this->validatesBeforeSideEffects($request)) {
            abort(400, 'Precognitive validation is not available for this endpoint.');
        }

        $request->attributes->set('precognitive', true);

        $response = $next($request);
        $response->headers->set('Vary', 'Precognition');

        return $response;
    }

    private function validatesBeforeSideEffects(Request $request): bool
    {
        $route = $request->route();

        if ($route === null || ! is_string($route->getActionName()) || ! str_contains($route->getActionName(), '@')) {
            return false;
        }

        [$controllerClass, $method] = explode('@', $route->getActionName(), 2);

        return $this->methodValidatesBeforeSideEffects($controllerClass, $method);
    }

    /**
     * @param  array<string, true>  $seen
     */
    private function methodValidatesBeforeSideEffects(string $class, string $method, array $seen = []): bool
    {
        $key = $class.'@'.$method;

        if (isset($seen[$key]) || ! class_exists($class) || ! method_exists($class, $method)) {
            return false;
        }

        $seen[$key] = true;
        $reflection = new ReflectionMethod($class, $method);
        $file = $reflection->getFileName();

        if ($file === false || ! is_readable($file)) {
            return false;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            return false;
        }

        $body = array_slice($lines, $reflection->getStartLine(), $reflection->getEndLine() - $reflection->getStartLine());

        foreach ($body as $line) {
            $line = trim(preg_replace('/\/\/.*$/', '', $line) ?? '');

            if ($line === '' || str_starts_with($line, '*') || str_starts_with($line, '/*')) {
                continue;
            }

            if (str_contains($line, '->validate(') || str_contains($line, '->validateWithBag(')) {
                return true;
            }

            if (preg_match('/\$this->(validate\w*)\s*\(/', $line, $matches) === 1) {
                if ($this->methodValidatesBeforeSideEffects($class, $matches[1], $seen)) {
                    return true;
                }
            }

            if (preg_match(self::MUTATION_PATTERN, $line) === 1 || str_starts_with($line, 'return ')) {
                return false;
            }
        }

        return false;
    }
}
