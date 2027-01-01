<?php

namespace LaravelCap\Tests\Unit;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use LaravelCap\Cap;
use LaravelCap\Events\CapMisconfigured;
use LaravelCap\Exceptions\CapVerificationException;
use LaravelCap\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class CapServiceTest extends TestCase
{
    #[Test]
    public function it_returns_true_when_cap_responds_with_success(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response(['success' => true]),
        ]);

        $this->assertTrue(app(Cap::class)->verify('site-key:id:valid'));
    }

    #[Test]
    public function it_returns_false_when_cap_responds_with_failure(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response(['success' => false]),
        ]);

        $this->assertFalse(app(Cap::class)->verify('site-key:id:invalid'));
    }

    #[Test]
    public function it_returns_false_on_http_server_error(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response([], 500),
        ]);

        $this->assertFalse(app(Cap::class)->verify('site-key:id:any'));
    }

    #[Test]
    public function it_returns_false_on_network_failure(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::failedConnection(),
        ]);

        $this->assertFalse(app(Cap::class)->verify('site-key:id:any'));
    }

    #[Test]
    public function it_throws_on_verify_or_fail_when_invalid(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response(['success' => false]),
        ]);

        $this->expectException(CapVerificationException::class);

        app(Cap::class)->verifyOrFail('site-key:id:invalid');
    }

    #[Test]
    public function it_sends_correct_payload_to_siteverify(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response(['success' => true]),
        ]);

        app(Cap::class)->verify('site-key:id:my');

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://cap.test/site-key/siteverify'
                && $request['secret'] === 'test-secret'
                && $request['response'] === 'site-key:id:my';
        });
    }

    #[Test]
    public function it_returns_true_on_network_failure_when_fail_open(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::failedConnection(),
        ]);

        $this->assertTrue($this->capWithFailOpen()->verify('site-key:id:any'));
    }

    #[Test]
    public function it_returns_true_on_http_server_error_when_fail_open(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response([], 500),
        ]);

        $this->assertTrue($this->capWithFailOpen()->verify('site-key:id:any'));
    }

    #[Test]
    public function it_still_returns_false_on_invalid_token_when_fail_open(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response(['success' => false]),
        ]);

        $this->assertFalse($this->capWithFailOpen()->verify('site-key:id:invalid'));
    }

    #[Test]
    public function it_returns_false_on_http_client_error_even_when_fail_open(): void
    {
        // Un 4xx (ex: token rejoué, secret invalide) n'est pas une défaillance
        // d'infrastructure : fail_open ne doit pas laisser passer la requête.
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response([], 400),
        ]);

        $this->assertFalse($this->capWithFailOpen()->verify('site-key:id:replayed'));
    }

    // -------------------------------------------------------------------------
    // action, account, remoteip
    // -------------------------------------------------------------------------

    #[Test]
    public function it_sends_only_secret_and_response_by_default(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);

        app(Cap::class)->verify('site-key:id:my');

        Http::assertSent(fn (Request $r) => array_keys($r->data()) === ['secret', 'response']);
    }

    #[Test]
    public function it_sends_the_expected_action(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);

        app(Cap::class)->verifyOrFail('site-key:id:my', 'login');

        Http::assertSent(fn (Request $r) => $r['action'] === 'login');
    }

    #[Test]
    public function verify_detailed_sends_account_with_the_visitor_ip(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);

        app(Cap::class)->verifyDetailed('site-key:id:my', account: ['event' => 'login']);

        Http::assertSent(fn (Request $r) => $r['account'] === ['event' => 'login']
            && $r['remoteip'] === '127.0.0.1');
    }

    #[Test]
    public function verify_detailed_accepts_an_explicit_remoteip(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);

        app(Cap::class)->verifyDetailed('site-key:id:my', account: ['event' => 'login'], remoteip: '203.0.113.7');

        Http::assertSent(fn (Request $r) => $r['remoteip'] === '203.0.113.7');
    }

    #[Test]
    #[DataProvider('tokenRefusals')]
    public function a_refused_token_is_not_reported_as_misconfiguration(int $status, string $error): void
    {
        Event::fake([CapMisconfigured::class]);
        Http::fake(['*' => Http::response(['success' => false, 'error' => $error], $status)]);

        $this->assertFalse($this->capWithFailOpen()->verify('site-key:id:my', 'login'));
        Event::assertNotDispatched(CapMisconfigured::class);
    }

    public static function tokenRefusals(): array
    {
        return [
            'rejoué'       => [404, 'Token not found'],
            'expiré'       => [403, 'Token expired'],
            'autre action' => [403, 'Action mismatch'],
        ];
    }

    #[Test]
    #[DataProvider('malformedTokens')]
    public function a_malformed_token_is_refused_without_calling_cap(string $token): void
    {
        Http::fake();

        $this->assertFalse($this->capWithFailOpen()->verify($token));
        Http::assertNothingSent();
    }

    public static function malformedTokens(): array
    {
        return [[''], ['abc'], ['a:b'], ['a::c'], ['a:b:c:d']];
    }

    #[Test]
    public function an_action_mismatch_is_logged_without_the_token(): void
    {
        Log::spy();
        Http::fake(['*' => Http::response(['success' => false, 'error' => 'Action mismatch'], 403)]);

        app(Cap::class)->verify('site-key:id:my', 'login');

        Log::shouldHaveReceived('warning')->once()->with('Cap: action mismatch', ['expected' => 'login']);
    }

    #[Test]
    public function a_wrong_secret_is_still_reported_as_misconfiguration(): void
    {
        Event::fake([CapMisconfigured::class]);
        Http::fake(['*' => Http::response(['success' => false, 'error' => 'Invalid site key or secret'], 403)]);

        $this->assertFalse(app(Cap::class)->verify('site-key:id:my'));
        Event::assertDispatched(CapMisconfigured::class);
    }

    // -------------------------------------------------------------------------
    // Cas limites : endpoint sans slash final
    // -------------------------------------------------------------------------

    #[Test]
    public function it_calls_correct_siteverify_url_when_endpoint_has_no_trailing_slash(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response(['success' => true]),
        ]);

        $this->app['config']->set('cap.endpoint', 'https://cap.test/site-key'); // sans slash final
        $this->app->forgetInstance(Cap::class);

        app(Cap::class)->verify('site-key:id:any');

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://cap.test/site-key/siteverify';
        });
    }

    // -------------------------------------------------------------------------
    // Cas limites : corps de réponse atypiques (200 OK)
    // -------------------------------------------------------------------------

    #[Test]
    public function it_returns_false_when_success_key_is_absent_from_200_response(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response([]), // {}
        ]);

        $this->assertFalse(app(Cap::class)->verify('site-key:id:any'));
    }

    #[Test]
    public function it_returns_false_when_success_value_is_null_in_200_response(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response(['success' => null]),
        ]);

        $this->assertFalse(app(Cap::class)->verify('site-key:id:any'));
    }

    #[Test]
    public function it_returns_false_without_exception_when_response_body_is_invalid_json(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response('this-is-not-json', 200),
        ]);

        // Ne doit pas lever d'exception ; json() retourne null → false
        $result = app(Cap::class)->verify('site-key:id:any');
        $this->assertFalse($result);
    }

    // -------------------------------------------------------------------------
    // verifyDetailed()
    // -------------------------------------------------------------------------

    #[Test]
    public function verify_detailed_returns_full_response_array_on_success(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response([
                'success'   => true,
                'riskFlags' => [],
                'behavior'  => ['score' => 0.9, 'verdict' => 'ok'],
                'account'   => ['verdict' => 'allow', 'pawprint' => 'abc123'],
            ]),
        ]);

        $result = app(Cap::class)->verifyDetailed('site-key:id:valid');

        $this->assertTrue($result['success']);
        $this->assertSame([], $result['riskFlags']);
        $this->assertSame('ok', $result['behavior']['verdict']);
        $this->assertSame('abc123', $result['account']['pawprint']);
    }

    #[Test]
    public function verify_detailed_returns_false_success_when_cap_rejects_token(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response(['success' => false]),
        ]);

        $result = app(Cap::class)->verifyDetailed('site-key:id:invalid');

        $this->assertFalse($result['success']);
    }

    #[Test]
    public function verify_detailed_returns_false_success_on_infra_error(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response([], 500),
        ]);

        $result = app(Cap::class)->verifyDetailed('site-key:id:any');

        $this->assertFalse($result['success']);
    }

    #[Test]
    public function verify_detailed_returns_true_success_on_infra_error_when_fail_open(): void
    {
        Http::fake([
            'https://cap.test/site-key/siteverify' => Http::response([], 500),
        ]);

        $result = $this->capWithFailOpen()->verifyDetailed('site-key:id:any');

        $this->assertTrue($result['success']);
    }

    private function capWithFailOpen(): Cap
    {
        $this->app['config']->set('cap.fail_open', true);
        $this->app->forgetInstance(Cap::class);

        return app(Cap::class);
    }
}
