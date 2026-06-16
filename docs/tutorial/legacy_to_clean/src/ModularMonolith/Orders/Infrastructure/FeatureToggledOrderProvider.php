<?php

declare(strict_types=1);

namespace App\ModularMonolith\Orders\Infrastructure;

use App\ModularMonolith\Orders\Application\UseCase\OrderProviderInterface;
use App\SharedKernel\FeatureFlags\FeatureFlagServiceInterface;

/**
 * Wzorzec Decorator / Proxy ukrywający logikę Feature Flagi przed Aplikacją.
 *
 * Ta klasa implementuje ten sam interfejs co zwykły dostawca (np. BaselinkerClient),
 * więc w Dependency Injection (np. services.yaml w Symfony) bindujesz `OrderProviderInterface`
 * do TEJ właśnie klasy.
 * Aplikacja nie ma pojęcia, że ta klasa to tylko 'zwrotnica' decyzyjna!
 */
class FeatureToggledOrderProvider implements OrderProviderInterface
{
    public function __construct(
        private readonly FeatureFlagServiceInterface $featureFlags,

        // Zależności do konkretnych implementacji starszych/nowszych API
        private readonly OrderProviderInterface $legacyProviderV1,
        private readonly OrderProviderInterface $modernProviderV2
    ) {
    }

    /**
     * @return array<int, \App\ModularMonolith\Orders\Application\UseCase\IntegrationOrderDTO>
     */
    public function fetchRecentOrders(string $marketplace): array
    {
        // Sprawdzenie flagi np. w systemie zewnętrznym LaunchDarkly lub zmiennej ENV:
        // Jeśli system administratora przełączy "use_baselinker_v2_api" na true,
        // ruch w aplikacji zostanie w milisekundy skierowany na nową infrastrukturę
        // BEZ DOTYKANIA KODU i deploymentu.

        if ($this->featureFlags->isEnabled('use_baselinker_v2_api')) {
            return $this->modernProviderV2->fetchRecentOrders($marketplace);
        }

        // W innym wypadku (np. 90% serwerów) używa stabilnego starego API
        return $this->legacyProviderV1->fetchRecentOrders($marketplace);
    }
}
