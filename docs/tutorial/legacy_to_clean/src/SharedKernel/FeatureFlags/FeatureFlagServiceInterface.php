<?php

declare(strict_types=1);

namespace App\SharedKernel\FeatureFlags;

/**
 * Zintegrowany port dla modułu sprawdzającego konfigurację środowiskową.
 * Ten interfejs dziedziczy warstwa SharedKernel i jest dostępny przez infrastrukturę wszystkich
 * modułów Modularnego Monolitu (np. i przez "Orders" i przez "Notifications").
 */
interface FeatureFlagServiceInterface
{
    /**
     * @param string $featureName Klucz przełącznika (np. 'use_baselinker_v2_api')
     * @param array $context Kontekst by wspierać np. % release użytkowników.
     */
    public function isEnabled(string $featureName, array $context = []): bool;
}
