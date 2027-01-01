<?php

namespace LaravelCap;

use Illuminate\Http\Client\Factory as HttpFactory;
use LaravelCap\Events\CapMisconfigured;
use LaravelCap\Events\CapServerUnreachable;
use LaravelCap\Exceptions\CapVerificationException;

class Cap
{
    /** Erreurs 4xx de /siteverify dues au jeton, pas à la configuration. */
    private const TOKEN_REFUSALS = ['Token not found', 'Token expired', 'Action mismatch'];

    public function __construct(
        private readonly HttpFactory $http,
        private readonly array $config,
    ) {}

    /**
     * $action : action attendue (data-cap-action), fixée par le code serveur,
     * jamais lue dans la requête. null = pas de contrôle.
     */
    public function verify(string $token, ?string $action = null): bool
    {
        $data = $this->call($token, ['action' => $action]);
        if ($data === null) return $this->failOpen();
        return (bool) ($data['success'] ?? false);
    }

    public function verifyOrFail(string $token, ?string $action = null): void
    {
        if (! $this->verify($token, $action)) {
            throw new CapVerificationException();
        }
    }

    /**
     * Vérifie le token et retourne la réponse complète de /siteverify.
     *
     * Utile pour accéder aux champs optionnels : riskFlags, behavior, agent,
     * account (account protection), device.pawprint, rules, etc.
     *
     * $account déclenche l'évaluation account protection. $remoteip (IP du
     * visiteur, request()->ip() par défaut) n'est envoyé qu'avec $account.
     *
     * En cas de panne infra (timeout, 5xx), respecte fail_open :
     * retourne ['success' => true] si fail_open est actif, ['success' => false] sinon.
     */
    public function verifyDetailed(
        string $token,
        ?string $action = null,
        ?array $account = null,
        ?string $remoteip = null,
    ): array {
        $data = $this->call($token, [
            'action'   => $action,
            'account'  => $account,
            'remoteip' => $account === null ? null : ($remoteip ?? request()->ip()),
        ]);
        if ($data === null) return ['success' => $this->failOpen()];
        return $data;
    }

    /**
     * Exécute la requête HTTP vers /siteverify et gère les erreurs.
     *
     * @return array|null  null = panne infra (timeout / 5xx)
     */
    private function call(string $token, array $extra = []): ?array
    {
        try {
            $response = $this->http
                ->timeout($this->config['timeout'])
                ->asJson()
                ->post($this->siteVerifyUrl(), [
                    'secret'   => $this->config['secret'],
                    'response' => $token,
                    ...array_filter($extra, fn ($value) => $value !== null),
                ]);
        } catch (\Throwable $e) {
            event(new CapServerUnreachable(
                endpoint: $this->siteVerifyUrl(),
                failOpen: $this->failOpen(),
                exceptionMessage: $e->getMessage(),
                occurredAt: new \DateTimeImmutable(),
            ));
            return null;
        }

        if ($response->serverError()) {
            event(new CapServerUnreachable(
                endpoint: $this->siteVerifyUrl(),
                failOpen: $this->failOpen(),
                exceptionMessage: 'HTTP ' . $response->status(),
                occurredAt: new \DateTimeImmutable(),
            ));
            return null;
        }

        if ($response->clientError()) {
            // Jeton refusé (rejoué, expiré, autre action) : rien à alerter.
            if (in_array($response->json('error'), self::TOKEN_REFUSALS, true)) {
                return ['success' => false];
            }

            event(new CapMisconfigured(
                endpoint: $this->siteVerifyUrl(),
                statusCode: $response->status(),
            ));
            return ['success' => false];
        }

        return $response->json() ?? ['success' => false];
    }

    private function failOpen(): bool
    {
        return (bool) ($this->config['fail_open'] ?? false);
    }

    private function siteVerifyUrl(): string
    {
        return rtrim($this->config['endpoint'], '/') . '/siteverify';
    }
}
