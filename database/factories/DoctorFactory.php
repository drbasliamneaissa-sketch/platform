<?php

namespace Database\Factories;

use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    protected $model = Doctor::class;

    public function definition(): array
    {
        $slug = 'dr-'.Str::lower(Str::random(8));

        return [
            'slug' => $slug,
            'full_name' => 'Dr. '.fake()->firstName().' '.fake()->lastName(),
            'full_name_ar' => 'د. '.fake()->firstName(),
            'specialty' => 'Orthopédie & Médecine Physique',
            'specialty_ar' => 'جراحة العظام والطب الفيزيائي',
            'specialties' => ['Orthopedic', 'PhysicalMedicine', 'Rehabilitation'],
            'intake_topics' => null,
            'order_number' => strtoupper(Str::random(2)).'/'.fake()->year().'-DZ',
            'clinic_name' => 'Cabinet '.fake()->lastName(),
            'clinic_city' => 'Algiers',
            'clinic_country' => 'DZ',
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+213 550 00 00 00',
            'whatsapp_url' => 'https://wa.me/213550000000',
            'same_as' => [],
            'alumni_of' => [],
            'signature_path' => null,
            'photo_path' => null,
            'brand_color' => '#0F4C81',
            'locales_allowed' => ['fr', 'ar', 'en'],
            'purge_days' => 7,
            'subscription_status' => Doctor::SUB_ACTIVE,
            'subscription_ends_at' => null,
            'is_active' => true,
            'onboarded_at' => now(),
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => [
            'subscription_status' => Doctor::SUB_SUSPENDED,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'subscription_status' => Doctor::SUB_ACTIVE,
            'subscription_ends_at' => now()->subDay(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
