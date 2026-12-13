<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Division;
use Illuminate\Database\Seeder;

/**
 * Seeds Bangladesh's 8 divisions and all 64 districts with
 * Bengali names (roman slugs kept for URLs). District counts per division:
 * Dhaka 13, Chattogram 11, Khulna 10, Rajshahi 8,
 * Barishal 6, Sylhet 4, Rangpur 8, Mymensingh 4 = 64.
 */
class DivisionDistrictSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['ঢাকা', 'dhaka', [
                ['ঢাকা', 'dhaka'],
                ['গাজীপুর', 'gazipur'],
                ['কিশোরগঞ্জ', 'kishoreganj'],
                ['মানিকগঞ্জ', 'manikganj'],
                ['মুন্সিগঞ্জ', 'munshiganj'],
                ['নারায়ণগঞ্জ', 'narayanganj'],
                ['নরসিংদী', 'narsingdi'],
                ['টাঙ্গাইল', 'tangail'],
                ['ফরিদপুর', 'faridpur'],
                ['গোপালগঞ্জ', 'gopalganj'],
                ['মাদারীপুর', 'madaripur'],
                ['রাজবাড়ী', 'rajbari'],
                ['শরীয়তপুর', 'shariatpur'],
            ]],
            ['চট্টগ্রাম', 'chattogram', [
                ['চট্টগ্রাম', 'chattogram'],
                ['কক্সবাজার', 'coxs-bazar'],
                ['রাঙ্গামাটি', 'rangamati'],
                ['বান্দরবান', 'bandarban'],
                ['খাগড়াছড়ি', 'khagrachhari'],
                ['কুমিল্লা', 'cumilla'],
                ['চাঁদপুর', 'chandpur'],
                ['ব্রাহ্মণবাড়িয়া', 'brahmanbaria'],
                ['ফেনী', 'feni'],
                ['লক্ষ্মীপুর', 'lakshmipur'],
                ['নোয়াখালী', 'noakhali'],
            ]],
            ['খুলনা', 'khulna', [
                ['খুলনা', 'khulna'],
                ['বাগেরহাট', 'bagerhat'],
                ['চুয়াডাঙ্গা', 'chuadanga'],
                ['যশোর', 'jashore'],
                ['ঝিনাইদহ', 'jhenaidah'],
                ['কুষ্টিয়া', 'kushtia'],
                ['মাগুরা', 'magura'],
                ['মেহেরপুর', 'meherpur'],
                ['নড়াইল', 'narail'],
                ['সাতক্ষীরা', 'satkhira'],
            ]],
            ['রাজশাহী', 'rajshahi', [
                ['রাজশাহী', 'rajshahi'],
                ['বগুড়া', 'bogura'],
                ['জয়পুরহাট', 'joypurhat'],
                ['নওগাঁ', 'naogaon'],
                ['নাটোর', 'natore'],
                ['চাঁপাইনবাবগঞ্জ', 'chapai-nawabganj'],
                ['পাবনা', 'pabna'],
                ['সিরাজগঞ্জ', 'sirajganj'],
            ]],
            ['বরিশাল', 'barishal', [
                ['বরিশাল', 'barishal'],
                ['ভোলা', 'bhola'],
                ['পটুয়াখালী', 'patuakhali'],
                ['পিরোজপুর', 'pirojpur'],
                ['বরগুনা', 'barguna'],
                ['ঝালকাঠি', 'jhalokati'],
            ]],
            ['সিলেট', 'sylhet', [
                ['সিলেট', 'sylhet'],
                ['মৌলভীবাজার', 'moulvibazar'],
                ['হবিগঞ্জ', 'habiganj'],
                ['সুনামগঞ্জ', 'sunamganj'],
            ]],
            ['রংপুর', 'rangpur', [
                ['রংপুর', 'rangpur'],
                ['দিনাজপুর', 'dinajpur'],
                ['কুড়িগ্রাম', 'kurigram'],
                ['গাইবান্ধা', 'gaibandha'],
                ['লালমনিরহাট', 'lalmonirhat'],
                ['নীলফামারী', 'nilphamari'],
                ['পঞ্চগড়', 'panchagarh'],
                ['ঠাকুরগাঁও', 'thakurgaon'],
            ]],
            ['ময়মনসিংহ', 'mymensingh', [
                ['ময়মনসিংহ', 'mymensingh'],
                ['জামালপুর', 'jamalpur'],
                ['নেত্রকোণা', 'netrokona'],
                ['শেরপুর', 'sherpur'],
            ]],
        ];

        foreach ($data as [$nameBn, $slug, $districts]) {
            $division = Division::updateOrCreate(
                ['slug' => $slug],
                ['name' => $nameBn]
            );

            foreach ($districts as [$dBn, $dSlug]) {
                District::updateOrCreate(
                    ['slug' => $dSlug],
                    ['division_id' => $division->id, 'name' => $dBn]
                );
            }
        }
    }
}
