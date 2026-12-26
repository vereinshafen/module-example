<?php

namespace Vereinshafen\Example\Tests;

use ReflectionMethod;
use Vereinshafen\Core\Tests\Support\ModulePlaces;

/**
 * Compares what the application collects from modules with what the example module brings (MOD-11):
 * one finding per extension point the module has no example for. Pure: the census hands in what it found.
 */
final class ExtensionPointGaps
{
    /** The classes of the module start with this. */
    public const string MODULE_NAMESPACE = 'Vereinshafen\\Example\\';

    /**
     * @param array<string, list<string>> $interfaces    tagged interface => its tags, as the application gathers services
     * @param array<string, list<string>> $taggedClasses tag => classes of every service carrying it
     * @param array<string, mixed>        $manifest      manifest method => what it returned for the module
     * @param ModulePlaces                $places        what the application reads or records for the module
     * @param int                         $storedFiles   rows of core__file with the module as owner
     *
     * @return list<string> one finding per gap, naming what is missing
     */
    public static function find(array $interfaces, array $taggedClasses, array $manifest, ModulePlaces $places, int $storedFiles): array
    {
        $gaps = [];

        foreach ($interfaces as $interface => $tags) {
            foreach ($tags as $tag) {
                $examples = array_filter(
                    $taggedClasses[$tag] ?? [],
                    static fn(string $class): bool => str_starts_with($class, self::MODULE_NAMESPACE)
                );
                if ($examples === []) {
                    $gaps[] = sprintf('No service of the module carries the tag %s of the interface %s.', $tag, $interface);
                }
            }
        }

        foreach ($manifest as $method => $delivered) {
            if (!is_array($delivered) || $delivered === []) {
                $gaps[] = sprintf('The manifest method %s() delivers nothing for the module.', $method);
            }
        }

        foreach ((new ReflectionMethod(ModulePlaces::class, '__construct'))->getParameters() as $parameter) {
            $place = $parameter->getName();
            if ($places->{$place} === []) {
                $gaps[] = sprintf('The place %s is empty for the module.', $place);
            }
        }

        if ($storedFiles < 1) {
            $gaps[] = 'The module has no stored files: no core__file row has it as owner.';
        }

        return $gaps;
    }
}
