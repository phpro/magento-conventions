<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Architecture\Scanner;

/**
 * Scans project modules for the [arch] rules in magento-php and magento-di. The code roots come from the
 * autoload section of the composer.json in the project root.
 *
 * @internal Use ArchitectureTest, only its environment variables are public API.
 */
final class ModuleScanner
{
    /** @var array<string, array{name: string, dir: string, sequence: list<string>}> keyed by "Vendor\Module" */
    private array $modules = [];

    /** @param list<string> $vendors */
    public function __construct(private readonly string $root, private readonly array $vendors)
    {
        $this->discoverModules();
    }

    /** @return list<string> sorted violation keys */
    public function scan(): array
    {
        $violations = [];
        $edges = [];

        foreach ($this->modules as $namespace => $module) {
            foreach ($this->phpFiles($module['dir']) as $file) {
                $relative = $this->relative($file);
                $code = $this->stripComments((string) file_get_contents($file));

                foreach ($this->usedModules($code, $namespace) as $used) {
                    $edges[$namespace][$used] = true;
                    if (!in_array($this->modules[$used]['name'], $module['sequence'], true)) {
                        $violations[] = sprintf('missing-sequence:%s->%s', $module['name'], $this->modules[$used]['name']);
                    }
                }

                if (preg_match('#/Setup/(InstallSchema|UpgradeSchema|InstallData|UpgradeData)\.php$#', $relative)) {
                    $violations[] = 'legacy-setup:' . $relative;
                }

                if (preg_match('#/(Plugin|Observer)/#', $relative) && $this->touchesDatabase($code)) {
                    $violations[] = 'sql-in-plugin-observer:' . $relative;
                }

                if (str_contains($relative, '/Plugin/')) {
                    foreach ($this->aroundMethodsWithoutReason((string) file_get_contents($file)) as $method) {
                        $violations[] = sprintf('around-reason:%s::%s', $relative, $method);
                    }
                }
            }

            foreach ($module['sequence'] as $sequenced) {
                foreach ($this->modules as $otherNamespace => $other) {
                    if ($other['name'] === $sequenced) {
                        $edges[$namespace][$otherNamespace] = true;
                    }
                }
            }

            foreach ($this->diFiles($module['dir']) as $diFile) {
                foreach ($this->corePreferences($diFile) as $for) {
                    $violations[] = sprintf('core-preference:%s:%s', $this->relative($diFile), $for);
                }
            }
        }

        foreach ($this->cycles($edges) as $cycle) {
            $violations[] = 'cycle:' . implode(',', $cycle);
        }

        $violations = array_values(array_unique($violations));
        sort($violations);

        return $violations;
    }

    private function discoverModules(): void
    {
        foreach ($this->vendors as $vendor) {
            foreach (CodeRoots::vendorDirectories($this->root, [$vendor]) as $vendorDir) {
                foreach (glob($vendorDir . '/*/etc/module.xml') ?: [] as $moduleXml) {
                    $this->registerModule($vendor, $moduleXml);
                }
            }
        }
    }

    private function registerModule(string $vendor, string $moduleXml): void
    {
        $dir = dirname($moduleXml, 2);
        $short = basename($dir);
        $key = $vendor . '\\' . $short;
        if ($short === 'Architecture' || isset($this->modules[$key])) {
            return;
        }
        $xml = $this->loadXml($moduleXml);
        if (!isset($xml->module['name'])) {
            return;
        }
        $sequence = [];
        foreach ($xml->module->sequence->module ?? [] as $sequenced) {
            $sequence[] = (string) $sequenced['name'];
        }
        $this->modules[$key] = [
            'name' => (string) $xml->module['name'],
            'dir' => $dir,
            'sequence' => $sequence,
        ];
    }

    /** @return iterable<string> */
    private function phpFiles(string $dir): iterable
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            if ($file->getExtension() === 'php' && !str_contains(substr($path, strlen($dir)), '/Test/')) {
                yield $path;
            }
        }
    }

    /** @return list<string> */
    private function diFiles(string $dir): array
    {
        $files = [];
        if (!is_dir($dir . '/etc')) {
            return $files;
        }
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir . '/etc', \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->getFilename() === 'di.xml') {
                $files[] = str_replace('\\', '/', $file->getPathname());
            }
        }

        return $files;
    }

    private function relative(string $path): string
    {
        return ltrim(substr(str_replace('\\', '/', $path), strlen(rtrim(str_replace('\\', '/', $this->root), '/'))), '/');
    }

    private function stripComments(string $source): string
    {
        $code = '';
        foreach (token_get_all($source) as $token) {
            if (is_array($token)) {
                if ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT) {
                    continue;
                }
                $code .= $token[1];
            } else {
                $code .= $token;
            }
        }

        return $code;
    }

    /** @return list<string> namespaces of other project modules referenced by the code */
    private function usedModules(string $code, string $own): array
    {
        $used = [];
        foreach ($this->vendors as $vendor) {
            if (preg_match_all('/(?<![\w\\\\])\\\\?' . preg_quote($vendor, '/') . '\\\\(\w+)\\\\[A-Za-z]/', $code, $matches)) {
                foreach ($matches[1] as $short) {
                    $namespace = $vendor . '\\' . $short;
                    if ($namespace !== $own && isset($this->modules[$namespace])) {
                        $used[$namespace] = $namespace;
                    }
                }
            }
        }

        return array_values($used);
    }

    private function touchesDatabase(string $code): bool
    {
        return (bool) preg_match(
            '/ResourceConnection|->getConnection\s*\(|\b(?:SELECT\s[\s\S]{1,500}?\sFROM|INSERT\s+INTO|DELETE\s+FROM|UPDATE\s+\S+\s+SET)\b/',
            $code
        );
    }

    /** @return list<string> */
    private function aroundMethodsWithoutReason(string $source): array
    {
        $missing = [];
        preg_match_all(
            '/(\/\*\*(?:(?!\*\/).)*\*\/\s*)?(?:#\[[^\]]*\]\s*)*(?:(?:public|final)\s+)*function\s+(around[A-Z]\w*)\s*\(/s',
            $source,
            $matches,
            PREG_SET_ORDER
        );
        foreach ($matches as $match) {
            if (!preg_match('/@around-reason[ \t]+[^\s*]/', $match[1])) {
                $missing[] = $match[2];
            }
        }

        return $missing;
    }

    /** A file that does not parse must stop the scan: skipping it would hide every finding it holds. */
    private function loadXml(string $file): \SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_file($file);
        $error = libxml_get_last_error();
        if ($previous === false) {
            libxml_clear_errors();
        }
        libxml_use_internal_errors($previous);
        if ($xml === false) {
            throw new \RuntimeException(sprintf(
                'Cannot parse %s: %s on line %d',
                $file,
                $error === false ? 'unknown error' : trim($error->message),
                $error === false ? 0 : $error->line
            ));
        }

        return $xml;
    }

    public function moduleCountFor(string $vendor): int
    {
        return count(array_filter(array_keys($this->modules), static fn (string $key): bool => str_starts_with($key, $vendor . '\\')));
    }

    /** @return list<string> the "for" class of each concrete core preference */
    private function corePreferences(string $diFile): array
    {
        $xml = $this->loadXml($diFile);
        $found = [];
        foreach ($xml->xpath('//preference') ?: [] as $preference) {
            $for = ltrim((string) $preference['for'], '\\');
            $type = ltrim((string) $preference['type'], '\\');
            if (!str_starts_with($for, 'Magento\\') || str_ends_with($for, 'Interface')) {
                continue;
            }
            $source = $this->preferenceSource($type);
            if ($source !== null && ($this->interceptsConstructor($source) || $this->hasPreferenceReason($source))) {
                continue;
            }
            $found[] = $for;
        }

        return $found;
    }

    /** @return string|null the source of the preference type, when it lives in a scanned module */
    private function preferenceSource(string $type): ?string
    {
        $parts = explode('\\', $type);
        $module = $this->modules[($parts[0] ?? '') . '\\' . ($parts[1] ?? '')] ?? null;
        if ($module === null) {
            return null;
        }
        $file = $module['dir'] . '/' . implode('/', array_slice($parts, 2)) . '.php';
        if (!is_file($file)) {
            return null;
        }

        return (string) file_get_contents($file);
    }

    private function interceptsConstructor(string $source): bool
    {
        $code = $this->stripComments($source);

        preg_match_all('/function\s+(\w+)\s*\(/', $code, $methods);

        return (bool) preg_match('/\bextends\b/', $code) && $methods[1] === ['__construct'];
    }

    /** Only the docblock directly above the class declaration counts, so a tag on a method or the file does not. */
    private function hasPreferenceReason(string $source): bool
    {
        preg_match_all(
            '/(\/\*\*(?:(?!\*\/).)*\*\/)\s*(?:#\[(?:[^\[\]]|\[[^\]]*\])*\]\s*)*(?:(?:final|abstract|readonly)\s+)*class\s+\w+/s',
            $source,
            $matches
        );
        foreach ($matches[1] as $docblock) {
            if (preg_match('/@preference-reason[ \t]+[^\s*]/', $docblock)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, array<string, true>> $edges
     * @return list<list<string>> strongly connected components with more than one module, as module names
     */
    private function cycles(array $edges): array
    {
        $index = 0;
        $stack = [];
        $onStack = [];
        $indices = [];
        $low = [];
        $components = [];

        $visit = function (string $node) use (&$visit, &$index, &$stack, &$onStack, &$indices, &$low, &$components, $edges): void {
            $indices[$node] = $low[$node] = $index++;
            $stack[] = $node;
            $onStack[$node] = true;
            foreach (array_keys($edges[$node] ?? []) as $next) {
                if (!isset($indices[$next])) {
                    $visit($next);
                    $low[$node] = min($low[$node], $low[$next]);
                } elseif (!empty($onStack[$next])) {
                    $low[$node] = min($low[$node], $indices[$next]);
                }
            }
            if ($low[$node] === $indices[$node]) {
                $component = [];
                do {
                    $member = array_pop($stack);
                    unset($onStack[$member]);
                    $component[] = $this->modules[$member]['name'];
                } while ($member !== $node);
                if (count($component) > 1) {
                    sort($component);
                    $components[] = $component;
                }
            }
        };

        foreach (array_keys($this->modules) as $node) {
            if (!isset($indices[$node])) {
                $visit($node);
            }
        }

        return $components;
    }
}
