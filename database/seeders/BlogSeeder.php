<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Two clearly-marked SAMPLE blog posts. Generic guides only — no
 * invented speaker, event, interview or quote. Idempotent.
 */
class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('is_admin', true)->first();
        if (! $admin) {
            return;
        }

        $guide = BlogCategory::firstOrCreate(
            ['slug' => 'guide'],
            ['name' => 'গাইড', 'name_en' => 'Guides'],
        );
        $qa = BlogCategory::firstOrCreate(
            ['slug' => 'prosno-uttor'],
            ['name' => 'প্রশ্নোত্তর', 'name_en' => 'Q&A'],
        );

        // Editorial categories from Moin's Blog Knowledge Hub brief
        // (12 Dec 2026). Created empty for future articles — the
        // public blog nav only lists categories that actually have
        // published posts, so these never appear as having content
        // until real articles are published in them.
        foreach ([
            ['slug' => 'bokta-jachai', 'name' => 'বক্তা যাচাই', 'name_en' => 'Speaker Verification'],
            ['slug' => 'booking-jogajog', 'name' => 'বুকিং ও যোগাযোগ', 'name_en' => 'Booking & Contact'],
            ['slug' => 'onusthan-ayojon', 'name' => 'অনুষ্ঠান আয়োজন', 'name_en' => 'Event Organising'],
            ['slug' => 'tips', 'name' => 'টিপস', 'name_en' => 'Tips'],
            ['slug' => 'platform-update', 'name' => 'প্ল্যাটফর্ম আপডেট', 'name_en' => 'Platform Updates'],
        ] as $category) {
            BlogCategory::firstOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name'], 'name_en' => $category['name_en']],
            );
        }

        BlogPost::updateOrCreate(
            ['slug' => 'kivabe-mahfiler-bokta-book-korben'],
            [
                'category_id' => $guide->id,
                'author_id' => $admin->id,
                'title' => 'কীভাবে মাহফিলের বক্তা বুক করবেন',
                'title_en' => 'How to book a speaker for a mahfil',
                'excerpt' => 'যাচাই করা বক্তা খোঁজা, তারিখ মেলানো আর বুকিং নিশ্চিত করার সহজ ধাপগুলো — প্রতারণা এড়িয়ে আসল মানুষের সঙ্গে যোগাযোগের উপায়।',
                'body' => "মাহফিলের জন্য বক্তা বুক করার আগে কয়েকটি ধাপ মেনে চললে ভুল তারিখ, ভুয়া নম্বর আর অগ্রিম টাকার প্রতারণা এড়ানো যায়।\n\n১. প্রথমে বক্তার যাচাইকৃত প্রোফাইল দেখুন — পরিচয়, ডিগ্রি ও অফিসিয়াল পেজ যাচাই হয়েছে কি না, তা প্রোফাইলেই লেখা থাকে।\n\n২. ক্যালেন্ডারে পছন্দের তারিখ ফাঁকা আছে কি না দেখুন। বুকড দিনে শুধু জেলা দেখা যায় — আয়োজকের নাম কখনো প্রকাশ করা হয় না।\n\n৩. বুকিং অনুরোধ পাঠান: তারিখ, জেলা, অনুষ্ঠানের ধরন ও সংক্ষিপ্ত বিবরণ লিখুন। অনুরোধ পাঠালে তারিখটি ৭২ ঘণ্টা ধরে রাখা হয়।\n\n৪. বক্তা নিশ্চিত করলে তবেই যোগাযোগের নম্বর দেখা যাবে। এর আগে কোনো নম্বরে টাকা পাঠাবেন না — যাচাই না হওয়া নম্বর থেকে প্রতারণার ঝুঁকি থাকে।\n\n৫. অনুষ্ঠানের ৭ দিন ও ১ দিন আগে রিমাইন্ডার আসবে — স্থান, সময় ও যাতায়াত আরেকবার মিলিয়ে নিন।\n\nএই লেখাটি একটি নমুনা গাইড — এতে কোনো নির্দিষ্ট বক্তা, অনুষ্ঠান বা উদ্ধৃতি নেই।",
                'status' => 'published',
                'published_at' => now(),
                'is_sample' => true,
                'meta_description' => 'যাচাই করা বক্তা খোঁজা, তারিখ মেলানো আর বুকিং নিশ্চিত করার সহজ ধাপ — প্রতারণা এড়িয়ে মাহফিলের বক্তা বুক করুন।',
            ],
        );

        BlogPost::updateOrCreate(
            ['slug' => 'jachaikrito-bokta-kivabe-chinben'],
            [
                'category_id' => $guide->id,
                'author_id' => $admin->id,
                'title' => 'যাচাইকৃত বক্তা কীভাবে চিনবেন',
                'title_en' => 'How to recognise a verified speaker',
                'excerpt' => 'ভুয়া ফেসবুক পেজ আর ভুয়া নম্বরের ভিড়ে আসল বক্তাকে চেনার উপায় — যাচাইয়ের ব্যাজের অর্থ ও কী কী পরীক্ষা করা হয়।',
                'body' => "অনলাইনে বক্তা খুঁজতে গেলে সবচেয়ে বড় ঝুঁকি ভুয়া পেজ। আলোচকে প্রতিটি যাচাইকৃত প্রোফাইলে যা দেখা যায়:\n\n১. যাচাইয়ের তারিখ — কবে যাচাই সম্পন্ন হয়েছে।\n\n২. কী কী যাচাই হয়েছে — পরিচয়, ডিগ্রি, প্রতিষ্ঠান ও অফিসিয়াল পেজ — আলাদা আলাদা লেখা থাকে। যা যাচাই হয়নি, তা যাচাই হয়েছে বলে দাবি করা হয় না।\n\n৩. ডেমো ভিডিও বা অডিও — বক্তার নিজের আলোচনার নমুনা।\n\n৪. ২ বছরের ক্যালেন্ডার — বুকড দিনগুলো দেখে বোঝা যায় প্রোফাইলটি সক্রিয় কি না।\n\nকোনো প্রোফাইল ভুয়া মনে হলে প্রোফাইল পেজ থেকেই রিপোর্ট করা যায় — অ্যাডমিন যাচাই করে দেখেন।\n\nএই লেখাটি একটি নমুনা গাইড — এতে কোনো নির্দিষ্ট বক্তা, অনুষ্ঠান বা উদ্ধৃতি নেই।",
                'status' => 'published',
                'published_at' => now(),
                'is_sample' => true,
                'meta_description' => 'যাচাইয়ের ব্যাজের অর্থ, কী কী পরীক্ষা করা হয় আর ভুয়া পেজ চেনার উপায়।',
            ],
        );
    }
}
