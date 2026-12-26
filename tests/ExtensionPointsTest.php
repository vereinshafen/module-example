<?php

namespace Vereinshafen\Example\Tests;

use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Vereinshafen\Core\Kernel;
use Vereinshafen\Core\Tests\Support\ExtensionPointCensus;
use Vereinshafen\Core\Tests\Support\ModulePlaces;
use Vereinshafen\Core\Tests\Support\ModuleTestCase;
use Vereinshafen\Example\ExampleModule;

// The module's tests are not autoloaded; the shared trait and the helper are loaded here.
require_once __DIR__ . '/ExampleFixture.php';
require_once __DIR__ . '/ExtensionPointGaps.php';

#[SkipDatabaseRollback]
final class ExtensionPointsTest extends ModuleTestCase
{
    use ExampleFixture;

    private const string INTERFACE = 'Vereinshafen\\Core\\Menu\\MenuContributorInterface';
    private const string TAG = 'vereinshafen.menu';

    #[Test]
    public function MOD_11_EveryPointHasAnExample(): void
    {
        $client = self::startExample();
        // Stored files have no place in the census; an upload through the module's own page leaves one.
        self::postNote($client, 'Protokoll', self::upload('Protokoll.txt', 'Steg streichen'));

        // The plain kernel switches on every core module the application ships, the kernel of the tests does not.
        $kernel = new Kernel('test', false);
        $census = new ExtensionPointCensus($kernel);
        $interfaces = $census->taggedInterfaces();
        self::assertNotEmpty($interfaces, 'The application tags the services of no interface.');
        self::assertNotEmpty(ExtensionPointCensus::MANIFEST_METHODS);

        $module = new ExampleModule();
        $manifest = [];
        foreach (ExtensionPointCensus::MANIFEST_METHODS as $method) {
            $manifest[$method] = $module->{$method}();
        }

        $gaps = ExtensionPointGaps::find($interfaces, self::taggedClasses($interfaces), $manifest, $census->modulePlaces('example'), self::fileRows());
        $kernel->shutdown();

        self::assertSame([], $gaps, 'The module has no example for these extension points.');
    }

    #[Test]
    public function MOD_11_InterfaceWithoutExampleReported(): void
    {
        $planted = 'Vereinshafen\\Planted\\PlantedInterface';
        $interfaces = [self::INTERFACE => [self::TAG], $planted => ['planted.tag']];
        $tagged = [self::TAG => ['Vereinshafen\\Example\\ExampleMenu'], 'planted.tag' => ['Vereinshafen\\Planted\\Service']];

        $gaps = ExtensionPointGaps::find($interfaces, $tagged, self::fullManifest(), self::fullPlaces(), 1);

        self::assertCount(1, $gaps);
        self::assertStringContainsString($planted, $gaps[0]);
        self::assertStringContainsString('planted.tag', $gaps[0]);
    }

    #[Test]
    public function MOD_11_EmptyManifestMethodReported(): void
    {
        $method = ExtensionPointCensus::MANIFEST_METHODS[0];
        $manifest = self::fullManifest();
        $manifest[$method] = [];

        $gaps = ExtensionPointGaps::find(...[...self::fullInput(), 'manifest' => $manifest]);

        self::assertCount(1, $gaps);
        self::assertStringContainsString($method, $gaps[0]);
    }

    /** @return iterable<string, array{string}> one case per constructor parameter of ModulePlaces */
    public static function places(): iterable
    {
        foreach ((new ReflectionMethod(ModulePlaces::class, '__construct'))->getParameters() as $parameter) {
            yield $parameter->getName() => [$parameter->getName()];
        }
    }

    #[Test]
    #[DataProvider('places')]
    public function MOD_11_EmptyPlaceReported(string $place): void
    {
        $values = self::fullPlaceValues();
        $values[$place] = [];

        $places = new ModulePlaces(...$values);
        $gaps = ExtensionPointGaps::find(...[...self::fullInput(), 'places' => $places]);

        self::assertCount(1, $gaps);
        self::assertStringContainsString($place, $gaps[0]);
    }

    #[Test]
    public function MOD_11_NoStoredFileReported(): void
    {
        self::assertSame([], ExtensionPointGaps::find(...self::fullInput()), 'The complete input already has a gap.');

        $gaps = ExtensionPointGaps::find(...[...self::fullInput(), 'storedFiles' => 0]);

        self::assertCount(1, $gaps);
        self::assertStringContainsString('stored files', $gaps[0]);
    }

    /**
     * The classes of the services carrying each tag of $interfaces, from a fresh build of a second plain kernel
     * with nothing removed.
     *
     * @param array<string, list<string>> $interfaces
     *
     * @return array<string, list<string>>
     */
    private static function taggedClasses(array $interfaces): array
    {
        $kernel = new Kernel('test', false);
        (new ReflectionMethod($kernel, 'initializeBundles'))->invoke($kernel);
        $builder = (new ReflectionMethod($kernel, 'buildContainer'))->invoke($kernel);
        if (!$builder instanceof ContainerBuilder) {
            throw new LogicException('The kernel built no container.');
        }
        $builder->getCompilerPassConfig()->setRemovingPasses([]);
        $builder->compile();

        $classes = [];
        foreach ($interfaces as $tags) {
            foreach ($tags as $tag) {
                $classes[$tag] = [];
                foreach (array_keys($builder->findTaggedServiceIds($tag)) as $id) {
                    $classes[$tag][] = $builder->getDefinition($id)->getClass() ?? $id;
                }
            }
        }

        return $classes;
    }

    /** @return array{interfaces: array<string, list<string>>, taggedClasses: array<string, list<string>>, manifest: array<string, mixed>, places: ModulePlaces, storedFiles: int} input without a gap */
    private static function fullInput(): array
    {
        return [
            'interfaces' => [self::INTERFACE => [self::TAG]],
            'taggedClasses' => [self::TAG => ['Vereinshafen\\Core\\Menu\\CoreMenu', 'Vereinshafen\\Example\\ExampleMenu']],
            'manifest' => self::fullManifest(),
            'places' => self::fullPlaces(),
            'storedFiles' => 1,
        ];
    }

    /** @return array<string, list<string>> */
    private static function fullManifest(): array
    {
        $manifest = [];
        foreach (ExtensionPointCensus::MANIFEST_METHODS as $method) {
            $manifest[$method] = ['example.' . $method];
        }

        return $manifest;
    }

    private static function fullPlaces(): ModulePlaces
    {
        return new ModulePlaces(...self::fullPlaceValues());
    }

    /** @return array<string, list<string>> a non-empty value for every constructor parameter of ModulePlaces */
    private static function fullPlaceValues(): array
    {
        $values = [];
        foreach (self::places() as [$place]) {
            $values[$place] = ['example_' . $place];
        }

        return $values;
    }
}
