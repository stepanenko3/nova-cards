
# Cards for Laravel Nova

[![Latest Version on Packagist](https://img.shields.io/packagist/v/stepanenko3/nova-cards.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/nova-cards)
[![Total Downloads](https://img.shields.io/packagist/dt/stepanenko3/nova-cards.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/nova-cards)
[![License](https://poser.pugx.org/stepanenko3/nova-cards/license)](https://packagist.org/packages/stepanenko3/nova-cards)

![screenshot of cards](screenshots/cards.png)
![screenshot of cards](screenshots/cards-2.png)

## List of Cards

- BlockchainExchangeCard (deleted)
- CacheCard (Use stepanenkoe/nova-command-runner for cache manipulations)
- CountdownCard
- EmbedCard
- EnvironmentCard
- HtmlCard
- LinkableCard
- PercentageCard
- ScheduledJobsCard
- SslCard
- SystemResourcesCard
- VersionsCard
- WorldClockCard
- WeatherCard
- CalendarCard
- NovaReleaseCard (Use stepanenko3/nova-health for outdated packages)
- GreeterCard

## Requirements

- `php: ^8.2`
- `laravel/framework: ^12.0|^13.0`
- `laravel/nova: ^5.0`

## Installation

```bash
# Install the package
composer require stepanenko3/nova-cards
```

Register the cards with Nova in the `cards()` method of the your Dashboards class:

```php
// in app/Nova/Dashborads/Cards.php

use Illuminate\Support\Facades\Storage;
use Stepanenko3\NovaCards\Cards\GreeterCard;
use Stepanenko3\NovaCards\Cards\CountdownCard;
use Stepanenko3\NovaCards\Cards\EmbedCard;
use Stepanenko3\NovaCards\Cards\EnvironmentCard;
use Stepanenko3\NovaCards\Cards\HtmlCard;
use Stepanenko3\NovaCards\Cards\LinkableCard;
use Stepanenko3\NovaCards\Cards\PercentageCard;
use Stepanenko3\NovaCards\Cards\ScheduledJobsCard;
use Stepanenko3\NovaCards\Cards\SslCard;
use Stepanenko3\NovaCards\Cards\SystemResourcesCard;
use Stepanenko3\NovaCards\Cards\VersionsCard;
use Stepanenko3\NovaCards\Cards\WorldClockCard;
use Stepanenko3\NovaCards\Cards\WeatherCard;
use Stepanenko3\NovaCards\Cards\CalendarCard;

public function cards()
{
    $user = auth()->user();

    return [
        GreeterCard::make()
            ->user(
                name: $user->name,
                title: 'Admin',
            )
            ->message(
                text: 'Welcome back,',
            )
            ->button(
                name: 'Profile',
                target: '/nova/resources/users/' . $user->id,
            )
            ->button(
                name: 'Users',
                target: '/nova/resources/users',
            )
            ->avatar(
                url: $user->avatar
                    ? Storage::disk('public')->url($user->avatar)
                    : 'https://ui-avatars.com/api/?size=300&color=7F9CF5&background=EBF4FF&name=' . urlencode($user->name)
            ),

        (new WeatherCard)
            ->pollingTime(60000) // Optional
            ->startPolling(), // Optional. Auto start polling

        (new CalendarCard),

        (new LinkableCard)
            ->title('Docs') // Required
            ->subtitle('subtitle') // Optional
            ->url('/') // Required
            ->target('_blank'), // Default: _self

        (new SystemResourcesCard),

        (new VersionsCard),

        (new ScheduledJobsCard)
            ->startPolling() // Optional. Auto start polling
            ->pollingTime(1000)
            ->width('1/2'),

        (new EnvironmentCard),

        (new SslCard)
            ->domain('test.com'), // Required

        (new SslCard)
            ->domain('laravel.com'), // Required

        (new HtmlCard)
            ->width('1/3')
            ->html('<h1>Hello World!</h1>'), // Required

        (new HtmlCard)
            ->width('1/3')
            ->markdown('# Hello World!'), // Required

        (new HtmlCard)
            ->width('1/3')
            ->view('cards.hello', ['name' => 'World']), // Required

        (new PercentageCard)
            ->name('Demo percents') // Optional
            ->label('$') // Optional
            ->count(33) // Required
            ->total(1000) // Required
            ->percentagePrecision(2), // Default: 2

        (new CountdownCard)
            ->to(now()->addDays(30)) // Required
            ->title('30 Days Later') // Optional
            ->label('30 Days Later'), // Optional

        (new WorldClockCard())
            ->timezones([ // Required
                'Europe/Kiev',
                'Asia/Tehran',
                'America/new_york',
                'America/los_angeles',
            ])
            ->title(__('World Clock')), // Optional

        // A most simple embed
        (new EmbedCard)
            ->url('https://www.youtube.com/embed/WhWc3b3KhnY'), // Required

        // A more complex embed of raw <iframe>...</iframe> HTML
        (new EmbedCard)
            ->withoutPadding() // Optional remove padding in card
            ->url('https://www.youtube.com/embed/WhWc3b3KhnY'), // Required
    ];
}
```

## Usage

Open your Dashboard in your Nova app to see the cards. Cards also work in a resource's or lens's `cards()` method.

### Weather

The weather card uses [OpenWeather](https://openweathermap.org/api). Set your API key in `.env`:

```dotenv
OPENWEATHER_API_KEY=your-key
```

(`OPENWAETHER_API_KEY` and `OPEN_WEATHER_TOKEN` are still read for backwards compatibility.)

### Polling

`SystemResourcesCard`, `VersionsCard`, `ScheduledJobsCard`, `SslCard` and `WeatherCard` have a refresh button and
can poll: `->pollingTime($ms)` sets the interval (default 10 seconds) and `->startPolling()` starts polling when the
dashboard opens.

### Scripts in HtmlCard

`<script>` tags in the HTML of an `HtmlCard` (from `->html()`, `->markdown()` or `->view()`) are run when the card is
shown. Only put trusted HTML there, never user input.

### Cards on resource pages

The cards are ordinary Nova cards, so they also work on a resource's index and detail pages: return them from the
resource's `cards()` method. Use `->onlyOnDetail()` for the detail page.

```php
// in app/Nova/Post.php

use Laravel\Nova\Http\Requests\NovaRequest;
use Stepanenko3\NovaCards\Cards\HtmlCard;
use Stepanenko3\NovaCards\Cards\PercentageCard;

public function cards(NovaRequest $request): array
{
    return [
        (new PercentageCard)->name('Published')->count(5)->total(20),
        (new HtmlCard)->markdown('**Shown on the detail page**')->onlyOnDetail(),
    ];
}
```

### Translations

The cards use the app's locale (`APP_LOCALE`). The package ships English and Ukrainian strings. They are also used for
`__()` in PHP, e.g. `GreeterCard::make()->message(text: __('Welcome back,'))`.

To change a string or add a language, publish the files and edit or copy them:

```bash
php artisan vendor:publish --tag=nova-cards-lang
```

This creates `lang/vendor/nova-cards/{locale}.json`. Strings in it (and in Nova's own `lang/vendor/nova/{locale}.json`)
win over the package's. Dates and "in 2 months" texts follow the app's locale, too.

## Development

```bash
npm ci
npm run build   # dist/ is committed
npm test        # mounts every card from dist/ in JSDOM
composer test   # PHPUnit; needs laravel/nova or the stub in tests/Fixtures/nova-stub
```

## Screenshots

![screenshot of cards](screenshots/cards-dark.png)
![screenshot of cards](screenshots/cards-2-dark.png)
![screenshot of cards](screenshots/cards-mobile.png)

## Credits

- [Artem Stepanenko](https://github.com/stepanenko3)

## Contributing

Thank you for considering contributing to this package! Please create a pull request with your contributions with detailed explanation of the changes you are proposing.

## License

This package is open-sourced software licensed under the [MIT license](LICENSE.md).
