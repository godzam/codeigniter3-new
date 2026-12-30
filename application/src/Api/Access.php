<?php

namespace App\Api;

use App\Crud\Definition;

/**
 * API keys: how one looks, how it is stored, and what it may do.
 *
 * A key is "ak_" and 32 random bytes in hex. Only its SHA-256 hash is stored
 * (a high-entropy random value needs no salt or slow hashing), so a copy of the
 * database cannot be turned into working keys.
 */
final class Access
{
    public const PREFIX = 'ak_';

    /** Requests per minute for a new key, and the most that can be set. */
    public const DEFAULT_RATE = 60;
    public const MAX_RATE = 10000;

    /**
     * @return array{plain: string, hash: string, hint: string} "plain" is shown once, "hint" is what lists show
     */
    public static function generate()
    {
        $plain = self::PREFIX.bin2hex(random_bytes(32));

        return ['plain' => $plain, 'hash' => self::hash($plain), 'hint' => substr($plain, 0, 9)];
    }

    public static function hash($plain)
    {
        return hash('sha256', (string) $plain);
    }

    public static function wellFormed($plain)
    {
        return is_string($plain) && preg_match('/^ak_[a-f0-9]{64}$/', $plain) === 1;
    }

    /**
     * The key sent with a request: "Authorization: Bearer ..." or "X-API-Key: ...".
     * Never read from the URL, which ends up in server logs. Apache with PHP as
     * CGI renames the Authorization header on the way (see .htaccess).
     *
     * @param array<string, mixed> $server usually $_SERVER
     */
    public static function fromRequest(array $server)
    {
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $name) {
            if (preg_match('/^Bearer\s+(\S+)\s*$/i', (string) ($server[$name] ?? ''), $m)) {
                return $m[1];
            }
        }

        return trim((string) ($server['HTTP_X_API_KEY'] ?? ''));
    }

    /**
     * What a key may do, from the ticked boxes: only modules with an API, and
     * only what their API offers.
     *
     * @param mixed                            $input   slug => list of actions
     * @param array<int, array<string, mixed>> $modules
     *
     * @return array<string, array<int, string>>
     */
    public static function abilities($input, array $modules)
    {
        $out = [];
        foreach ($modules as $module) {
            $wanted = is_array($input) && is_array($input[$module['slug']] ?? null) ? $input[$module['slug']] : [];
            $actions = array_values(array_intersect(Definition::apiActions($module), $wanted));
            if ($actions !== []) {
                $out[$module['slug']] = $actions;
            }
        }

        return $out;
    }

    /**
     * Whether these abilities allow the action on the module as it is now: an
     * action switched off in the generator is off for every key.
     *
     * @param array<string, mixed> $abilities
     * @param array<string, mixed> $module
     */
    public static function allows(array $abilities, array $module, $action)
    {
        return in_array($action, Definition::apiActions($module), true)
            && in_array($action, (array) ($abilities[$module['slug']] ?? []), true);
    }
}
