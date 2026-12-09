<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_split_layout(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('sc-auth-split', false);
        $response->assertSee('sc-auth-brand-panel', false);
        $response->assertSee('sc-auth-form-panel', false);
        $response->assertSee('Sign in to your station');
    }

    public function test_guests_are_redirected_from_design_preview(): void
    {
        $response = $this->get(route('design-preview'));

        $response->assertRedirect(route('login'));
    }

    public function test_non_admin_users_receive_custom_403_page_on_design_preview(): void
    {
        foreach ([UserRole::Registration, UserRole::Philhealth, UserRole::Nurse, UserRole::Doctor, UserRole::Laboratory, UserRole::Pharmacy] as $role) {
            $user = User::factory()->withRole($role)->create();

            $response = $this->actingAs($user)->get(route('design-preview'));

            $response->assertForbidden();
            $response->assertSee('Access Denied');
            $response->assertSee('Permission Required');
        }
    }

    public function test_admin_can_view_design_preview_with_all_components_and_role_dashboards(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('design-preview'));

        $response->assertOk();
        $response->assertSee('SuperConnect Design System Preview');
        $response->assertSee('Waiting');
        $response->assertSee('In Progress');
        $response->assertSee('Completed');
        $response->assertSee('Low Stock');
        $response->assertSee('Out of Stock');
        $response->assertSee('Near Expiry');
        $response->assertSee('is-invalid', false);
        $response->assertSee('sc-slip', false);

        foreach (UserRole::cases() as $role) {
            $response->assertSee($role->label());
        }
    }

    public function test_custom_404_page_matches_theme(): void
    {
        $response = $this->get('/this-route-does-not-exist-at-all');

        $response->assertNotFound();
        $response->assertSee('Page Not Found');
        $response->assertSee('sc-error-card', false);
    }

    public function test_authenticated_user_can_toggle_duty_status(): void
    {
        $user = User::factory()->withRole(UserRole::Doctor)->create([
            'duty_status' => 'on_duty',
        ]);

        $response = $this->actingAs($user)
            ->from(route('doctor.dashboard'))
            ->patch(route('duty-status.toggle'));

        $response->assertRedirect(route('doctor.dashboard'));
        $this->assertSame('off_duty', $user->fresh()->duty_status);

        $this->actingAs($user)
            ->from(route('doctor.dashboard'))
            ->patch(route('duty-status.toggle'));

        $this->assertSame('on_duty', $user->fresh()->duty_status);
    }

    public function test_dashboard_displays_role_specific_menu_and_station_badge(): void
    {
        $pharmacist = User::factory()->withRole(UserRole::Pharmacy, 'Pharmacy Counter 2')->create();

        $response = $this->actingAs($pharmacist)->get(route('pharmacy.dashboard'));

        $response->assertOk();
        $response->assertSee('Pharmacy Counter 2');
        $response->assertSee('My Queue');
        $response->assertSee('Inventory &amp; Expiry', false);
        $response->assertDontSee('Design Preview');
    }

    public function test_design_system_blade_files_contain_no_inline_styles(): void
    {
        $files = array_merge(
            glob(resource_path('views/components/*.blade.php')) ?: [],
            glob(resource_path('views/errors/*.blade.php')) ?: [],
            glob(resource_path('views/admin/*.blade.php')) ?: [],
            glob(resource_path('views/admin/*/*.blade.php')) ?: [],
            glob(resource_path('views/patients/*.blade.php')) ?: [],
            glob(resource_path('views/philhealth/*.blade.php')) ?: [],
            glob(resource_path('views/registration/*.blade.php')) ?: [],
            glob(resource_path('views/stations/*.blade.php')) ?: [],
            glob(resource_path('views/visits/*.blade.php')) ?: [],
            glob(resource_path('views/medications/*.blade.php')) ?: [],
            [
                resource_path('views/auth/login.blade.php'),
                resource_path('views/dashboard.blade.php'),
                resource_path('views/design-preview.blade.php'),
                resource_path('views/welcome.blade.php'),
            ],
        );

        foreach ($files as $file) {
            $contents = file_get_contents($file);
            $this->assertNotFalse($contents);
            $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $contents, "Inline style found in {$file}");
        }
    }
}
