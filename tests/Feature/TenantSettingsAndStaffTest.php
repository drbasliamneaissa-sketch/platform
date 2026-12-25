<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use App\Services\DoctorStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantSettingsAndStaffTest extends TestCase
{
    use RefreshDatabase;

    private function createTenantWithAdmin(string $slug, array $doctorOverrides = []): array
    {
        $doctor = Doctor::factory()->create(array_merge([
            'slug' => $slug,
            'full_name' => 'Dr. '.ucfirst($slug),
            'clinic_name' => 'Clinic '.ucfirst($slug),
            'clinic_city' => 'Algiers',
            'clinic_country' => 'DZ',
            'locales_allowed' => ['fr', 'en', 'ar'],
            'purge_days' => 7,
            'default_sla_hours' => 72,
            'brand_color' => '#003366',
            'is_active' => true,
            'subscription_status' => Doctor::SUB_ACTIVE,
        ], $doctorOverrides));

        $admin = User::factory()->admin()->create([
            'doctor_id' => $doctor->id,
            'email' => "admin@{$slug}.test",
        ]);
        $admin->is_platform_admin = false;
        $admin->save();

        return [$doctor, $admin];
    }

    public function test_tenant_admin_can_update_settings_and_upload_portrait_and_private_signature(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        [$tenantA, $adminA] = $this->createTenantWithAdmin('alpha', [
            'chargily_secret_key' => 'ch_secret_existing_alpha',
            'stripe_secret' => 'sk_live_existing_alpha',
            'paypal_secret' => 'pp_secret_existing_alpha',
        ]);
        [$tenantB] = $this->createTenantWithAdmin('beta');

        // GET /admin/settings never exposes secret values in HTML
        $this->actingAs($adminA)
            ->get('http://alpha.draissabaslimane.com/admin/settings')
            ->assertStatus(200)
            ->assertSee($tenantA->full_name)
            ->assertDontSee('ch_secret_existing_alpha', false)
            ->assertDontSee('sk_live_existing_alpha', false)
            ->assertDontSee('pp_secret_existing_alpha', false);

        $photo = UploadedFile::fake()->image('portrait.jpg', 400, 500);
        $signature = UploadedFile::fake()->image('stamp.png', 300, 120);

        $this->actingAs($adminA)
            ->put('http://alpha.draissabaslimane.com/admin/settings', [
                'full_name' => 'Dr. Alpha Updated',
                'full_name_ar' => 'د. ألفا محدث',
                'clinic_name' => 'Alpha Specialist Center',
                'clinic_city' => 'Oran',
                'clinic_country' => 'dz',
                'email' => 'contact@alpha-clinic.test',
                'phone' => '+213555112233',
                'whatsapp_url' => 'https://wa.me/213555112233',
                'brand_color' => '#0F4C81',
                'locales_allowed' => ['fr', 'ar'],
                'default_sla_hours' => 48,
                'purge_days' => 14,
                'photo' => $photo,
                'signature' => $signature,
                // Leave existing encrypted secrets blank -> must preserve them
                'chargily_secret_key' => '',
                'stripe_secret' => '   ',
                'paypal_secret' => '',
                // Supply one new key -> must save only this one
                'stripe_webhook_secret' => 'whsec_new_alpha_value',
                // Forbidden fields -> must be ignored completely
                'slug' => 'hijacked-slug',
                'is_active' => false,
                'subscription_status' => Doctor::SUB_SUSPENDED,
                'subscription_ends_at' => now()->subYear()->toDateString(),
                'onboarded_at' => now()->subYears(5)->toDateString(),
                'is_platform_admin' => true,
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status');

        $freshA = $tenantA->fresh();
        $freshB = $tenantB->fresh();

        $this->assertSame('Dr. Alpha Updated', $freshA->full_name);
        $this->assertSame('د. ألفا محدث', $freshA->full_name_ar);
        $this->assertSame('Alpha Specialist Center', $freshA->clinic_name);
        $this->assertSame('Oran', $freshA->clinic_city);
        $this->assertSame('DZ', $freshA->clinic_country);
        $this->assertSame('#0F4C81', $freshA->brand_color);
        $this->assertSame(['fr', 'ar'], $freshA->locales_allowed);
        $this->assertSame(48, $freshA->default_sla_hours);
        $this->assertSame(14, $freshA->purge_days);

        // Existing encrypted secrets preserved; new key stored
        $this->assertSame('ch_secret_existing_alpha', $freshA->chargily_secret_key);
        $this->assertSame('sk_live_existing_alpha', $freshA->stripe_secret);
        $this->assertSame('pp_secret_existing_alpha', $freshA->paypal_secret);
        $this->assertSame('whsec_new_alpha_value', $freshA->stripe_webhook_secret);

        // Forbidden fields untouched
        $this->assertSame('alpha', $freshA->slug);
        $this->assertTrue($freshA->is_active);
        $this->assertSame(Doctor::SUB_ACTIVE, $freshA->subscription_status);
        $this->assertNull($freshA->subscription_ends_at);
        $this->assertFalse($adminA->fresh()->isPlatformAdmin());

        // Portrait stored on public disk under doctors/{id}/profile/
        $this->assertNotNull($freshA->photo_path);
        $this->assertStringStartsWith("storage/doctors/{$freshA->id}/profile/", $freshA->photo_path);
        Storage::disk('public')->assertExists(substr($freshA->photo_path, 8));

        // Signature stored strictly on private local disk under doctors/{id}/signature.png
        $expectedSigPath = DoctorStorage::signaturePath($freshA);
        $this->assertSame($expectedSigPath, $freshA->signature_path);
        Storage::disk('local')->assertExists($expectedSigPath);
        Storage::disk('public')->assertMissing($expectedSigPath);

        // Tenant B completely unaffected
        $this->assertSame('beta', $freshB->slug);
        $this->assertSame('Dr. Beta', $freshB->full_name);

        // Newly saved webhook secret never appears in rendered HTML
        $this->actingAs($adminA)
            ->get('http://alpha.draissabaslimane.com/admin/settings')
            ->assertStatus(200)
            ->assertDontSee('whsec_new_alpha_value', false)
            ->assertDontSee('ch_secret_existing_alpha', false);
    }

    public function test_tenant_admin_can_manage_own_staff_and_is_isolated_from_other_tenants_and_platform_admins(): void
    {
        [$tenantA, $adminA] = $this->createTenantWithAdmin('alpha');
        [$tenantB, $adminB] = $this->createTenantWithAdmin('beta');

        $platformAdmin = User::factory()->admin()->create([
            'doctor_id' => $tenantA->id,
            'email' => 'root-platform@example.test',
        ]);
        $platformAdmin->is_platform_admin = true;
        $platformAdmin->save();

        // Tenant A admin creates assistant, doctor, and admin; spoofed doctor_id / is_platform_admin are ignored
        $this->actingAs($adminA)
            ->post('http://alpha.draissabaslimane.com/admin/staff', [
                'name' => 'Assistant Alpha',
                'email' => 'assistant@alpha.test',
                'phone' => '+213555000111',
                'role' => 'assistant',
                'locale' => 'fr',
                'password' => 'StrongPass#2026',
                'password_confirmation' => 'StrongPass#2026',
                'doctor_id' => $tenantB->id,
                'is_platform_admin' => true,
            ])
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('status');

        $assistant = User::where('email', 'assistant@alpha.test')->firstOrFail();
        $this->assertSame($tenantA->id, (int) $assistant->doctor_id);
        $this->assertSame('assistant', $assistant->role);
        $this->assertFalse($assistant->isPlatformAdmin());
        $this->assertNotNull($assistant->email_verified_at);

        // Index shows Tenant A staff only (never Tenant B)
        $this->actingAs($adminA)
            ->get('http://alpha.draissabaslimane.com/admin/staff')
            ->assertStatus(200)
            ->assertSee('assistant@alpha.test')
            ->assertDontSee('admin@beta.test');

        // Update Tenant A staff member (without changing password first, then resetting password)
        $oldHash = $assistant->password;
        $this->actingAs($adminA)
            ->put("http://alpha.draissabaslimane.com/admin/staff/{$assistant->id}", [
                'name' => 'Doctor Alpha Associate',
                'phone' => '+213555000222',
                'role' => 'doctor',
                'locale' => 'ar',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('status');

        $assistant->refresh();
        $this->assertSame('Doctor Alpha Associate', $assistant->name);
        $this->assertSame('doctor', $assistant->role);
        $this->assertSame('ar', $assistant->locale);
        $this->assertSame($oldHash, $assistant->password);

        // Reset password
        $this->actingAs($adminA)
            ->put("http://alpha.draissabaslimane.com/admin/staff/{$assistant->id}", [
                'name' => 'Doctor Alpha Associate',
                'phone' => '+213555000222',
                'role' => 'admin',
                'locale' => 'en',
                'password' => 'NewSecret#2026',
                'password_confirmation' => 'NewSecret#2026',
            ])
            ->assertRedirect(route('admin.staff.index'));
        $this->assertTrue(Hash::check('NewSecret#2026', $assistant->fresh()->password));
        $this->assertSame('admin', $assistant->fresh()->role);

        // Cannot demote or delete own account
        $this->actingAs($adminA)
            ->put("http://alpha.draissabaslimane.com/admin/staff/{$adminA->id}", [
                'name' => $adminA->name,
                'role' => 'assistant',
                'locale' => 'fr',
            ])
            ->assertSessionHasErrors('role');
        $this->assertSame('admin', $adminA->fresh()->role);

        $this->actingAs($adminA)
            ->delete("http://alpha.draissabaslimane.com/admin/staff/{$adminA->id}")
            ->assertSessionHasErrors('staff');
        $this->assertDatabaseHas('users', ['id' => $adminA->id]);

        // Cross-tenant update/delete -> 403
        $this->actingAs($adminA)
            ->put("http://alpha.draissabaslimane.com/admin/staff/{$adminB->id}", [
                'name' => 'Tampered',
                'role' => 'assistant',
                'locale' => 'fr',
            ])
            ->assertStatus(403);

        $this->actingAs($adminA)
            ->delete("http://alpha.draissabaslimane.com/admin/staff/{$adminB->id}")
            ->assertStatus(403);

        // Platform admin update/delete -> 403
        $this->actingAs($adminA)
            ->put("http://alpha.draissabaslimane.com/admin/staff/{$platformAdmin->id}", [
                'name' => 'Hijacked',
                'role' => 'assistant',
                'locale' => 'fr',
            ])
            ->assertStatus(403);

        $this->actingAs($adminA)
            ->delete("http://alpha.draissabaslimane.com/admin/staff/{$platformAdmin->id}")
            ->assertStatus(403);

        // Delete Tenant A staff member succeeds
        $this->actingAs($adminA)
            ->delete("http://alpha.draissabaslimane.com/admin/staff/{$assistant->id}")
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('users', ['id' => $assistant->id]);
    }

    public function test_patients_assistants_and_cross_tenant_admins_receive_403(): void
    {
        [$tenantA] = $this->createTenantWithAdmin('alpha');
        [, $adminB] = $this->createTenantWithAdmin('beta');

        $patient = User::factory()->create(['doctor_id' => $tenantA->id]);
        $assistant = User::factory()->assistant()->create(['doctor_id' => $tenantA->id]);

        foreach ([$patient, $assistant, $adminB] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get('http://alpha.draissabaslimane.com/admin/settings')
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->put('http://alpha.draissabaslimane.com/admin/settings', [
                    'full_name' => 'Blocked',
                ])
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->get('http://alpha.draissabaslimane.com/admin/staff')
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->post('http://alpha.draissabaslimane.com/admin/staff', [
                    'name' => 'Blocked User',
                ])
                ->assertStatus(403);
        }
    }
}
