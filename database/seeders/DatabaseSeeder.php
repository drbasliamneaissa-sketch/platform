<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            DoctorSeeder::class,
            PlanSeeder::class,
            SiteContentSeeder::class,
            MedicalGuideSeeder::class,
        ]);

        $baslimane = Doctor::where('slug', 'baslimane')->firstOrFail();

        // Seed default doctor, medical assistant, and demo patient accounts (idempotent)
        User::firstOrCreate(
            ['email' => 'dr.baslimane.aissa@gmail.com'],
            [
                'doctor_id' => $baslimane->id,
                'name' => 'Dr. Aïssa Baslimane',
                'phone' => '+213 799 88 14 37',
                'role' => 'doctor',
                'locale' => 'fr',
                'email_verified_at' => now(),
                'password' => Hash::make('ChangeMeDoctor2026!'),
            ]
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@draissabaslimane.com'],
            [
                'doctor_id' => $baslimane->id,
                'name' => 'Administrateur Plateforme',
                'phone' => '+213 799 88 14 37',
                'role' => 'admin',
                'locale' => 'fr',
                'email_verified_at' => now(),
                'password' => Hash::make('ChangeMeAdmin2026!'),
            ]
        );
        if (! $admin->is_platform_admin) {
            $admin->is_platform_admin = true;
            $admin->save();
        }

        User::firstOrCreate(
            ['email' => 'assistant@draissabaslimane.com'],
            [
                'doctor_id' => $baslimane->id,
                'name' => 'Coordination Médicale',
                'phone' => '+213 799 88 14 37',
                'role' => 'assistant',
                'locale' => 'fr',
                'email_verified_at' => now(),
                'password' => Hash::make('AssistantIntake2026!'),
            ]
        );

        User::firstOrCreate(
            ['email' => 'patient@draissabaslimane.com'],
            [
                'name' => 'Patient Démo',
                'phone' => null,
                'role' => 'patient',
                'locale' => 'fr',
                'email_verified_at' => now(),
                'password' => Hash::make('PatientDemo2026!'),
            ]
        );
    }
}
