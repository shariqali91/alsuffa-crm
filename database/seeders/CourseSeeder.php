<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

/** The academy's courses (same names and order as alsuffaislamic.com), each with a fee plan per currency. */
class CourseSeeder extends Seeder
{
    public const COURSES = [
        ['Online Quran Classes', 'آن لائن قرآن کلاسز', 'online-quran', 'QURAN', 'Live one-to-one lessons to read the Quran correctly with a qualified teacher.', ['3 classes / week', 'MONTHLY', 4000, 12]],
        ['Noorani Qaida & Quran Reading', 'نورانی قاعدہ و ناظرہ', 'nazra', 'QURAN', 'The first step to reading the Quran, for young children and adult beginners.', ['3 classes / week', 'MONTHLY', 4000, 12]],
        ['Quran with Tajweed', 'تجوید کے ساتھ قرآن', 'tajweed', 'TAJWEED', 'Recite with correct Tajweed, taught by Ijazah-certified male and female teachers.', ['3 classes / week', 'MONTHLY', 4500, 12]],
        ['Online Hifz Program', 'حفظ القرآن', 'hifz', 'HIFZ', 'Structured memorisation with daily Sabaq, Sabqi, Manzil and regular testing.', ['5 classes / week', 'MONTHLY', 7000, 20]],
        ['Quran Translation & Tafseer', 'ترجمہ و تفسیر', 'tafseer', 'ISLAMIC_STUDIES', 'Understand the meaning of the Quran with qualified scholars, in English or Urdu.', ['2 classes / week', 'MONTHLY', 5000, 8]],
        ['Islamic Studies for Kids', 'بچوں کے لیے اسلامیات', 'islamic-studies', 'ISLAMIC_STUDIES', 'Beliefs, worship, Seerah, stories of the Prophets and good character.', ['Pay per class', 'PER_CLASS', 1000, 4]],
        ['Arabic Language', 'عربی زبان', 'arabic', 'ARABIC', 'Quranic vocabulary, grammar and reading, for children and adults.', ['2 classes / week', 'MONTHLY', 5000, 8]],
        ['Namaz, Duas & Islamic Manners', 'نماز، دعائیں اور آداب', 'namaz', 'ISLAMIC_STUDIES', 'Wudu, Salah, everyday duas and Muslim manners, step by step.', ['2 classes / week', 'MONTHLY', 3000, 8]],
    ];

    /** A sensible local price per currency from the USD price (cents). */
    public static function localPrice(string $cur, int $usd): int
    {
        return match ($cur) {
            'USD' => $usd,
            'GBP' => (int) round($usd * 0.8 / 100) * 100,
            'EUR' => (int) round($usd * 0.92 / 100) * 100,
            'CAD' => (int) round($usd * 1.35 / 100) * 100,
            'AUD' => (int) round($usd * 1.5 / 100) * 100,
            'AED' => (int) round($usd * 3.67 / 500) * 500,
            'SAR' => (int) round($usd * 3.75 / 500) * 500,
            'PKR' => (int) round($usd * 280 / 50000) * 50000,
        };
    }

    /** @return array<string, array{id: string, plans: array<string,string>, kind: string, name: string}> */
    public static function seedCourses(): array
    {
        $out = [];
        foreach (self::COURSES as [$name, $ur, $slug, $kind, $desc, [$plan, $billing, $usd, $perMonth]]) {
            $c = Course::create(['name' => $name, 'name_ur' => $ur, 'slug' => $slug, 'kind' => $kind, 'description' => $desc]);
            $plans = [];
            foreach (['USD', 'GBP', 'EUR', 'CAD', 'AUD', 'AED', 'SAR', 'PKR'] as $cur) {
                $plans[$cur] = $c->feePlans()->create(['name' => $plan, 'billing_type' => $billing, 'amount_cents' => self::localPrice($cur, $usd), 'classes_per_month' => $perMonth, 'currency' => $cur])->id;
            }
            $out[$slug] = ['id' => $c->id, 'plans' => $plans, 'kind' => $kind, 'name' => $name];
        }
        return $out;
    }

    public function run(): void
    {
        if (Course::count() === 0) self::seedCourses();
    }
}
