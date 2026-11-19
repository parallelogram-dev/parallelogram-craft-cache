<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use Closure;
use Throwable;

/**
 * Builds the dynamic endpoint's JSON body. A fragment that isn't registered
 * is left out; one that fails is left out and reported, so the others still
 * arrive.
 *
 * @internal
 */
final readonly class DynamicResponder
{
    /**
     * @param Closure(): ?CsrfToken     $csrf   The visitor's token, or null when CSRF protection is off.
     * @param Closure(string): void     $report Called with a message when a fragment fails.
     */
    public function __construct(
        private FragmentRegistry $registry,
        private FragmentRunner $runner,
        private Closure $csrf,
        private Closure $report,
    ) {}

    /**
     * @return array{
     *     csrf?: array{name: string, value: string}|null,
     *     fragments: array<string, array{html: string}|array{value: bool|float|int|string|null}>
     * }
     */
    public function respond(DynamicRequest $request): array
    {
        $body = ['fragments' => $this->fragments($request->fragments)];

        if ($request->csrf) {
            $token        = ($this->csrf)();
            $body['csrf'] = null === $token ? null : ['name' => $token->name, 'value' => $token->value];
        }

        return $body;
    }

    /**
     * @param list<string> $names
     *
     * @return array<string, array{html: string}|array{value: bool|float|int|string|null}>
     */
    private function fragments(array $names): array
    {
        $filled = [];

        foreach ($names as $name) {
            $fragment = $this->registry->get($name);

            if (null === $fragment) {
                continue;
            }

            try {
                $filled[$name] = $this->runner->run($fragment);
            } catch (Throwable $error) {
                ($this->report)("The dynamic fragment “{$name}” failed: {$error->getMessage()}");
            }
        }

        return $filled;
    }
}
