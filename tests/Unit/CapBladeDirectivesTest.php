<?php

namespace LaravelCap\Tests\Unit;

use Illuminate\Support\Facades\Blade;
use LaravelCap\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class CapBladeDirectivesTest extends TestCase
{
    #[Test]
    public function cap_directive_renders_widget_with_configured_endpoint(): void
    {
        $html = Blade::render('@cap');

        $this->assertStringContainsString('<cap-widget', $html);
        $this->assertStringContainsString('https://cap.test/site-key/', $html);
        $this->assertStringNotContainsString('data-cap-csp-nonce', $html);
    }

    #[Test]
    public function cap_directive_renders_widget_with_nonce(): void
    {
        $html = Blade::render('@cap("abc123")');

        $this->assertStringContainsString('data-cap-csp-nonce="abc123"', $html);
        $this->assertStringContainsString('data-cap-api-endpoint=', $html);
    }

    #[Test]
    public function cap_directive_escapes_nonce_value(): void
    {
        $html = Blade::render('@cap("<script>alert(1)</script>")');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function cap_directive_renders_action_attribute(): void
    {
        $html = Blade::render('@cap(null, \'login\')');

        $this->assertStringContainsString('data-cap-action="login"', $html);
        $this->assertStringNotContainsString('data-cap-csp-nonce', $html);
        $this->assertStringContainsString('data-cap-api-endpoint=', $html);
    }

    #[Test]
    public function cap_directive_renders_nonce_and_action(): void
    {
        $html = Blade::render('@cap(\'abc123\', \'register\')');

        $this->assertStringContainsString('data-cap-csp-nonce="abc123"', $html);
        $this->assertStringContainsString('data-cap-action="register"', $html);
        $this->assertStringContainsString('data-cap-api-endpoint=', $html);
    }

    #[Test]
    public function cap_directive_rejects_invalid_action(): void
    {
        $this->expectException(\Illuminate\View\ViewException::class);
        Blade::render('@cap(null, \'<script>alert(1)</script>\')');
    }

    #[Test]
    public function cap_directive_rejects_action_with_space(): void
    {
        $this->expectException(\Illuminate\View\ViewException::class);
        Blade::render('@cap(null, \'contact form\')');
    }

    #[Test]
    public function capScripts_directive_renders_script_tag_without_nonce(): void
    {
        $html = Blade::render('@capScripts');

        $this->assertStringContainsString('<script type="module"', $html);
        $this->assertStringContainsString('vendor/cap/cap-widget.js', $html);
        $this->assertStringNotContainsString('nonce', $html);
    }

    #[Test]
    public function capScripts_directive_renders_script_tag_with_nonce(): void
    {
        $html = Blade::render('@capScripts("abc123")');

        $this->assertStringContainsString('nonce="abc123"', $html);
        $this->assertStringContainsString('vendor/cap/cap-widget.js', $html);
    }

    #[Test]
    public function capScripts_directive_escapes_nonce_value(): void
    {
        $html = Blade::render('@capScripts("<script>alert(1)</script>")');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function capStyles_directive_renders_link_tag(): void
    {
        $html = Blade::render('@capStyles');

        $this->assertStringContainsString('<link rel="stylesheet"', $html);
        $this->assertStringContainsString('vendor/cap/cap-widget.css', $html);
    }

    // -------------------------------------------------------------------------
    // @capConfig
    // -------------------------------------------------------------------------

    #[Test]
    public function capConfig_directive_renders_script_with_endpoint_and_token_field(): void
    {
        $html = Blade::render('@capConfig');

        $this->assertStringContainsString('<script>', $html);
        $this->assertStringContainsString('window.CAP_API_ENDPOINT', $html);
        $this->assertStringContainsString('window.CAP_TOKEN_FIELD', $html);
        $this->assertStringContainsString(json_encode(config('cap.endpoint')), $html);
        $this->assertStringContainsString(json_encode(config('cap.token_field')), $html);
    }

    #[Test]
    public function capConfig_directive_renders_without_nonce_by_default(): void
    {
        $html = Blade::render('@capConfig');

        $this->assertStringNotContainsString('nonce=', $html);
    }

    #[Test]
    public function capConfig_directive_renders_script_with_nonce(): void
    {
        $html = Blade::render('@capConfig("abc123")');

        $this->assertStringContainsString('nonce="abc123"', $html);
        $this->assertStringContainsString('window.CAP_API_ENDPOINT', $html);
        $this->assertStringContainsString('window.CAP_TOKEN_FIELD', $html);
    }

    #[Test]
    public function capConfig_directive_escapes_nonce_value(): void
    {
        $html = Blade::render('@capConfig("<script>alert(1)</script>")');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function capConfig_directive_reads_config_at_render_time(): void
    {
        // Premier rendu avec la config par défaut du TestCase
        $html1 = Blade::render('@capConfig');
        $this->assertStringContainsString('cap.test', $html1);

        // Changement de config après le premier rendu
        $this->app['config']->set('cap.endpoint', 'https://new-endpoint.example.com/key/');

        // Le second rendu doit refléter la nouvelle valeur
        // (régression : si la valeur était baked à la compilation Blade, ce test échouerait)
        $html2 = Blade::render('@capConfig');
        $this->assertStringContainsString('new-endpoint.example.com', $html2);
        $this->assertStringNotContainsString('cap.test', $html2);
    }

    #[Test]
    public function cap_directive_accepts_the_same_actions_as_cap(): void
    {
        foreach (['auth.login', str_repeat('a', 64)] as $action) {
            $this->assertStringContainsString(
                'data-cap-action="' . $action . '"',
                Blade::render('@cap(null, $action)', ['action' => $action]),
            );
        }
    }

    #[Test]
    public function cap_directive_rejects_actions_cap_would_drop(): void
    {
        foreach ([str_repeat('a', 65), "login\n", ''] as $action) {
            try {
                Blade::render('@cap(null, $action)', ['action' => $action]);
                $this->fail('Action acceptée : ' . json_encode($action));
            } catch (\Illuminate\View\ViewException $e) {
                $this->assertStringContainsString('invalid action', $e->getMessage());
            }
        }
    }
}
