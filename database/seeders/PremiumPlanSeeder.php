<?php

namespace Database\Seeders;

use App\Models\PremiumPlan;
use Illuminate\Database\Seeder;

/**
 * Draft premium plans. Prices are DRAFT (৳500–1,000/month in the
 * plan) — Moin sets the real prices before live. Idempotent:
 * safe to run again from update.bat.
 */
class PremiumPlanSeeder extends Seeder
{
    public function run(): void
    {
        PremiumPlan::updateOrCreate(
            ['name' => 'প্রিমিয়াম — মাসিক'],
            [
                'name_en' => 'Premium — Monthly',
                'price_bdt' => 500,
                'duration_days' => 30,
                'benefits' => [
                    'ডিরেক্টরির উপরে “প্রিমিয়াম বক্তা” সেকশনে নিশ্চিত জায়গা (প্রোফাইল সম্পূর্ণ থাকলে)',
                    'বাড়তি ভিডিও ও গ্যালারি',
                    'সরাসরি হোয়াটসঅ্যাপ বাটন (বক্তা চাইলে)',
                    'মাসের ভিজিট ও বুকিং রিপোর্ট',
                    'প্রোফাইলে বিজ্ঞাপন নয়',
                ],
                'is_active' => true,
                'is_draft' => true,
            ],
        );

        PremiumPlan::updateOrCreate(
            ['name' => 'প্রিমিয়াম প্লাস — মাসিক'],
            [
                'name_en' => 'Premium Plus — Monthly',
                'price_bdt' => 1000,
                'duration_days' => 30,
                'benefits' => [
                    'ডিরেক্টরির উপরে “প্রিমিয়াম বক্তা” সেকশনে নিশ্চিত জায়গা (প্রোফাইল সম্পূর্ণ থাকলে)',
                    'বাড়তি ভিডিও ও গ্যালারি',
                    'সরাসরি হোয়াটসঅ্যাপ বাটন (বক্তা চাইলে)',
                    'মাসের ভিজিট ও বুকিং রিপোর্ট',
                    'প্রোফাইলে বিজ্ঞাপন নয়',
                ],
                'is_active' => true,
                'is_draft' => true,
            ],
        );
    }
}
