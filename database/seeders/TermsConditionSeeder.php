<?php

namespace Database\Seeders;

use App\Models\TermsCondition;
use App\Support\LegalContentDefaults;
use Illuminate\Database\Seeder;

class TermsConditionSeeder extends Seeder
{
    public function run(): void
    {
        $ar = LegalContentDefaults::terms('ar');
        $en = LegalContentDefaults::terms('en');

        $terms = TermsCondition::query()->firstOrNew(['slug' => LegalContentDefaults::TERMS_SLUG]);
        $terms->slug = LegalContentDefaults::TERMS_SLUG;
        $terms->save();

        $terms->translateOrNew('ar')->title = $ar['title'];
        $terms->translateOrNew('ar')->content = $ar['content'];
        $terms->translateOrNew('en')->title = $en['title'];
        $terms->translateOrNew('en')->content = $en['content'];
        $terms->save();
    }
}
