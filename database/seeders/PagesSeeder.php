<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Creates the five support pages as drafts with no text. The Owner writes the content
 * (policies are business decisions) and publishes each page from the admin panel.
 */
class PagesSeeder extends Seeder
{
    public function run(): void
    {
        $arabic = ['delivery' => 'التوصيل', 'installation' => 'التركيب', 'warranty' => 'الضمان', 'faqs' => 'الأسئلة الشائعة', 'about' => 'من نحن'];

        foreach (Page::SLUGS as $slug => $title) {
            Page::firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'title_ar' => $arabic[$slug],
                'status' => 'draft',
            ]);
        }
    }
}
