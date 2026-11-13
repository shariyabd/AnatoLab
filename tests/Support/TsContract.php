<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Reads the frontend's TypeScript interfaces so a Pest test can check real
 * JSON against them (handover 18 W2-INTEGRATE).
 *
 * Deliberately small: it understands the flat `export interface X { readonly
 * key?: T }` style resources/js/types uses — one member per line, inline
 * object types on one line — and string-literal type aliases. That is enough
 * to catch the drift that matters between a Resource and the type a page
 * codes against: a key renamed, dropped, added, or changed between a string,
 * a number, a boolean, a list and an object.
 */
final class TsContract
{
    /** @var array<string, array<string, array{optional: bool, type: string}>> */
    private array $interfaces = [];

    /** @var array<string, string> alias name => primitive it narrows */
    private array $aliases = [];

    public static function load(string ...$relativePaths): self
    {
        $contract = new self;

        foreach ($relativePaths as $path) {
            $source = file_get_contents(base_path($path));

            if ($source === false) {
                throw new RuntimeException("Cannot read {$path}.");
            }

            $contract->parse($source);
        }

        return $contract;
    }

    /**
     * Every problem found checking `$value` against interface `$name`; empty
     * when the JSON matches.
     *
     * @return list<string>
     */
    public function violations(string $name, mixed $value, string $path = '$'): array
    {
        $members = $this->interfaces[$name] ?? throw new RuntimeException("No interface {$name}.");

        if (! is_array($value) || (array_is_list($value) && $value !== [])) {
            return ["{$path}: expected an object for {$name}"];
        }

        $problems = [];

        foreach ($members as $key => $member) {
            if (! array_key_exists($key, $value)) {
                if (! $member['optional']) {
                    $problems[] = "{$path}.{$key}: missing (required by {$name})";
                }

                continue;
            }

            $problem = $this->typeProblem($member['type'], $value[$key]);

            if ($problem !== null) {
                $problems[] = "{$path}.{$key}: {$problem}";
            }
        }

        foreach (array_keys($value) as $key) {
            if (! array_key_exists((string) $key, $members)) {
                $problems[] = "{$path}.{$key}: not declared on {$name}";
            }
        }

        return $problems;
    }

    private function parse(string $source): void
    {
        preg_match_all(
            "/^export type (\\w+) =((?:\\s*\\|?\\s*'[^']*')+)\\s*(?:\\|\\s*\\(string & \\{\\}\\))?\\s*$/m",
            $source,
            $aliases,
            PREG_SET_ORDER,
        );

        foreach ($aliases as $alias) {
            $this->aliases[$alias[1]] = 'string';
        }

        preg_match_all('/^export interface (\w+)[^{]*\{\n(.*?)^\}/ms', $source, $blocks, PREG_SET_ORDER);

        foreach ($blocks as $block) {
            $members = [];

            foreach (explode("\n", $block[2]) as $line) {
                if (preg_match('/^  (?:readonly )?(\w+)(\?)?: (.+?);?$/', $line, $member) === 1) {
                    $members[$member[1]] = ['optional' => $member[2] === '?', 'type' => trim($member[3])];
                }
            }

            $this->interfaces[$block[1]] = $members;
        }
    }

    /**
     * Null when `$value` fits `$type`, else what is wrong. Types it cannot
     * read are accepted: the key check still applies.
     */
    private function typeProblem(string $type, mixed $value): ?string
    {
        $parts = array_map(trim(...), $this->splitUnion($type));
        $accepted = [];

        foreach ($parts as $part) {
            $kind = $this->kindOf($part);

            if ($kind === null) {
                return null;
            }

            $accepted[] = $kind;
        }

        foreach ($accepted as $kind) {
            if ($this->fits($kind, $value)) {
                return null;
            }
        }

        return sprintf('expected %s, got %s', $type, get_debug_type($value));
    }

    /**
     * @return list<string>
     */
    private function splitUnion(string $type): array
    {
        $parts = [];
        $depth = 0;
        $current = '';

        foreach (str_split($type) as $char) {
            $depth += match ($char) {
                '<', '{', '(', '[' => 1,
                '>', '}', ')', ']' => -1,
                default => 0,
            };

            if ($char === '|' && $depth === 0) {
                $parts[] = $current;
                $current = '';

                continue;
            }

            $current .= $char;
        }

        $parts[] = $current;

        return $parts;
    }

    private function kindOf(string $part): ?string
    {
        $part = (string) preg_replace('/^readonly /', '', $part);

        return match (true) {
            in_array($part, ['string', 'number', 'boolean', 'null'], true) => $part,
            $part === 'true' || $part === 'false' => 'boolean',
            $part === '(string & {})' => 'string',
            preg_match("/^'[^']*'$/", $part) === 1 => 'string',
            str_ends_with($part, '[]') => 'list',
            str_starts_with($part, '{') => 'object',
            preg_match('/^(Readonly<)?(Partial<)?Record</', $part) === 1 => 'object',
            isset($this->aliases[$part]) => $this->aliases[$part],
            isset($this->interfaces[$part]) => 'object',
            default => null,
        };
    }

    private function fits(string $kind, mixed $value): bool
    {
        return match ($kind) {
            'string' => is_string($value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            'null' => $value === null,
            'list' => is_array($value) && array_is_list($value),
            // An empty PHP array decodes the same whether it was `[]` or `{}`.
            'object' => is_array($value) && ($value === [] || ! array_is_list($value)),
            default => false,
        };
    }
}
