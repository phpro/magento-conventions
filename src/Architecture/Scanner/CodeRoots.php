<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Architecture\Scanner;

/**
 * Finds the directories that hold a vendor's modules from the autoload section of the project's composer.json.
 *
 * @internal
 */
final class CodeRoots
{
    private const FALLBACK = 'app/code';
    private const GENERATED = 'generated/code';

    /**
     * @param list<string> $vendors
     * @return list<string> absolute directories whose children are the modules of one vendor
     */
    public static function vendorDirectories(string $projectRoot, array $vendors): array
    {
        $autoload = self::autoload($projectRoot);

        $psr4 = [];
        foreach ($autoload['psr-4'] ?? [] as $prefix => $paths) {
            if (preg_match('/^(\w+)\\\\$/', (string) $prefix, $match)) {
                $psr4[$match[1]] = self::paths($paths);
            }
        }
        $psr0Roots = self::paths($autoload['psr-0'][''] ?? []);
        if ($psr4 === [] && $psr0Roots === []) {
            $psr0Roots = [self::FALLBACK];
        }

        $directories = [];
        foreach ($vendors as $vendor) {
            foreach ($psr4[$vendor] ?? [] as $path) {
                $directories[] = $projectRoot . '/' . $path;
            }
            foreach ($psr0Roots as $path) {
                $directories[] = $projectRoot . '/' . $path . '/' . $vendor;
            }
        }

        return array_values(array_unique($directories));
    }

    /**
     * Vendors are the folders directly under the code roots that hold at least one module. Magento and hidden
     * folders are skipped. A project that copies third-party vendors into its code root names its own through
     * the environment variable instead.
     *
     * @return list<string> sorted vendor names
     */
    public static function detectVendors(string $projectRoot): array
    {
        $autoload = self::autoload($projectRoot);

        $candidates = [];
        foreach ($autoload['psr-4'] ?? [] as $prefix => $paths) {
            if (preg_match('/^(\w+)\\\\$/', (string) $prefix, $match)) {
                $candidates[] = $match[1];
            }
        }
        $psr0Roots = self::paths($autoload['psr-0'][''] ?? []);
        if (($autoload['psr-4'] ?? []) === [] && $psr0Roots === []) {
            $psr0Roots = [self::FALLBACK];
        }
        foreach ($psr0Roots as $root) {
            foreach (glob($projectRoot . '/' . $root . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
                $candidates[] = basename($dir);
            }
        }

        $vendors = [];
        foreach (array_unique($candidates) as $vendor) {
            if ($vendor === 'Magento' || str_starts_with($vendor, '.')) {
                continue;
            }
            foreach (self::vendorDirectories($projectRoot, [$vendor]) as $dir) {
                if (glob($dir . '/*/etc/module.xml')) {
                    $vendors[] = $vendor;
                    break;
                }
            }
        }
        sort($vendors);

        return $vendors;
    }

    /** @return array<string, mixed> */
    private static function autoload(string $projectRoot): array
    {
        $file = $projectRoot . '/composer.json';
        if (!is_file($file)) {
            return [];
        }
        $composer = json_decode((string) file_get_contents($file), true);

        return is_array($composer) && is_array($composer['autoload'] ?? null) ? $composer['autoload'] : [];
    }

    /**
     * @param string|list<string> $paths
     * @return list<string> normalized project-relative paths without generated code
     */
    private static function paths(string|array $paths): array
    {
        $result = [];
        foreach ((array) $paths as $path) {
            $path = trim((string) preg_replace('#^\./#', '', (string) $path), '/');
            if ($path === self::GENERATED || str_starts_with($path, self::GENERATED . '/')) {
                continue;
            }
            $result[] = $path;
        }

        return $result;
    }
}
