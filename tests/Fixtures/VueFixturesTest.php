<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Tests\Fixtures;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The fixtures of the Vue tests are the forms serialized by the bundle: they are up to date, and the model the Vue
 * components build (dates.submit.json, see dates.test.js) submits back to the same values.
 */
final class VueFixturesTest extends TestCase
{
    private string $timezone;

    /**
     * The data of the time fields (eg. 1970-01-01T13:45:00+00:00) is in the default time zone: the fixtures are the
     * same everywhere.
     */
    protected function setUp(): void
    {
        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('UTC');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function names(): array
    {
        return array_map(static fn (string $name): array => [$name], array_combine(array_keys(VueFixtures::forms()), array_keys(VueFixtures::forms())));
    }

    /**
     * @dataProvider names
     */
    #[DataProvider('names')]
    public function testUpToDate(string $name): void
    {
        $json = VueFixtures::serialize(VueFixtures::forms()[$name]);
        $version = VueFixtures::symfonyVersion();

        if (getenv('UPDATE_VUE_FIXTURES')) {
            file_put_contents(VueFixtures::path($name), $json);
            file_put_contents(VueFixtures::versionPath(), $version."\n");
        }

        // the vars differ between the Symfony versions: compared with the version of the fixtures, a newer one updates them
        $generatedWith = trim((string) file_get_contents(VueFixtures::versionPath()));

        if (version_compare($version, $generatedWith, '<')) {
            $this->markTestSkipped("The Vue fixtures are generated with Symfony {$generatedWith}, this is {$version}.");
        }

        $this->assertSame($generatedWith, $version, "The Vue fixtures are generated with Symfony {$generatedWith}, update them with {$version}: UPDATE_VUE_FIXTURES=1 vendor/bin/phpunit");
        $this->assertFileExists(VueFixtures::path($name));
        $this->assertSame($json, file_get_contents(VueFixtures::path($name)), "The Vue fixture {$name} is not up to date: UPDATE_VUE_FIXTURES=1 vendor/bin/phpunit");
    }

    /**
     * The model of the Vue components (view values, the parts of the compound widgets), submitted as json.
     */
    public function testDatesModelSubmits(): void
    {
        $form = VueFixtures::dates();
        $form->submit(json_decode((string) file_get_contents(VueFixtures::path('dates.submit')), true));

        $this->assertTrue($form->isValid(), (string) $form->getErrors(true));

        $format = static fn (?\DateTimeInterface $date): ?string => $date?->format('Y-m-d H:i:s e');

        $this->assertSame('2025-05-05 00:00:00 UTC', $format($form->get('d_single')->getData()));
        $this->assertSame('2024-02-01 00:00:00 UTC', $format($form->get('d_choice')->getData()));
        $this->assertSame('2024-03-05 00:00:00 UTC', $format($form->get('d_text')->getData()));
        $this->assertSame('13:45:00', $form->get('t_string')->getData());
        $this->assertSame('1970-01-01 08:05:00 UTC', $format($form->get('t_choice')->getData()));
        $this->assertSame('1970-01-01 22:30:00 UTC', $format($form->get('t_text')->getData()));
        // the view time zone (Europe/Budapest) converted to the model time zone
        $this->assertSame('2024-01-15 09:00:00 UTC', $format($form->get('dt_single')->getData()));
        $this->assertSame('2025-01-01 08:00:00 UTC', $format($form->get('dt_parts')->getData()));
        $this->assertSame('c', $form->get('pref')->getData());
        $this->assertSame(['c'], $form->get('pref_multi')->getData());
    }
}
