<?php

namespace Stepanenko3\NovaCards\Tests;

use Illuminate\Support\Facades\File;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Nova;
use PHPUnit\Framework\Attributes\Test;

class TranslationsTest extends TestCase
{
    protected function tearDown(): void
    {
        File::deleteDirectory($this->app->langPath('vendor'));
        Nova::$translations = [];

        parent::tearDown();
    }

    #[Test]
    public function the_cards_strings_follow_the_app_locale(): void
    {
        // #11
        $this->serve('uk');

        $this->assertSame('Вологість', Nova::allTranslations()['Humidity']);
        $this->assertSame(':days дн.', Nova::allTranslations()[':days days']);
    }

    #[Test]
    public function php_messages_are_translated_too(): void
    {
        $this->app->setLocale('uk');

        $this->assertSame('Не вдалося завантажити погоду.', __('The weather could not be loaded.'));
        $this->assertSame('З поверненням,', __('Welcome back,'));

        config(['nova-cards.open_weather_api_key' => null]);
        $this->getJson('/nova-vendor/stepanenko3/nova-cards/weather?q=Kyiv&lang=uk')
            ->assertStatus(422)
            ->assertJson(['message' => 'Вкажіть OPENWEATHER_API_KEY, щоб показати погоду.']);
    }

    #[Test]
    public function the_apps_own_files_win(): void
    {
        File::ensureDirectoryExists($this->app->langPath('vendor/nova-cards'));
        File::put($this->app->langPath('vendor/nova-cards/uk.json'), json_encode(['Humidity' => 'Вогкість']));
        File::ensureDirectoryExists($this->app->langPath('vendor/nova'));
        File::put($this->app->langPath('vendor/nova/uk.json'), json_encode(['Sunrise' => 'Світанок']));

        $this->serve('uk');

        $this->assertSame('Вогкість', Nova::allTranslations()['Humidity']);
        $this->assertSame('Світанок', Nova::allTranslations()['Sunrise']);
        $this->assertSame('Захід сонця', Nova::allTranslations()['Sunset']);
    }

    #[Test]
    public function a_locale_without_a_file_adds_nothing(): void
    {
        $this->serve('xx');

        $this->assertSame([], Nova::allTranslations());
    }

    #[Test]
    public function every_string_the_cards_show_is_in_each_language_file(): void
    {
        $keys = [];

        foreach ([...File::allFiles(__DIR__ . '/../resources/js'), ...File::allFiles(__DIR__ . '/../src')] as $file) {
            preg_match_all('/__\\(([^()]*(?:\\([^()]*\\))?[^()]*)\\)/', $file->getContents(), $calls);

            foreach ($calls[1] as $args) {
                preg_match_all('/\'([^\']+)\'|"([^"]+)"/', $args, $literals, PREG_SET_ORDER);

                foreach ($literals as $literal) {
                    $key = ($literal[2] ?? '') !== '' ? $literal[2] : $literal[1];

                    if (preg_match('/[A-Za-z]/', $key) && $key !== 'days') {
                        $keys[$key] = true;
                    }
                }
            }
        }

        $this->assertNotEmpty($keys);

        foreach (File::files(__DIR__ . '/../resources/lang') as $file) {
            $strings = json_decode($file->getContents(), true);

            $this->assertSame([], array_values(array_diff(array_keys($keys), array_keys($strings))), $file->getFilename());
        }
    }

    #[Test]
    public function the_translations_can_be_published(): void
    {
        $this->artisan('vendor:publish', ['--tag' => 'nova-cards-lang'])->assertSuccessful();

        $this->assertFileExists($this->app->langPath('vendor/nova-cards/uk.json'));
    }

    private function serve(string $locale): void
    {
        Nova::$translations = [];
        $this->app->setLocale($locale);

        event(new ServingNova($this->app, request()));
    }
}
