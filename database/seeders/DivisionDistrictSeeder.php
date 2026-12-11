<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Division;
use Illuminate\Database\Seeder;

/**
 * Seeds Bangladesh's 8 divisions and all 64 districts with
 * Bengali + English names. District counts per division:
 * Dhaka 13, Chattogram 11, Khulna 10, Rajshahi 8,
 * Barishal 6, Sylhet 4, Rangpur 8, Mymensingh 4 = 64.
 */
class DivisionDistrictSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['ঢাকা', 'Dhaka', 'dhaka', [
                ['ঢাকা', 'Dhaka', 'dhaka'],
                ['গাজীপুর', 'Gazipur', 'gazipur'],
                ['কিশোরগঞ্জ', 'Kishoreganj', 'kishoreganj'],
                ['মানিকগঞ্জ', 'Manikganj', 'manikganj'],
                ['মুন্সিগঞ্জ', 'Munshiganj', 'munshiganj'],
                ['নারায়ণগঞ্জ', 'Narayanganj', 'narayanganj'],
                ['নরসিংদী', 'Narsingdi', 'narsingdi'],
                ['টাঙ্গাইল', 'Tangail', 'tangail'],
                ['ফরিদপুর', 'Faridpur', 'faridpur'],
                ['গোপালগঞ্জ', 'Gopalganj', 'gopalganj'],
                ['মাদারীপুর', 'Madaripur', 'madaripur'],
                ['রাজবাড়ী', 'Rajbari', 'rajbari'],
                ['শরীয়তপুর', 'Shariatpur', 'shariatpur'],
            ]],
            ['চট্টগ্রাম', 'Chattogram', 'chattogram', [
                ['চট্টগ্রাম', 'Chattogram', 'chattogram'],
                ['কক্সবাজার', "Cox's Bazar", 'coxs-bazar'],
                ['রাঙ্গামাটি', 'Rangamati', 'rangamati'],
                ['বান্দরবান', 'Bandarban', 'bandarban'],
                ['খাগড়াছড়ি', 'Khagrachhari', 'khagrachhari'],
                ['কুমিল্লা', 'Cumilla', 'cumilla'],
                ['চাঁদপুর', 'Chandpur', 'chandpur'],
                ['ব্রাহ্মণবাড়িয়া', 'Brahmanbaria', 'brahmanbaria'],
                ['ফেনী', 'Feni', 'feni'],
                ['লক্ষ্মীপুর', 'Lakshmipur', 'lakshmipur'],
                ['নোয়াখালী', 'Noakhali', 'noakhali'],
            ]],
            ['খুলনা', 'Khulna', 'khulna', [
                ['খুলনা', 'Khulna', 'khulna'],
                ['বাগেরহাট', 'Bagerhat', 'bagerhat'],
                ['চুয়াডাঙ্গা', 'Chuadanga', 'chuadanga'],
                ['যশোর', 'Jashore', 'jashore'],
                ['ঝিনাইদহ', 'Jhenaidah', 'jhenaidah'],
                ['কুষ্টিয়া', 'Kushtia', 'kushtia'],
                ['মাগুরা', 'Magura', 'magura'],
                ['মেহেরপুর', 'Meherpur', 'meherpur'],
                ['নড়াইল', 'Narail', 'narail'],
                ['সাতক্ষীরা', 'Satkhira', 'satkhira'],
            ]],
            ['রাজশাহী', 'Rajshahi', 'rajshahi', [
                ['রাজশাহী', 'Rajshahi', 'rajshahi'],
                ['বগুড়া', 'Bogura', 'bogura'],
                ['জয়পুরহাট', 'Joypurhat', 'joypurhat'],
                ['নওগাঁ', 'Naogaon', 'naogaon'],
                ['নাটোর', 'Natore', 'natore'],
                ['চাঁপাইনবাবগঞ্জ', 'Chapai Nawabganj', 'chapai-nawabganj'],
                ['পাবনা', 'Pabna', 'pabna'],
                ['সিরাজগঞ্জ', 'Sirajganj', 'sirajganj'],
            ]],
            ['বরিশাল', 'Barishal', 'barishal', [
                ['বরিশাল', 'Barishal', 'barishal'],
                ['ভোলা', 'Bhola', 'bhola'],
                ['পটুয়াখালী', 'Patuakhali', 'patuakhali'],
                ['পিরোজপুর', 'Pirojpur', 'pirojpur'],
                ['বরগুনা', 'Barguna', 'barguna'],
                ['ঝালকাঠি', 'Jhalokati', 'jhalokati'],
            ]],
            ['সিলেট', 'Sylhet', 'sylhet', [
                ['সিলেট', 'Sylhet', 'sylhet'],
                ['মৌলভীবাজার', 'Moulvibazar', 'moulvibazar'],
                ['হবিগঞ্জ', 'Habiganj', 'habiganj'],
                ['সুনামগঞ্জ', 'Sunamganj', 'sunamganj'],
            ]],
            ['রংপুর', 'Rangpur', 'rangpur', [
                ['রংপুর', 'Rangpur', 'rangpur'],
                ['দিনাজপুর', 'Dinajpur', 'dinajpur'],
                ['কুড়িগ্রাম', 'Kurigram', 'kurigram'],
                ['গাইবান্ধা', 'Gaibandha', 'gaibandha'],
                ['লালমনিরহাট', 'Lalmonirhat', 'lalmonirhat'],
                ['নীলফামারী', 'Nilphamari', 'nilphamari'],
                ['পঞ্চগড়', 'Panchagarh', 'panchagarh'],
                ['ঠাকুরগাঁও', 'Thakurgaon', 'thakurgaon'],
            ]],
            ['ময়মনসিংহ', 'Mymensingh', 'mymensingh', [
                ['ময়মনসিংহ', 'Mymensingh', 'mymensingh'],
                ['জামালপুর', 'Jamalpur', 'jamalpur'],
                ['নেত্রকোণা', 'Netrokona', 'netrokona'],
                ['শেরপুর', 'Sherpur', 'sherpur'],
            ]],
        ];

        foreach ($data as [$nameBn, $nameEn, $slug, $districts]) {
            $division = Division::updateOrCreate(
                ['slug' => $slug],
                ['name' => $nameBn, 'name_en' => $nameEn]
            );

            foreach ($districts as [$dBn, $dEn, $dSlug]) {
                District::updateOrCreate(
                    ['slug' => $dSlug],
                    ['division_id' => $division->id, 'name' => $dBn, 'name_en' => $dEn]
                );
            }
        }
    }
}
