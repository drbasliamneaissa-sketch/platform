<?php

namespace Database\Seeders;

use App\Models\Doctor;
use Illuminate\Database\Seeder;

class DoctorSeeder extends Seeder
{
    /**
     * Seed tenant #1 (Dr. Aïssa Baslimane) with all previously hardcoded clinic/credential data.
     */
    public function run(): void
    {
        Doctor::updateOrCreate(
            ['slug' => 'baslimane'],
            [
                'full_name' => 'Dr. Aïssa Baslimane',
                'full_name_ar' => 'د. عيسى با سليمان',
                'specialty' => 'Médecine Physique & Réadaptation · Orthopédie',
                'specialty_ar' => 'أخصائي الطب الفيزيائي وإعادة التأهيل وجراحة العظام',
                'specialties' => ['Orthopedic', 'PhysicalMedicine', 'Rehabilitation'],
                'order_number' => (string) config('services.medical_desk.order_number', '47/2016-DZ'),
                'clinic_name' => 'Cabinet Dr. Aïssa Baslimane',
                'clinic_city' => (string) config('services.medical_desk.address_locality', 'El Guerrara'),
                'clinic_country' => (string) config('services.medical_desk.address_country', 'DZ'),
                'email' => config('services.medical_desk.email', 'dr.baslimane.aissa@gmail.com'),
                'phone' => config('services.medical_desk.telephone', '+213799881437'),
                'whatsapp_url' => config('services.medical_desk.whatsapp_url', 'https://wa.me/213799881437'),
                'same_as' => config('services.medical_desk.same_as', []),
                'alumni_of' => [
                    'Université de Blida (Faculté de Médecine)',
                    "Université d'Alger (Faculté de Médecine)",
                ],
                'signature_path' => null,
                'photo_path' => 'images/baslimane_aissa.jpeg',
                'brand_color' => '#003366',
                'locales_allowed' => ['fr', 'ar', 'en'],
                'purge_days' => 7,
                'subscription_status' => Doctor::SUB_ACTIVE,
                'subscription_ends_at' => null,
                'is_active' => true,
                'onboarded_at' => now(),
            ]
        );
    }
}
