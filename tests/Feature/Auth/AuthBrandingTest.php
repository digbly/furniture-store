<?php

namespace Tests\Feature\Auth;

use Digbly\Core\Facades\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Setting::set('sitename', 'Still & Grain');
        Setting::set('multiple_language', 'none');
        Setting::set('language', 'en');
    }

    public function test_guest_auth_screens_use_the_storefront_shell_without_digbly_branding(): void
    {
        foreach (['/login', '/register', '/forgot-password'] as $url) {
            $response = $this->get($url)->assertOk();

            $response->assertSee('Still &amp; Grain', false)
                ->assertSee('class="sticky top-0 z-40 bg-brand text-white"', false)
                ->assertSee('<footer class="bg-night', false)
                ->assertSee('id="auth-heading"', false)
                ->assertSee('Back to the store')
                ->assertDontSee('Powered by Digbly')
                ->assertDontSee('Digbly')
                ->assertDontSee('bg-indigo-600', false)
                ->assertDontSee('Toggle theme');
        }
    }

    public function test_login_form_keeps_auth_fields_and_surfaces_validation_errors(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('action="'.route('login.attempt').'"', false)
            ->assertSee('name="redirect"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('href="'.route('password.request').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('Remember me');

        $this->from('/login')
            ->post('/login', [
                'email' => 'nobody@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->get('/login')
            ->assertOk()
            ->assertSee('These credentials do not match our records.')
            ->assertSee('value="nobody@example.com"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="login-email-error"', false);
    }

    public function test_register_and_forgot_password_forms_keep_core_endpoints(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('action="'.route('register').'"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('href="'.route('login').'"', false);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('action="'.route('password.email').'"', false)
            ->assertSee('name="email"', false)
            ->assertSee('href="'.route('login').'"', false);

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'invalid'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="forgot-email-error"', false);
    }

    public function test_theme_palette_text_tokens_meet_wcag_aa_on_light_surfaces(): void
    {
        $css = file_get_contents(resource_path('css/frontend.css'));
        $this->assertIsString($css);

        $backgrounds = ['#ffffff', '#f4f2ef', '#f8f5f0'];

        foreach (['--color-slate-400', '--color-emerald-600', '--color-clay'] as $token) {
            $this->assertSame(1, preg_match('/'.preg_quote($token, '/').':\s*(#[0-9a-fA-F]{6})/', $css, $match), "Missing {$token}");

            foreach ($backgrounds as $background) {
                $ratio = $this->contrastRatio($match[1], $background);
                $this->assertGreaterThanOrEqual(4.5, $ratio, "{$token} {$match[1]} on {$background} is only {$ratio}:1");
            }
        }
    }

    protected function contrastRatio(string $foreground, string $background): float
    {
        $luminance = function (string $hex): float {
            $channels = array_map(
                fn (int $offset): float => hexdec(substr($hex, $offset, 2)) / 255,
                [1, 3, 5]
            );

            $linear = array_map(
                fn (float $value): float => $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4,
                $channels
            );

            return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
        };

        $lighter = max($luminance($foreground), $luminance($background));
        $darker = min($luminance($foreground), $luminance($background));

        return ($lighter + 0.05) / ($darker + 0.05);
    }
}
