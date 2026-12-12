<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;

/**
 * Starting list of Kuwait governorates and areas for delivery.
 * IMPORTANT: this is a draft. The business must verify the list and set the real delivery fees
 * before launch (all fees start at 0.000). Re-running never overwrites fees the Owner has set.
 */
class KuwaitAreasSeeder extends Seeder
{
    public function run(): void
    {
        $list = [
            ['Capital', 'العاصمة', [
                ['Kuwait City', 'مدينة الكويت'], ['Sharq', 'شرق'], ['Dasman', 'دسمان'], ['Qibla', 'القبلة'],
                ['Mirqab', 'المرقاب'], ['Shuwaikh', 'الشويخ'], ['Sulaibikhat', 'الصليبيخات'], ['Doha', 'الدوحة'],
                ['Daiya', 'الدعية'], ['Nuzha', 'النزهة'], ['Qadsiya', 'القادسية'], ['Rawda', 'الروضة'],
                ['Shamiya', 'الشامية'], ['Khaldiya', 'الخالدية'], ['Faiha', 'الفيحاء'], ['Adailiya', 'العديلية'],
                ['Kaifan', 'كيفان'], ['Mansouriya', 'المنصورية'], ['Abdullah Al-Salem', 'عبدالله السالم'],
                ['Yarmouk', 'اليرموك'], ['Qortuba', 'قرطبة'], ['Surra', 'السرة'], ['Jaber Al-Ahmad', 'جابر الأحمد'],
            ]],
            ['Hawalli', 'حولي', [
                ['Hawalli', 'حولي'], ['Salmiya', 'السالمية'], ['Jabriya', 'الجابرية'], ['Salwa', 'سلوى'],
                ['Rumaithiya', 'الرميثية'], ['Bayan', 'بيان'], ['Mishref', 'مشرف'], ['Shaab', 'الشعب'],
                ['Bidaa', 'البدع'], ['Maidan Hawalli', 'ميدان حولي'], ['Shuhada', 'الشهداء'], ['Hitteen', 'حطين'],
                ['Salam', 'السلام'], ['Zahra', 'الزهراء'],
            ]],
            ['Farwaniya', 'الفروانية', [
                ['Farwaniya', 'الفروانية'], ['Jleeb Al-Shuyoukh', 'جليب الشيوخ'], ['Khaitan', 'خيطان'],
                ['Abdullah Al-Mubarak', 'عبدالله المبارك'], ['Andalous', 'الأندلس'], ['Ardiya', 'العارضية'],
                ['Rai', 'الري'], ['Omariya', 'العمرية'], ['Rabiya', 'الرابية'], ['Sabah Al-Nasser', 'صباح الناصر'],
                ['Ishbiliya', 'اشبيلية'], ['Dhajeej', 'الضجيج'], ['Reggai', 'الرقعي'], ['Firdous', 'الفردوس'],
            ]],
            ['Ahmadi', 'الأحمدي', [
                ['Ahmadi', 'الأحمدي'], ['Fahaheel', 'الفحيحيل'], ['Mangaf', 'المنقف'], ['Abu Halifa', 'أبو حليفة'],
                ['Mahboula', 'المهبولة'], ['Fintas', 'الفنطاس'], ['Sabahiya', 'الصباحية'], ['Egaila', 'العقيلة'],
                ['Riqqa', 'الرقة'], ['Hadiya', 'هدية'], ['Wafra', 'الوفرة'], ['Sabah Al-Ahmad', 'صباح الأحمد'],
                ['Fahad Al-Ahmad', 'فهد الأحمد'], ['Ali Sabah Al-Salem', 'علي صباح السالم'], ['Zour', 'الزور'],
                ['Khairan', 'الخيران'], ['Shuaiba', 'الشعيبة'], ['Mina Abdullah', 'ميناء عبدالله'],
            ]],
            ['Jahra', 'الجهراء', [
                ['Jahra', 'الجهراء'], ['Naeem', 'النعيم'], ['Qasr', 'القصر'], ['Oyoun', 'العيون'], ['Waha', 'الواحة'],
                ['Taima', 'تيماء'], ['Saad Al-Abdullah', 'سعد العبدالله'], ['Sulaibiya', 'الصليبية'],
                ['Amghara', 'أمغرة'], ['Nasseem', 'النسيم'],
            ]],
            ['Mubarak Al-Kabeer', 'مبارك الكبير', [
                ['Sabah Al-Salem', 'صباح السالم'], ['Adan', 'العدان'], ['Qusour', 'القصور'], ['Qurain', 'القرين'],
                ['Messila', 'المسيلة'], ['Abu Fatira', 'أبو فطيرة'], ['Funaitees', 'الفنيطيس'],
                ['Mubarak Al-Kabeer', 'مبارك الكبير'], ['Abu Al Hasaniya', 'أبو الحصانية'],
            ]],
        ];

        foreach ($list as [$governorate, $governorateAr, $areas]) {
            foreach ($areas as $order => [$name, $nameAr]) {
                Area::firstOrCreate(
                    ['governorate' => $governorate, 'name' => $name],
                    ['governorate_ar' => $governorateAr, 'name_ar' => $nameAr, 'fee_minor' => 0, 'is_active' => true, 'sort_order' => $order]
                );
            }
        }
    }
}
