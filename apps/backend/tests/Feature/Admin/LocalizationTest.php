<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\SetLocale;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\UiLabels;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_default_language_is_indonesian_without_browser_negotiation(): void
    {
        $this->assertSame('id', config('app.locale'));
        $this->assertSame('id', config('app.fallback_locale'));
        $this->withHeader('Accept-Language', 'en-US')->get('/login')
            ->assertOk()->assertSee('lang="id"', false)->assertSee('Masuk');
    }

    public function test_switching_languages_persists_across_requests(): void
    {
        $this->post('/locale', ['locale' => 'en'])->assertRedirect('/login')->assertSessionHas('locale', 'en');
        $this->get('/login')->assertSee('lang="en"', false)->assertSee('Sign in');
        $this->get('/forgot-password')->assertSee('Send reset link');
        $this->post('/locale', ['locale' => 'id'])->assertSessionHas('locale', 'id');
        $this->get('/login')->assertSee('lang="id"', false)->assertSee('Masuk');
    }

    public function test_invalid_locales_are_rejected_and_cannot_poison_session(): void
    {
        foreach (['fr', '../en', 'EN', '', ['en']] as $locale) {
            $this->withSession(['locale' => 'en'])->post('/locale', ['locale' => $locale])
                ->assertSessionHasErrors('locale')->assertSessionHas('locale', 'en');
        }
        $this->withSession(['locale' => 'untrusted'])->get('/login')->assertSee('lang="id"', false);
    }

    public function test_locale_switch_requires_csrf_and_does_not_accept_get(): void
    {
        $this->get('/locale')->assertMethodNotAllowed();
        $this->app['env'] = 'local';
        $this->post('/locale', ['locale' => 'en'])->assertStatus(419);
        $this->withSession(['_token' => 'test-csrf-token'])->post('/locale', [
            '_token' => 'test-csrf-token', 'locale' => 'en',
        ])->assertSessionHas('locale', 'en');
    }

    public function test_switch_redirects_only_to_a_previous_configured_internal_origin(): void
    {
        $origin = config('app.url');
        $this->withSession(['_previous' => ['url' => $origin.'/admin/users?status=active']])
            ->post('/locale', ['locale' => 'en'])->assertRedirect($origin.'/admin/users?status=active');
        foreach (['https://evil.example/path', '//evil.example', 'javascript:alert(1)',
            'http://evil.example@localhost/path', $origin.'.evil.example/path'] as $url) {
            $this->withSession(['_previous' => ['url' => $url]])
                ->post('/locale', ['locale' => 'id', 'redirect' => $url])->assertRedirect('/login');
        }
        $this->withHeader('Referer', 'https://evil.example')->withSession(['_previous' => []])
            ->post('/locale', ['locale' => 'en'])->assertRedirect('/login');
    }

    public function test_validation_errors_follow_the_selected_language(): void
    {
        $this->post('/login', [])->assertSessionHasErrors([
            'email' => __('validation.required', ['attribute' => __('validation.attributes.email')]),
        ]);
        $this->withSession(['locale' => 'en'])->post('/login', [])->assertSessionHasErrors([
            'email' => 'The email address field is required.',
        ]);
        $this->assertFalse(Validator::make(['roles' => []], ['roles' => ['array', 'min:1']])->passes());
    }

    public function test_locale_cannot_grant_administrative_access(): void
    {
        $this->withSession(['locale' => 'en'])->get('/dashboard')->assertRedirect('/login');
        $user = new User(['is_active' => false]);
        $this->assertFalse($user->hasPermission('users.update'));
    }

    public function test_catalog_keys_match_and_static_translation_references_exist_in_both_languages(): void
    {
        $files = glob(lang_path('en/*.php'));
        $this->assertCount(17, $files);
        foreach ($files as $file) {
            $other = lang_path('id/'.basename($file));
            $this->assertFileExists($other);
            $this->assertSame(array_keys(Arr::dot(require $file)), array_keys(Arr::dot(require $other)), basename($file));
        }
        $paths = [resource_path('views'), app_path('Http'), app_path('Services/Administration')];
        foreach ($paths as $path) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path));
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                preg_match_all('/__\(\s*[\'"]([a-z_]+\.[a-z_.]+)[\'"]/', file_get_contents($file->getPathname()), $matches);
                foreach ($matches[1] as $key) {
                    if (str_ends_with($key, '.') || str_ends_with($key, '_')) {
                        continue;
                    }
                    foreach (SetLocale::SUPPORTED as $locale) {
                        $this->assertTrue(Lang::has($key, $locale, false), $locale.': '.$key.' in '.$file->getPathname());
                    }
                }
            }
        }
    }

    public function test_system_display_labels_are_translated_without_changing_identifiers(): void
    {
        $role = new Role(['name' => 'mountain_admin', 'label' => 'Mountain Admin']);
        $permission = new Permission(['name' => 'users.view', 'description' => 'users view']);
        app()->setLocale('id');
        $this->assertSame('Administrator Gunung', UiLabels::role($role));
        $this->assertSame('Pengguna', UiLabels::module('users'));
        $this->assertStringContainsString('Pengguna', UiLabels::permissionDescription($permission));
        $this->assertSame('mountain_admin', $role->name);
        $this->assertSame('users.view', $permission->name);
        $role->name = 'custom_role';
        $role->label = 'Custom label';
        $this->assertSame('Custom label', UiLabels::role($role));
        $permission->description = 'Custom description';
        $this->assertSame('Custom description', UiLabels::permissionDescription($permission));
    }

    public function test_authentication_pages_render_in_both_languages(): void
    {
        foreach (SetLocale::SUPPORTED as $locale) {
            foreach (['/login', '/forgot-password', '/reset-password/example'] as $path) {
                $this->withSession(['locale' => $locale])->get($path)->assertOk()
                    ->assertSee('lang="'.$locale.'"', false)
                    ->assertSee('name="locale"', false)
                    ->assertDontSee('auth.login')->assertDontSee('common.language');
            }
        }
    }

    public function test_native_password_reset_notifications_use_the_active_language(): void
    {
        $user = new User(['name' => 'Fictional User', 'email' => 'fictional@example.test']);
        $notification = new ResetPassword('test-token');
        app()->setLocale('id');
        $mail = $notification->toMail($user);
        $this->assertSame('Atur ulang kata sandi', $mail->subject);
        $this->assertSame('Atur Ulang Kata Sandi', $mail->actionText);
        $this->assertStringContainsString('Anda menerima email ini', $mail->introLines[0]);
        app()->setLocale('en');
        $this->assertSame('Reset your password', $notification->toMail($user)->subject);
    }
}
