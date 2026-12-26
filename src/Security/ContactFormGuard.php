<?php

namespace App\Security;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Stops automated submissions without a captcha: the page carries a signed timestamp, so a script cannot post
 * without loading the page nor faster than a person can type, and each visitor has a limited number of attempts.
 */
final readonly class ContactFormGuard
{
    public const string FIELD = '_form_token';
    private const int MIN_SECONDS = 3;
    private const int MAX_SECONDS = 43200;

    public function __construct(
        #[Autowire('%kernel.secret%')]
        #[\SensitiveParameter]
        private string $secret,
        #[Target('contact_form')]
        private RateLimiterFactoryInterface $limiter,
        private ClockInterface $clock,
    ) {
        if ('' === $secret) {
            throw new \LogicException('APP_SECRET must be set, it signs the contact form.');
        }
    }

    public function createToken(): string
    {
        $time = (string) $this->clock->now()->getTimestamp();

        return $time.'.'.$this->sign($time);
    }

    /** @return array{int, string}|null the HTTP status and the message to display, or null when the request is fine */
    public function check(Request $request): ?array
    {
        if (!$this->limiter->create($request->getClientIp())->consume()->isAccepted()) {
            return [Response::HTTP_TOO_MANY_REQUESTS, "Trop d'envois depuis cette connexion. Réessayez dans quelques minutes."];
        }

        [$time, $signature] = explode('.', $request->request->getString(self::FIELD), 2) + ['', ''];
        $age = $this->clock->now()->getTimestamp() - (int) $time;
        if (!hash_equals($this->sign($time), $signature) || $age > self::MAX_SECONDS) {
            return [Response::HTTP_UNPROCESSABLE_ENTITY, 'La page a expiré. Validez de nouveau le formulaire.'];
        }

        return $age < self::MIN_SECONDS
            ? [Response::HTTP_UNPROCESSABLE_ENTITY, 'Envoi trop rapide. Patientez quelques secondes, puis validez de nouveau.']
            : null;
    }

    private function sign(string $time): string
    {
        return hash_hmac('sha256', 'contact-form|'.$time, $this->secret);
    }
}
