<?php

namespace LaravelCap;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LaravelCap\Http\Controllers\CapFrameController;
use LaravelCap\Middleware\VerifyCap;

class CapServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/cap.php', 'cap');

        $this->app->singleton(Cap::class, function ($app) {
            return new Cap(
                http: $app->make(HttpFactory::class),
                config: $app->make('config')->get('cap'),
            );
        });
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'cap');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'cap');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/cap.php' => config_path('cap.php'),
            ], 'cap-config');

            $this->publishes([
                __DIR__ . '/../resources/js/cap-widget.js'         => public_path('vendor/cap/cap-widget.js'),
                __DIR__ . '/../resources/js/cap-floating.js'        => public_path('vendor/cap/cap-floating.js'),
                __DIR__ . '/../resources/css/cap-widget.css'        => public_path('vendor/cap/cap-widget.css'),
                __DIR__ . '/../resources/wasm/cap_wasm_bg.wasm'     => public_path('vendor/cap/cap_wasm_bg.wasm'),
                __DIR__ . '/../resources/wasm/cap_wasm.js'          => public_path('vendor/cap/cap_wasm.js'),
                __DIR__ . '/../resources/wasm/hashwx.wasm'          => public_path('vendor/cap/hashwx.wasm'),
            ], 'cap-assets');

            $this->publishes([
                __DIR__ . '/../resources/lang' => lang_path('vendor/cap'),
            ], 'cap-lang');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/cap'),
            ], 'cap-views');
        }

        $this->registerRoute();
        $this->registerMiddleware();
        $this->registerBladeDirectives();
        $this->registerAlertsListener();
        $this->registerCommands();
        $this->registerLivewireComponent();
    }

    private function registerRoute(): void
    {
        Route::get(
            config('cap.frame_route', 'cap-frame'),
            CapFrameController::class
        )->name('cap.frame');
    }

    private function registerMiddleware(): void
    {
        $this->app->make('router')->aliasMiddleware('cap.verify', VerifyCap::class);
    }

    private function registerBladeDirectives(): void
    {
        Blade::directive('cap', function (string $expression) {
            return <<<PHP
            <?php
            [\$_capNonce, \$_capAction] = (function(\$__n = null, \$__a = null) {
                return [\$__n, \$__a];
            })({$expression});
            if (\$_capAction !== null && !preg_match('/^[A-Za-z0-9][A-Za-z0-9_\\/-]{0,99}$/', \$_capAction)) {
                throw new \\InvalidArgumentException('@cap: invalid action "' . \$_capAction . '".');
            }
            \$_capHtml = '<cap-widget data-cap-api-endpoint="' . e(config('cap.endpoint')) . '"';
            if (\$_capNonce  !== null) \$_capHtml .= ' data-cap-csp-nonce="' . e(\$_capNonce)  . '"';
            if (\$_capAction !== null) \$_capHtml .= ' data-cap-action="'    . e(\$_capAction) . '"';
            \$_capHtml .= '></cap-widget>';
            echo \$_capHtml;
            ?>
            PHP;
        });

        Blade::directive('capScripts', function (string $expression) {
            if (empty(trim($expression))) {
                return "<?php echo '<script>window.CAP_CUSTOM_WASM_URL=' . json_encode(asset('vendor/cap/cap_wasm_bg.wasm')) . ';window.CAP_CUSTOM_HASHWX_URL=' . json_encode(asset('vendor/cap/hashwx.wasm')) . '</script>' . '<script type=\"module\" src=\"' . e(asset('vendor/cap/cap-widget.js')) . '\"></script>'; ?>";
            }
            return "<?php echo '<script nonce=\"' . e({$expression}) . '\">window.CAP_CUSTOM_WASM_URL=' . json_encode(asset('vendor/cap/cap_wasm_bg.wasm')) . ';window.CAP_CUSTOM_HASHWX_URL=' . json_encode(asset('vendor/cap/hashwx.wasm')) . ';window.CAP_SCRIPT_NONCE=' . json_encode({$expression}) . ';</script>' . '<script type=\"module\" nonce=\"' . e({$expression}) . '\" src=\"' . e(asset('vendor/cap/cap-widget.js')) . '\"></script>'; ?>";
        });

        Blade::directive('capFrame', function (string $expression) {
            return <<<PHP
            <?php
            [\$_capNonce, \$_capId] = (function(\$__n = null, \$__i = 'cap-frame') { return [\$__n, \$__i]; })({$expression});
            if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', \$_capId) || strlen(\$_capId) > 64) {
                throw new \InvalidArgumentException('@capFrame: invalid id "' . \$_capId . '" — must match ^[A-Za-z][A-Za-z0-9_-]*$ (max 64 characters).');
            }
            \$_capTokenField = e(config('cap.token_field', 'cap-token'));
            \$_capFrameSrc   = e(route('cap.frame'));
            if (\$_capId === 'cap-frame') {
                if (\$_capNonce === null) {
                    echo '<input type="hidden" name="' . \$_capTokenField . '" id="cap-frame-token">'
                       . '<iframe src="' . \$_capFrameSrc . '" id="cap-frame"'
                       . ' style="width:0;height:0;border:0;overflow:hidden;"'
                       . ' title="Cap CAPTCHA" aria-hidden="true"></iframe>'
                       . '<script>'
                       . '(function(){'
                       . 'window.addEventListener(\'message\',function(e){'
                       . 'if(e.origin!==window.location.origin)return;'
                       . 'var _f=document.getElementById(\'cap-frame\');'
                       . 'if(!_f||e.source!==_f.contentWindow)return;'
                       . 'if(!e.data||e.data.type!==\'cap:token\')return;'
                       . 'document.getElementById(\'cap-frame-token\').value=e.data.token;'
                       . '});'
                       . 'window.capSolve=function(){'
                       . 'document.getElementById(\'cap-frame\').contentWindow'
                       . '.postMessage({type:\'cap:start\'},window.location.origin);'
                       . '};'
                       . '})();'
                       . '</script>';
                } else {
                    \$_capNonceE = e(\$_capNonce);
                    echo '<input type="hidden" name="' . \$_capTokenField . '" id="cap-frame-token">'
                       . '<style nonce="' . \$_capNonceE . '">#cap-frame{width:0;height:0;border:0;overflow:hidden;}</style>'
                       . '<iframe src="' . \$_capFrameSrc . '" id="cap-frame"'
                       . ' title="Cap CAPTCHA" aria-hidden="true"></iframe>'
                       . '<script nonce="' . \$_capNonceE . '">'
                       . '(function(){'
                       . 'window.addEventListener(\'message\',function(e){'
                       . 'if(e.origin!==window.location.origin)return;'
                       . 'var _f=document.getElementById(\'cap-frame\');'
                       . 'if(!_f||e.source!==_f.contentWindow)return;'
                       . 'if(!e.data||e.data.type!==\'cap:token\')return;'
                       . 'document.getElementById(\'cap-frame-token\').value=e.data.token;'
                       . '});'
                       . 'window.capSolve=function(){'
                       . 'document.getElementById(\'cap-frame\').contentWindow'
                       . '.postMessage({type:\'cap:start\'},window.location.origin);'
                       . '};'
                       . '})();'
                       . '</script>';
                }
            } else {
                \$_capIdE    = e(\$_capId);
                \$_capIdJson = json_encode(\$_capId);
                if (\$_capNonce === null) {
                    echo '<input type="hidden" name="' . \$_capTokenField . '" id="' . \$_capIdE . '-token">'
                       . '<iframe src="' . \$_capFrameSrc . '" id="' . \$_capIdE . '"'
                       . ' style="width:0;height:0;border:0;overflow:hidden;"'
                       . ' title="Cap CAPTCHA" aria-hidden="true"></iframe>'
                       . '<script>'
                       . '(function(){'
                       . 'window.addEventListener(\'message\',function(e){'
                       . 'if(e.origin!==window.location.origin)return;'
                       . 'var _f=document.getElementById(' . \$_capIdJson . ');'
                       . 'if(!_f||e.source!==_f.contentWindow)return;'
                       . 'if(!e.data||e.data.type!==\'cap:token\')return;'
                       . 'document.getElementById(' . \$_capIdJson . '+\'-token\').value=e.data.token;'
                       . '});'
                       . 'window[\'capSolve_\'+' . \$_capIdJson . ']=function(){'
                       . 'document.getElementById(' . \$_capIdJson . ').contentWindow'
                       . '.postMessage({type:\'cap:start\'},window.location.origin);'
                       . '};'
                       . '})();'
                       . '</script>';
                } else {
                    \$_capNonceE = e(\$_capNonce);
                    echo '<input type="hidden" name="' . \$_capTokenField . '" id="' . \$_capIdE . '-token">'
                       . '<style nonce="' . \$_capNonceE . '">#' . \$_capIdE . '{width:0;height:0;border:0;overflow:hidden;}</style>'
                       . '<iframe src="' . \$_capFrameSrc . '" id="' . \$_capIdE . '"'
                       . ' title="Cap CAPTCHA" aria-hidden="true"></iframe>'
                       . '<script nonce="' . \$_capNonceE . '">'
                       . '(function(){'
                       . 'window.addEventListener(\'message\',function(e){'
                       . 'if(e.origin!==window.location.origin)return;'
                       . 'var _f=document.getElementById(' . \$_capIdJson . ');'
                       . 'if(!_f||e.source!==_f.contentWindow)return;'
                       . 'if(!e.data||e.data.type!==\'cap:token\')return;'
                       . 'document.getElementById(' . \$_capIdJson . '+\'-token\').value=e.data.token;'
                       . '});'
                       . 'window[\'capSolve_\'+' . \$_capIdJson . ']=function(){'
                       . 'document.getElementById(' . \$_capIdJson . ').contentWindow'
                       . '.postMessage({type:\'cap:start\'},window.location.origin);'
                       . '};'
                       . '})();'
                       . '</script>';
                }
            }
            ?>
            PHP;
        });

        Blade::directive('capStyles', function () {
            return "<?php echo '<link rel=\"stylesheet\" href=\"' . e(asset('vendor/cap/cap-widget.css')) . '\">'; ?>";
        });

        Blade::directive('capFloatingScript', function (string $expression) {
            if (empty(trim($expression))) {
                return "<?php echo '<script src=\"' . e(asset('vendor/cap/cap-floating.js')) . '\"></script>'; ?>";
            }
            return "<?php echo '<script nonce=\"' . e({$expression}) . '\" src=\"' . e(asset('vendor/cap/cap-floating.js')) . '\"></script>'; ?>";
        });

        Blade::directive('capConfig', function (string $expression) {
            if (empty(trim($expression))) {
                return "<?php echo '<script>'
                    . 'window.CAP_API_ENDPOINT=' . json_encode(config('cap.endpoint')) . ';'
                    . 'window.CAP_TOKEN_FIELD=' . json_encode(config('cap.token_field', 'cap-token')) . ';'
                    . '</script>'; ?>";
            }
            return "<?php echo '<script nonce=\"' . e({$expression}) . '\">'
                . 'window.CAP_API_ENDPOINT=' . json_encode(config('cap.endpoint')) . ';'
                . 'window.CAP_TOKEN_FIELD=' . json_encode(config('cap.token_field', 'cap-token')) . ';'
                . '</script>'; ?>";
        });
    }

    private function registerAlertsListener(): void
    {
        if (! config('cap.alerts.mail')) {
            return;
        }

        $this->app->make('events')->listen(
            \LaravelCap\Events\CapServerUnreachable::class,
            [\LaravelCap\Listeners\SendCapAlertMail::class, 'handleServerUnreachable'],
        );
        $this->app->make('events')->listen(
            \LaravelCap\Events\CapMisconfigured::class,
            [\LaravelCap\Listeners\SendCapAlertMail::class, 'handleMisconfigured'],
        );
    }

    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([\LaravelCap\Console\Commands\CapCheckCommand::class]);
        }
    }

    private function registerLivewireComponent(): void
    {
        if (! class_exists(\Livewire\Component::class)) {
            return;
        }

        $this->callAfterResolving('blade.compiler', function () {
            Blade::component(
                \LaravelCap\View\Components\CapLivewire::class,
                'cap::livewire'
            );
        });
    }
}
