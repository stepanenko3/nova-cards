<?php

namespace Stepanenko3\NovaCards\Traits;

trait PollingTrait
{
    public function initPolling(): void
    {
        $this->withMeta([
            'polling' => true,
            'pollingStart' => false,
            'pollingTime' => 10000,
        ]);
    }

    public function startPolling(): static
    {
        return $this->withMeta([
            'pollingStart' => true,
        ]);
    }

    public function pollingTime(
        int $ms = 1000,
    ): static {
        return $this->withMeta([
            'pollingTime' => $ms,
        ]);
    }
}
