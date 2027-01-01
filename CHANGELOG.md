# Changelog

All notable changes to this project are documented in this file.

Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
Versioning: [Semantic Versioning](https://semver.org/spec/v2.0.0.html)

---
## [Unreleased]

## [1.24.1] — 2027-01-01

### Fixed
- An empty or malformed token is now refused without calling Cap, so it no longer dispatches `CapMisconfigured`.
- An action mismatch is logged as a warning instead of failing silently.
- `@cap` now validates actions with the format Cap keeps (`^[\w./-]{1,64}$`): dots are accepted, and actions over 64 characters, which Cap silently dropped, are rejected.

### Upgrade notes
- `@cap` now throws on an action longer than 64 characters: shorten it in the view and on the server.
- Tests that use placeholder tokens such as `'valid-token'` with `Http::fake()` must use a three-part token (`'site:id:secret'`).

## [1.24.0] — 2027-01-01

### Added
- Expected action check: `cap.verify:login`, `new CapRule(action: 'login')`, `validateCap(action: 'login')` and an `$action` argument on `verify()`, `verifyOrFail()` and `verifyDetailed()`. Requires capd@4.1.3+.
- `verifyDetailed()` accepts `account` and `remoteip` (account protection).

### Fixed
- A replayed or expired token no longer dispatches `CapMisconfigured` (nor sends an alert e-mail).

### Upgrade notes
- Nothing changes until you pass the new arguments. `data-cap-action` alone protects nothing: also require the action on the server.
- Check that your Cap server is capd@4.1.3 or later before relying on the action check: older servers silently ignore it.
- If you extend `Cap` or `VerifyCap`, or override `validateCap()`, update the method signatures.
- `verify()` now receives a second argument (`null` by default) from the middleware and the rule: adjust test mocks that match on the exact arguments.

## [1.23.2] — 2026-12-28

### Fixed
- **Widget updated to @cap.js/widget@0.1.71**: the "Cap" label no longer jumps from the left when the widget starts out hidden (modal, tab, collapsed section).

### Upgrade notes
- Re-publish the assets: `php artisan vendor:publish --tag=cap-assets --force`. This also overwrites a customised `public/vendor/cap/cap-widget.css`.

## [1.23.1] — 2026-12-28

### Changed
- **Widget updated to @cap.js/widget@0.1.70** (`cap-widget.js` and `cap-floating.js`):
  - Faster hashwx solving, which now starts before the click
  - Screen reader labels and status announcements
  - Floating mode: respects `prefers-reduced-motion` and keeps keyboard focus
  - The "Cap" attribution link is now enforced: the widget restores it when it is hidden or covered

### Upgrade notes
- Re-publish the assets: `php artisan vendor:publish --tag=cap-assets --force`. This also overwrites a customised `public/vendor/cap/cap-widget.css`.
- The commented `cap-widget::part(attribution)` rule shipped in `cap-widget.css` never matched anything and has been removed.

## [1.23.0] — 2026-12-27

### Added
- **New config key `cap.isolate`** (env `CAP_ISOLATE`, default `true`): makes the instrumentation isolation of `@capFrame` configurable. Set it to `false` to use Cap's blocking checks, which otherwise fail with `instr_isolated`; the Cap server script then gets access to your application's origin.

### Upgrade notes
- No action required: the default keeps the previous behaviour.
- If you already published `config/cap.php`, `CAP_ISOLATE` still works, since the package config is merged with yours. To have the key listed in your file, add:
  ```php
  'isolate' => (bool) env('CAP_ISOLATE', true),
  ```
- If you published the views (`cap-views`), update `resources/views/vendor/cap/frame.blade.php`: it still hardcodes `window.CAP_ISOLATE = true` and ignores the new key.

## [1.22.0] — 2026-12-18

### Added
- **`@cap` directive**: optional second parameter `$action` — `@cap(null, 'login')` renders `data-cap-action="login"` on the widget. Invalid action values (must match `^[A-Za-z0-9][A-Za-z0-9_/-]{0,99}$`) throw an `InvalidArgumentException` at render time.
- **`<x-cap::livewire>`**: new `action` prop — `:action="'login'"` forwards `data-cap-action` to the underlying `<cap-widget>`.

## [1.21.2] — 2026-12-18

### Changed
- **Widget updated to @cap.js/widget@0.1.69** — bundles capjs-core@0.1.26:
  - Blocks nodriver, zendriver and undetected-chromedriver element clicks
  - Adds optional `data-cap-action` attribute (token bound to a named action, checked server-side by capd@4.1.3+)

## [1.21.1] — 2026-12-17

### Fixed
- **Widget mis à jour vers @cap.js/widget@0.1.68** : corrige un texte invisible
  sur Linux quand la police "System" de Wine est installée (`font-family: system`
  → `system-ui`).

## [1.21.0] — 2026-12-17

### Changed
- **Widget mis à jour vers @cap.js/widget@0.1.67** :
  - Animations et états d'erreur redessinés pour plus de clarté
  - Le widget JS passe de ~58 Ko à ~76 Ko (nouvelles animations embarquées)

### Added
- **`cap-floating.js`** — nouveau fichier publié dans `public/vendor/cap/cap-floating.js`.
  Permet d'attacher le widget Cap à un bouton via `data-cap-floating="#mon-cap-widget"` :
  le widget s'affiche en flottant au-dessus du bouton, résout le CAPTCHA silencieusement
  puis re-soumet le clic. Inclure avec la nouvelle directive **`@capFloatingScript`**.

## [1.20.0] — 2026-12-11

### Added
- **`Cap::verifyDetailed(string $token): array`** — retourne la réponse complète
  de `/siteverify` au lieu d'un simple booléen. Donne accès aux champs optionnels
  renvoyés par capd : `riskFlags`, `behavior`, `agent`, `account` (account
  protection bêta), `device.pawprint`, `rules`, etc.
  Respecte `fail_open` de la même façon que `verify()`.
  Disponible sur la façade : `Cap::verifyDetailed($token)`.

## [1.19.0] — 2026-12-11

### Changed
- **Widget mis à jour vers @cap.js/widget@0.1.66** :
  - Le widget tourne maintenant sous une CSP stricte sans `eval` ni `new Function`
  - `solve()` retourne le token courant uniquement s'il lui reste plus de 5 secondes
    de validité ; il re-résout silencieusement sinon
  - Correction : supprimer le widget pendant un solve ne bloque plus les appels
    `solve()` suivants
  - Nouvelles variables CSS : `--cap-font-size` (défaut `15px`) et
    `--cap-font-weight` (défaut `500`)
- **CSP de l'iframe allégée** : `unsafe-eval` retiré de `script-src` dans
  `CapFrameController` — le widget n'en a plus besoin ; `wasm-unsafe-eval` est
  conservé pour le WASM
- **CSS** : `--cap-font-size` et `--cap-font-weight` ajoutés à `cap-widget.css`
  avec leurs valeurs par défaut

### Notes de compatibilité
- **capd@4.1.0 / capjs-core@0.1.24** : Le serveur Cap vérifie désormais la
  présence de signaux navigateur dans le token (collectés automatiquement par le
  widget). Les tokens générés sans le widget (Postman, scripts) échoueront sur
  capd@4.1.0+. Mettre à jour le widget en même temps que le serveur.

> **Après `composer update`**, re-publier les assets :
> ```bash
> php artisan vendor:publish --tag=cap-assets --force
> ```

## [1.18.0] — 2026-11-27

### Changed
- **Widget updated to @cap.js/widget@0.1.65**:
  - 0.1.65: stops fetching speculative challenges after resolution — a resolution
    now counts as a single challenge (no extra background fetch)

> **After `composer update`**, re-publish assets:
> ```bash
> php artisan vendor:publish --tag=cap-assets --force
> ```

## [1.17.0] — 2026-11-24

### Changed
- **Widget updated to @cap.js/widget@0.1.64**:
  - 0.1.64: compatibility with Chromium 80–102 — the widget now uses the native
    `deflate` format with a zlib header instead of downloading pako from jsDelivr,
    preventing timeouts on older Chromium-based browsers

> **After `composer update`**, re-publish assets:
> ```bash
> php artisan vendor:publish --tag=cap-assets --force
> ```

## [1.16.0] — 2026-11-13

### Changed
- **Widget updated to @cap.js/widget@0.1.63**:
  - 0.1.62: restores the Cap label position in the attribution link (cosmetic)
  - 0.1.63: SHA-256 fallback when WebAssembly cannot compile (Safari Lockdown Mode,
    CSP missing `wasm-unsafe-eval`) — requires capd ≥ 4.0.12 to take effect;
    no impact on existing setups running an older server

> **After `composer update`**, re-publish assets:
> ```bash
> php artisan vendor:publish --tag=cap-assets --force
> ```

## [1.15.0] — 2026-11-13

### Changed
- **Widget updated to @cap.js/widget@0.1.61** (from 0.1.56):
  - 0.1.59: `CAP_ISOLATE` support, behavior scoring for capd v4, instrumentation
    delivered as a base64 blob (no `instrumentation.html` file required)
  - 0.1.60: troubleshooting links added to the widget
  - 0.1.61: tap area fix
- **`@capFrame` / `{{ cap:frame }}`** now automatically sets `window.CAP_ISOLATE = true`:
  the instrumentation sub-iframe runs in an opaque origin (second isolation layer),
  with no change required on the integrator side.

### Added
- Tests: `fail_open` with unreachable server, middleware alias through the HTTP kernel,
  `@capConfig` reads config at render time.

### Migration notes (capd v4)
- Widget 0.1.61 sends behavior scoring data introduced in capd v4. Using it against a
  Cap v3 server with instrumentation enabled may cause `[instr_timeout]` errors.
  The PHP layer (`Cap::verify`) remains compatible with all server versions.
- Cap v3 secrets continue to work in capd v4 for `/siteverify`. A secret reset is
  only required to display the site-key in the capd v4 dashboard.

> **After `composer update`**, re-publish assets:
> ```bash
> php artisan vendor:publish --tag=cap-assets --force
> ```

## [1.13.1] — 2026-11-05

### Fixed
- **`fail_open` no longer passes 4xx errors through** (closes #2). A 4xx response
  from the Cap server (e.g. replayed token, invalid secret) is an application-level
  response, not an infrastructure failure: `fail_open` is not meant to cover this
  case. The `CapMisconfigured` event is still dispatched, but `verify()` now
  unconditionally returns `false` for any client error, regardless of `fail_open`.

## [1.13.0] — 2026-10-30

### Added
- **Livewire 4 integration** (optional — `livewire/livewire ^4.0` is a suggested
  dependency, not required; no code is loaded when Livewire is absent).
- **`<x-cap::livewire wire:model="capToken" />`** Blade component: renders a
  `<cap-widget>` inside a `wire:ignore` container (survives DOM morphing), syncs
  the resolved token to the bound Livewire property via Alpine + `$wire.set()`
  without triggering an intermediate network request. CSP nonce supported via
  `:nonce` prop.
- **`WithCap` trait** (`LaravelCap\Livewire\WithCap`): provides `validateCap()` to
  verify the Cap token server-side in the submit action using the existing `CapRule`.
  The token is cleared after every call (single-use guarantee). The `exception()`
  Livewire lifecycle hook automatically clears the token and dispatches the `cap-reset`
  browser event on any `ValidationException` — including exceptions from other fields —
  causing the widget to reset.
- **Inertia documentation**: Vue 3 and React 19 examples using `useForm` (Inertia.js
  v2). Includes the `isCustomElement` Vite config, `addEventListener` pattern for React,
  and a callout on the single-use token + `onError` reset requirement.

## [1.12.0] — 2026-10-30

### Added
- **`CapServerUnreachable` event** dispatched when the Cap server is unreachable
  (connection error, timeout, DNS failure, or HTTP 5xx). Final class with readonly
  properties: `endpoint`, `failOpen`, `exceptionMessage`, `occurredAt`.
- **`CapMisconfigured` event** dispatched on HTTP 4xx responses from `/siteverify`
  (invalid secret, wrong site key, bad endpoint). Final class with readonly properties:
  `endpoint`, `statusCode`. A token explicitly rejected (`success: false`) never
  triggers an event.
- **`SendCapAlertMail` listener** (optional, queued): sends an e-mail alert via
  `Notification::route(\'mail\', …)` when `cap.alerts.mail` is set. Throttled per event
  type via `Cache::add()` (configurable via `cap.alerts.throttle_minutes`, default 15 min).
  Registered automatically only when an alert address is configured. Mail in EN and FR,
  mentions whether fail-open is active.
- **`cap:check` artisan command**: probes `GET /health` on the Cap server (derived from
  `cap.endpoint`). Exit codes: `0` = healthy, `1` = unreachable, `2` = server up but
  Redis unavailable (`status: unavailable`). `--notify` dispatches the same events as a
  live request failure, enabling scheduler-based proactive alerting.
- `cap.alerts.mail` config key (`CAP_ALERT_MAIL`, default `null`).
- `cap.alerts.throttle_minutes` config key (`CAP_ALERT_THROTTLE_MINUTES`, default `15`).
- Translation keys for alert mail subjects and bodies (`alert_unreachable_*`,
  `alert_misconfigured_*`) in EN and FR.

### Changed
- `Cap::verify()` now distinguishes between server errors (5xx / exception →
  `CapServerUnreachable`) and client errors (4xx → `CapMisconfigured`) before
  falling back to `failOpen()`. Behavior is unchanged: fail-open/closed logic
  applies in both cases as before.
## [1.11.0] — 2026-09-24

### Added
- **`hashwx` protocol support** (Cap standalone ≥ 3.1.12). New keys created on a
  3.1.12+ instance default to `hashwx` (GPU-resistant PoW, 4 sub-challenges).
  Existing `rsw` keys continue to work unchanged.
- **`hashwx.wasm`** added to the publishable asset group
  (`php artisan vendor:publish --tag=cap-assets`). Published to
  `public/vendor/cap/hashwx.wasm`.
- **`window.CAP_CUSTOM_HASHWX_URL`** injected by `@capScripts` (with and without
  nonce), pointing to `public/vendor/cap/hashwx.wasm`. Eliminates the jsDelivr
  dependency for hashwx keys under strict CSP policies.
- **`resources/views/frame.blade.php`**: `window.CAP_CUSTOM_HASHWX_URL` added to
  the pre-module globals block, consistent with the existing `CAP_CUSTOM_WASM_URL`
  handling in iframe mode.

### Changed
- JS/WASM assets updated to `@cap.js/widget@0.1.58` and `@cap.js/wasm@0.0.8`
  (required for hashwx keys).

### Fixed
- Removed a stray empty `config.policy` block left in `composer.json` after
  local testing of the 1.10.0 advisories workaround removal. No functional
  effect (an empty object doesn't change Composer's behavior), pure cleanup.
- **README — `@capFrame` rendered HTML example corrected.** The "This renders:"
  block in the "Iframe mode" section still reflected the pre-v1.8.4 state
  (visible iframe with `width:300px;height:58px;`, no `aria-hidden`, spurious
  `loading="lazy"`) and the pre-v1.8.7 state (no `e.source` check against the
  iframe's `contentWindow` in the parent-side `message` listener). The block
  now matches the output of `@capFrame` without arguments as generated by
  `CapServiceProvider` today. The companion Blade example and the nonce/no-nonce
  note were adjusted accordingly.

---
## [1.10.0] — 2026-08-09

### Removed
- **Laravel 11 support dropped.** Laravel 11 reached end of security support on
  12 March 2026. The minimum supported version is now Laravel 12.
  - `illuminate/support` and `illuminate/http` constraints narrowed from
    `^11.0|^12.0|^13.0` to `^12.0|^13.0`
  - `orchestra/testbench` (require-dev) narrowed from `^9.0|^10.0|^11.0` to
    `^10.0|^11.0`
  - CI matrix: `laravel: 11` column and its `testbench: "^9.0"` include entry
    removed; matrix now covers Laravel 12 and 13 only
  - The PHP 8.2 + Laravel 13 exclusion is unchanged (Laravel 13 still requires
    PHP ^8.3)
- **`policy.advisories.block false` workaround removed from CI.** After dropping
  Laravel 11, both remaining target versions (Laravel 12 / framework v12.65.0 and
  Laravel 13 / framework v13.24.0) were tested locally with `policy.advisories.block`
  set to `true` — `composer update` completed successfully with no security advisory
  blocking for either. The workaround has been removed; this was observed directly
  and not merely inferred from the Laravel 11 removal.

### No functional change
No file under `src/`, `config/`, `resources/`, or `tests/` was modified.
Existing installations on Laravel 11 are unaffected: Composer will continue to
resolve `oliweb/laravel-cap` to `1.9.1` (the last version compatible with
Laravel 11) without any error or action required on their part. Future releases
of this package will no longer be offered to Laravel 11 installations.

---
## [1.9.1] — 2026-08-09

### Fixed
- **`CapFrameController`** — `connectSrc()` now restricts the extracted scheme to
  `http` or `https` only. Any other scheme (`ftp:`, `javascript:`, `data:`, empty
  string, etc.) falls back to `connect-src 'self'` alone, consistent with the
  existing fallback for a missing or malformed host. `http` remains accepted
  (legitimate local-development endpoints).
- **`@capFrame` directive** — The custom `$id` argument (second parameter) is now
  validated at template render time against the pattern `^[A-Za-z][A-Za-z0-9_-]*$`
  with a maximum length of 64 characters. An invalid value throws an
  `\InvalidArgumentException` immediately with a message that includes the received
  value and the expected constraint. No silent normalisation is performed. The
  default id `'cap-frame'` satisfies the constraint and is unaffected.

### Tests
- `tests/Unit/CapFrameControllerTest.php`: +3 tests for the scheme restriction
  (`ftp:` fallback, `javascript:` fallback, `http:` accepted normally)
- `tests/Unit/CapFrameDirectiveTest.php`: +7 tests for the id validation (valid ids
  with underscore/digit, `'foo bar'` / `'../../etc'` / `'1login'` throw exception,
  64-character id passes, 65-character id throws); 2 existing XSS-escaping tests
  adapted — payloads that formerly reached the HTML/JS escaping layer now fail
  validation first (stronger guarantee)

---
## [1.9.0] — 2026-08-09

### Added
- `@capFrame` now accepts an optional second argument `$id` (default `'cap-frame'`),
  enabling multiple independent Cap widgets on the same page:
  - `@capFrame` / `@capFrame($nonce)` — unchanged behavior (backward-compatible)
  - `@capFrame(null, 'login-cap')` / `@capFrame($nonce, 'login-cap')` — renders an
    iframe with `id="login-cap"`, a hidden input with `id="login-cap-token"`, and
    registers `window['capSolve_login-cap']()` instead of `window.capSolve()`
- The `$id` value is escaped via `e()` in HTML attributes and `json_encode()` in
  JavaScript contexts, consistent with the existing security hardening in 1.8.7

### Tests
- `tests/Unit/CapFrameDirectiveTest.php`: +12 tests covering the new `$id` argument
  (non-regression snapshots, custom id without/with nonce, prefixed `capSolve` function,
  listener targeting, XSS escaping of `$id` in HTML and JS, two-instance scenario)

### Documentation
- `README.md`: added "Multiple `@capFrame` instances" section with usage table and JS
  examples

---
## [1.8.7] — 2026-08-09

### Security

- **M1** — `resources/views/frame.blade.php`: replaced naïve Blade interpolation
  (`{{ }}`) with `json_encode()` for `CAP_CUSTOM_WASM_URL` and `cap.endpoint`,
  consistent with the existing `@capScripts` directive. An endpoint or WASM URL
  containing `'`, `"`, or `</script>` could break the JavaScript string context
  or prematurely close the `<script>` block.
- **M2** — `resources/views/frame.blade.php`: replaced the wildcard `'*'`
  `targetOrigin` in both `postMessage` calls (`cap:token`, `cap:error`) with
  `window.location.origin`, preventing the Cap proof-of-work token from leaking
  to any cross-origin parent that might embed the iframe.
- **L1** — `@capFrame` directive (both nonce and no-nonce branches): the parent-
  side `message` listener now verifies `e.source === document.getElementById('cap-frame').contentWindow`
  before accepting a message, preventing a rogue same-origin frame from spoofing
  a `cap:token` event.
- **M4** — `CapFrameController`: `connect-src` in the iframe's
  `Content-Security-Policy` is now built dynamically from the scheme, host, and
  optional port of `config('cap.endpoint')` via `parse_url()`, combined with
  `'self'`. Falls back to `'self'` alone if the endpoint is absent or malformed.
  Replaces the previous `connect-src *`.

### Tests

- `tests/Unit/CapFrameViewTest.php` (new): 7 tests covering M1 JSON encoding
  (apostrophe, double-quote, `</script>` in endpoint) and M2 postMessage origin
- `tests/Unit/CapFrameDirectiveTest.php`: +2 tests for L1 `e.source` check
  (with and without nonce)
- `tests/Unit/CapFrameControllerTest.php`: +5 tests for M4 connect-src
  (includes `'self'`, includes endpoint origin, port handling, invalid endpoint
  fallback, no wildcard); updated 2 existing body-content assertions to
  `json_encode()` to match the M1 output format

---

## [1.8.6] — 2026-08-09

### Fixed
- Corrected `CHANGELOG.md`: v1.7.2 and v1.8.1–v1.8.4 had been collapsed into
  a single, mislabeled entry, and several tags were incorrectly marked as
  "no code change". Each tag's actual content is now documented separately
  (see note below)
- Bumped `actions/checkout` (v4 → v5) and `actions/cache` (v4 → v5) in CI to
  meet GitHub Actions' Node.js 24 runtime requirement

### Note
v1.8.5 was tagged one commit too early: the CHANGELOG correction above and
the CI action version bumps were merged into `main` immediately after the
tag was cut, and were therefore left out of the v1.8.5 release. Per this
project's policy of never amending a published tag, v1.8.6 exists
specifically to ship that missed content. No file under `src/`, `config/`,
or `resources/` was modified in this release either.

## [1.8.5] — 2026-08-09

### Added
- Unit tests for `CapFrameController`: `cap.frame` route, CSP headers,
  `X-Frame-Options`, `Cache-Control`, custom route via `cap.frame_route`
- Unit tests for the `@capFrame` directive: rendering without nonce,
  rendering with nonce, nonce XSS escaping, verification that the generated
  script checks `e.origin` and exposes `window.capSolve`
- Unit tests for the `@capConfig` directive: rendering without nonce,
  rendering with nonce, nonce XSS escaping (added to `CapBladeDirectivesTest`)
- Edge case tests for `Cap::verify()`: endpoint without trailing slash,
  200 response missing the `success` key, 200 response with
  `"success": null`, 200 response with a non-JSON body
- GitHub Actions CI: PHP 8.2/8.3/8.4 × Laravel 11/12/13 matrix (PHP 8.2 +
  Laravel 13 excluded, since Laravel 13 requires PHP 8.3+), triggered on
  every push and pull request

### No functional change
No file under `src/`, `config/` or `resources/` was modified in this
release. Note: as shipped, this tag's own `CHANGELOG.md` still contains the
pre-correction history described above; see v1.8.6.

---

## [1.8.4] — 2026-06-16

### Added
- Headless programmatic mode inside the iframe: the Cap widget now runs
  invisibly and resolves via `postMessage` from the parent page
  (`window.capSolve()`), with no visible UI inside the iframe

## [1.8.3] — 2026-06-16

### Fixed
- Replaced the iframe's inline style with `<style nonce>` for compatibility
  with strict `style-src` policies

### Documentation
- Documented `@capFrame`, iframe mode, bidirectional postMessage, and
  `CAP_FRAME_ROUTE`

## [1.8.2] — 2026-06-16

### Fixed
- Added `img-src data:` to the frame's CSP (the widget's inline SVG was
  being blocked)
- Bidirectional `postMessage`: the frame now listens for `cap:start` from
  the parent before calling `widget.solve()`

## [1.8.1] — 2026-06-16

### Fixed
- Added `'unsafe-inline'` to the frame's `script-src`, required for the
  widget's inline scripts

## [1.8.0] — 2026-06-16

### Added
- `@capFrame` directive: iframe mode for strict CSP policies that forbid
  `unsafe-eval` on the parent page; the iframe ships its own permissive CSP
- Bidirectional `postMessage` communication between the parent page and the
  iframe (`cap:start` → `cap:token`)
- `cap.frame_route` config option (env `CAP_FRAME_ROUTE`) to customize the
  iframe route path
- `CapFrameController` with `Content-Security-Policy`, `X-Frame-Options`
  and `Cache-Control` headers

## [1.7.2] — 2026-06-16

### Documentation
- Documented the strict CSP restriction and Cap v3.x instrumentation's
  incompatibility with `unsafe-eval` (`eval()` and `new Function()` blocked),
  with a documented workaround and a reference to tiagozip/cap#268
- Corrected the published assets table (added `cap_wasm.js`)
- Corrected the CSP headers section in the README (removed the unnecessary
  `worker-src blob:`, repositioned `'wasm-unsafe-eval'`, fixed `connect-src`)

## [1.7.1] — 2026-06-16

### Changed
- Updated JS/WASM assets for Cap v3.x compatibility (`@cap.js/widget`
  0.1.56, `@cap.js/wasm` 0.0.7)
- Adapted the service provider to Cap v3.x API changes (`->asJson()` for
  `/siteverify`)
- Injected `window.CAP_SCRIPT_NONCE` in `@capScripts` for widget 0.1.56's
  native nonce support

## [1.6.1] — 2026-05-14

### Documentation
- Complete README rewrite: programmatic mode, local WASM, Laravel 13,
  `@capConfig`

## [1.6.0] — 2026-05-14

### Added
- `@capConfig` directive: injects `window.CAP_API_ENDPOINT` and
  `window.CAP_TOKEN_FIELD` as JSON in a `<script>` tag (supports CSP nonce)
- Injection of `window.CAP_CUSTOM_WASM_URL` pointing to the local WASM asset
  (`vendor/cap/cap_wasm_bg.wasm`) before the widget module loads
- Local WASM support in `@capScripts` for programmatic mode

## [1.5.6] — 2026-05-13

### Fixed
- Fixed widget display width for French-language rendering

## [1.5.5] — 2026-05-07

### Fixed
- Removed `!important` from `.credits` `display` to allow customization via
  `::part(attribution)`

## [1.5.4] — 2026-05-07

### Documentation
- Added a commented-out option to hide the Cap attribution link in the
  custom stylesheet

## [1.5.3] — 2026-05-07

### Added
- URG color scheme in the custom CSS (red `#ed1a23` + gray)

## [1.5.2] — 2026-05-07

### Fixed
- Fixed widget CSS variable names

## [1.5.1] — 2026-05-07

### Changed
- Removed the static `version` field from `composer.json` (Packagist relies
  on Git tags)

## [1.5.0] — 2026-05-07

> This tag was deleted from Packagist and GitHub after being found corrupted.
> Its content is documented here for historical accuracy; no comparison link
> is available.

### Added
- English and French i18n translations (`cap::messages`) for middleware and
  validation rule error messages
- Customizable CSS stylesheet (`vendor/cap/cap-widget.css`)
- Translation publishing via `php artisan vendor:publish --tag=cap-lang`
- View publishing via `php artisan vendor:publish --tag=cap-views`

## [1.4.0] — 2026-05-07

### Added
- Bundled a patched Cap widget locally (`vendor/cap/cap-widget.js`), patched
  from the npm widget (CSP nonce on srcdoc, `white-space: normal`,
  `min-height: auto`)
- `@capScripts` now serves the local widget
  (`public/vendor/cap/cap-widget.js`) instead of jsDelivr, no external CDN
  dependency
- Asset publishing via `vendor:publish --tag=cap-assets`

## [1.3.0] — 2026-05-07

### Added
- CSP nonce support on the `@cap` directive: `data-cap-csp-nonce` attribute
  added to `<cap-widget>` when a nonce is provided

## [1.2.0] — 2026-05-07

### Added
- Laravel 13 support

## [1.1.0] — 2026-05-07

### Added
- CSP nonce support in the `@capScripts` directive: `nonce` attribute on the
  generated `<script>` tags; injection of `window.CAP_SCRIPT_NONCE`

## [1.0.0] — 2026-05-07

### Added
- `Cap`: token verification service via `POST /siteverify`, with
  `verify(string $token): bool` and `verifyOrFail(string $token): void`
- `CapServiceProvider`: registers the singleton, Blade directives, and
  middleware
- Blade directives: `@cap`, `@capScripts`, `@capStyles`
- `cap.verify` middleware (`VerifyCap`): rejects requests with an invalid
  token (HTTP 422)
- `CapRule` validation rule
- `Cap` facade
- `CapVerificationException`
- `cap.php` configuration: `endpoint`, `secret`, `token_field`, `timeout`,
  `fail_open`
- `fail_open` mode: lets requests through on network or 5xx errors, while
  still rejecting explicitly invalid tokens
- Test suite: `CapServiceTest`, `CapRuleTest`, `VerifyCapTest`
- Laravel 11 and 12 support, PHP 8.2+

---

[Unreleased]: https://github.com/oliweb-ch/laravel-cap/compare/v1.24.1...HEAD
[1.24.1]: https://github.com/oliweb-ch/laravel-cap/compare/v1.24.0...v1.24.1
[1.24.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.23.2...v1.24.0
[1.23.2]: https://github.com/oliweb-ch/laravel-cap/compare/v1.23.1...v1.23.2
[1.23.1]: https://github.com/oliweb-ch/laravel-cap/compare/v1.23.0...v1.23.1
[1.23.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.22.0...v1.23.0
[1.22.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.21.0...v1.22.0
[1.21.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.20.0...v1.21.0
[1.20.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.18.0...v1.20.0
[1.18.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.17.0...v1.18.0
[1.17.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.16.0...v1.17.0
[1.16.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.15.0...v1.16.0
[1.15.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.14.0...v1.15.0
[1.14.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.13.1...v1.14.0
[1.13.1]: https://github.com/oliweb-ch/laravel-cap/compare/v1.13.0...v1.13.1
[1.5.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.4.0...v1.5.0
[.21.2]: https://github.com/oliweb-ch/laravel-cap/compare/1.21.1...1.21.2
[1.13.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.12.0...v1.13.0
[1.12.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.11.0...v1.12.0
[1.11.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.10.0...v1.11.0
[1.10.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.9.1...v1.10.0
[1.9.1]: https://github.com/oliweb-ch/laravel-cap/compare/v1.9.0...v1.9.1
[1.9.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.8.7...v1.9.0
[1.8.7]: https://github.com/oliweb-ch/laravel-cap/compare/v1.8.6...v1.8.7
[1.8.6]: https://github.com/oliweb-ch/laravel-cap/compare/v1.8.5...v1.8.6
[1.8.5]: https://github.com/oliweb-ch/laravel-cap/compare/v1.8.4...v1.8.5
[1.8.4]: https://github.com/oliweb-ch/laravel-cap/compare/v1.8.3...v1.8.4
[1.8.3]: https://github.com/oliweb-ch/laravel-cap/compare/v1.8.2...v1.8.3
[1.8.2]: https://github.com/oliweb-ch/laravel-cap/compare/v1.8.1...v1.8.2
[1.8.1]: https://github.com/oliweb-ch/laravel-cap/compare/v1.8.0...v1.8.1
[1.8.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.7.2...v1.8.0
[1.7.2]: https://github.com/oliweb-ch/laravel-cap/compare/v1.7.1...v1.7.2
[1.7.1]: https://github.com/oliweb-ch/laravel-cap/compare/v1.6.1...v1.7.1
[1.6.1]: https://github.com/oliweb-ch/laravel-cap/compare/v1.6.0...v1.6.1
[1.6.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.5.6...v1.6.0
[1.5.6]: https://github.com/oliweb-ch/laravel-cap/compare/v1.5.5...v1.5.6
[1.5.5]: https://github.com/oliweb-ch/laravel-cap/compare/v1.5.4...v1.5.5
[1.5.4]: https://github.com/oliweb-ch/laravel-cap/compare/v1.5.3...v1.5.4
[1.5.3]: https://github.com/oliweb-ch/laravel-cap/compare/v1.5.2...v1.5.3
[1.5.2]: https://github.com/oliweb-ch/laravel-cap/compare/v1.5.1...v1.5.2
[1.5.1]: https://github.com/oliweb-ch/laravel-cap/compare/v1.5.0...v1.5.1
[1.4.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/oliweb-ch/laravel-cap/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/oliweb-ch/laravel-cap/releases/tag/v1.0.0
