<?php

namespace Database\Seeders;

use App\Models\Privacy;
use App\Support\LegalContentDefaults;
use Illuminate\Database\Seeder;

class PrivacySeeder extends Seeder
{
    public function run(): void
    {
        $ar = LegalContentDefaults::privacy('ar');
        $en = LegalContentDefaults::privacy('en');

        $privacy = Privacy::query()->firstOrNew(['slug' => LegalContentDefaults::PRIVACY_SLUG]);
        $privacy->slug = LegalContentDefaults::PRIVACY_SLUG;
        $privacy->save();

        $privacy->translateOrNew('ar')->title = $ar['title'];
        $privacy->translateOrNew('ar')->content = $ar['content'];
        $privacy->translateOrNew('en')->title = $en['title'];
        $privacy->translateOrNew('en')->content = $en['content'];
        $privacy->save();
    }
}
