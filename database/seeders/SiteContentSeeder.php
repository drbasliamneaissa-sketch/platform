<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\SiteContent;
use Illuminate\Database\Seeder;

class SiteContentSeeder extends Seeder
{
    /**
     * Persist tenant #1 (Dr. Aïssa Baslimane) public CMS content into site_contents.
     */
    public function run(): void
    {
        $baslimane = Doctor::where('slug', 'baslimane')->firstOrFail();

        foreach (SiteContent::SECTION_KEYS as $key) {
            SiteContent::withoutGlobalScope('doctor')->updateOrCreate(
                [
                    'doctor_id' => $baslimane->id,
                    'section_key' => $key,
                ],
                [
                    'doctor_id' => $baslimane->id,
                    'content_ar' => SiteContent::defaultSection($key, 'ar', $baslimane),
                    'content_fr' => SiteContent::defaultSection($key, 'fr', $baslimane),
                    'content_en' => SiteContent::defaultSection($key, 'en', $baslimane),
                ]
            );

            SiteContent::clearCache($key, $baslimane->id);
        }
    }
}
