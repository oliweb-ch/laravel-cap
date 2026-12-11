<?php

namespace LaravelCap;

use Illuminate\Http\Client\Factory as HttpFactory;
use LaravelCap\Events\CapMisconfigured;
use LaravelCap\Events\CapServerUnreachable;
use LaravelCap\Exceptions\CapVerificationException;

class Cap
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly array $config,
    ) {}

    public function verify(string $token): bool
    {
        $data = $this->call($token);
        if ($data === null) return $this->failOpen();
        return (bool) ($data['success'] ?? false);
    }

    public function verifyOrFail(string $token): void
    {
        if (! $this->verify($token)) {
            throw new CapVerificationException();
        }
    }

    /**
     * Vérifie le token et retourne la réponse complète de /siteverify.
     *
     * Utile pour accéder aux champs optionnels : riskFlags, behavior, agent,
     * account (account protection), device.pawprint, rules, etc.
     *
     * En cas de panne infra (timeout, 5xx), respecte fail_open :
     * retourne ['success' => true] si fail_open est actif, ['success' => false] sinon.
     */
    public function verifyDetailed(string $token): array
    {
        $data = $this->call($token);
        if ($data === null) return ['success' => $this->failOpen()];
        return $data;
    }

    /**
     * Exécute la requête HTTP vers /siteverify et gère les erreurs.
     *
     * @return array|null  null = panne infra (timeout / 5xx)
     */
    private function call(string $token): ?array
    {
        try {
            $response = $this->http
                ->timeout($this->config['timeout'])
                ->asJson()
                ->post($this->siteVerifyUrl(), [
                    'secret'   => $this->config['secret'],
                    'response' => $token,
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
