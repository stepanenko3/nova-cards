<?php

namespace Stepanenko3\NovaCards\Tests;

use PHPUnit\Framework\Attributes\Test;
use Stepanenko3\NovaCards\Cards\HtmlCard;
use Stepanenko3\NovaCards\Cards\PercentageCard;
use Stepanenko3\NovaCards\Cards\SystemResourcesCard;
use Stepanenko3\NovaCards\Cards\VersionsCard;

class CardsTest extends TestCase
{
    #[Test]
    public function html_card_renders_markdown(): void
    {
        $card = (new HtmlCard())->markdown('# Hello **world**')->center();

        $json = $card->jsonSerialize();

        $this->assertSame('html-card', $json['component']);
        $this->assertStringContainsString('<h1>Hello <strong>world</strong></h1>', $json['content']);
        $this->assertTrue($json['center']);
    }

    #[Test]
    public function polling_options_are_sent_to_the_card(): void
    {
        $this->assertSame(
            ['polling' => true, 'pollingStart' => false, 'pollingTime' => 10000],
            array_intersect_key((new VersionsCard())->jsonSerialize(), array_flip(['polling', 'pollingStart', 'pollingTime'])),
        );

        $json = (new SystemResourcesCard())->startPolling()->pollingTime(2000)->jsonSerialize();

        $this->assertTrue($json['pollingStart']);
        $this->assertSame(2000, $json['pollingTime']);
    }

    #[Test]
    public function percentage_card(): void
    {
        $json = (new PercentageCard())->name('Done')->count(1)->total(4)->jsonSerialize();

        $this->assertSame(['Done', 1, 4], [$json['name'], $json['count'], $json['total']]);
    }
}
