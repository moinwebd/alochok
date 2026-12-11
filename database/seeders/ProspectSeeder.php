<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Prospect;
use Illuminate\Database\Seeder;

/**
 * The 20 APPROVED candidate speakers (Moin, 11 Dec 2026:
 * "তালিকাটা ঠিক আছে, এভাবেই এগোও").
 *
 * Source: ~/workspace/proactivity/alochok-prothom-20-bokta-talika.md
 * + ~/workspace/goals/alochok-verified-speaker-directory/files/
 *   alochok-onboarding-pack.md — and NOTHING else.
 *
 * Every row is a CANDIDATE: status not_contacted, all 6 checklist
 * steps pending. No degree, fee, schedule or contact detail here
 * is verified — those are confirmed directly with the speaker.
 * No phone numbers: none were published in the sources, and none
 * are guessed. The 4 routes marked not_found stay not_found
 * (search was stopped on Moin's word); the 10 extra slots stay
 * open — no names are invented here.
 */
class ProspectSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'name' => 'ড. মিজানুর রহমান আজহারী', 'name_en' => 'Dr Mizanur Rahman Azhari',
                'slug' => 'mizanur-rahman-azhari', 'base_location' => 'ডেমরা, ঢাকা', 'district' => 'ঢাকা',
                'topics' => ['তাফসির', 'হাদিস', 'পারিবারিক জীবন', 'যুবকদের বিষয়'],
                'facebook_url' => 'https://www.facebook.com/mizanurrahmanazhariofficial',
                'youtube_url' => 'https://www.youtube.com/@drmizanurrahmanazharichannel',
                'contact_route' => 'ফেসবুক পেজ + ইউটিউব চ্যানেল (তালিকা থেকে)',
                'contact_route_status' => 'found',
            ],
            [
                'name' => 'শায়খ আহমাদুল্লাহ', 'name_en' => 'Sheikh Ahmadullah',
                'slug' => 'sheikh-ahmadullah', 'base_location' => 'লক্ষ্মীপুর; খতিব, নারায়ণগঞ্জ; চেয়ারম্যান, আস-সুন্নাহ ফাউন্ডেশন', 'district' => 'লক্ষ্মীপুর',
                'topics' => ['ফিকহ', 'শরয়ি প্রশ্নোত্তর', 'সুন্নাহ', 'দাতব্য'],
                'facebook_url' => 'https://www.facebook.com/sheikhahmadullahofficial',
                'youtube_url' => 'https://www.youtube.com/@sheikhahmadullahofficial',
                'contact_route' => 'ফেসবুক পেজ + ইউটিউব চ্যানেল (তালিকা থেকে)',
                'contact_route_status' => 'found',
            ],
            [
                'name' => 'আবু ত্বহা মুহাম্মদ আদনান', 'name_en' => 'Abu Tawha Muhammad Adnan',
                'slug' => 'abu-tawha-muhammad-adnan', 'base_location' => 'রংপুর', 'district' => 'রংপুর',
                'topics' => ['তাফসির', 'কিয়ামতের আলামত', 'যুবকদের লেকচার'],
                'facebook_url' => 'https://www.facebook.com/abutawhaadnan',
                'youtube_url' => 'https://www.youtube.com/@abutawhaamuhammadadnan',
                'email' => 'admin@tawhaatv.com',
                'contact_route' => 'ফেসবুক পেজ + ইউটিউব; @tawhaatv (Taw Haa TV) অনুমোদিত অফিসিয়াল চ্যানেল বলে দাবি — বক্তার কাছে নিশ্চিত করতে হবে',
                'contact_route_status' => 'found',
                'contact_route_note' => 'ইমেইলটি Taw Haa TV-র ভিডিও বর্ণনায় প্রকাশিত ঠিকানা — বক্তার কাছে নিশ্চিত করতে হবে।',
            ],
            [
                'name' => 'আব্দুল হাই মুহাম্মদ সাইফুল্লাহ', 'name_en' => 'Abdul Hai Muhammad Saifullah',
                'slug' => 'abdul-hai-muhammad-saifullah', 'base_location' => 'ঢাকা (মিরপুর, পল্লবী)', 'district' => 'ঢাকা',
                'topics' => ['জুমার বয়ান', 'ফিকহ', 'দোয়া', 'হজ'],
                'facebook_url' => 'https://www.facebook.com/abdulhimd.saifullah',
                'youtube_url' => 'https://www.youtube.com/@abdulhisaifullahofficial',
                'contact_route' => 'ফেসবুক পেজ + ইউটিউব চ্যানেল (তালিকা থেকে)',
                'contact_route_status' => 'found',
            ],
            [
                'name' => 'মামুনুল হক', 'name_en' => 'Mamunul Haque',
                'slug' => 'mamunul-haque', 'base_location' => 'ঢাকা', 'district' => 'ঢাকা',
                'topics' => ['হাদিস', 'ফিকহ', 'ইসলামি আন্দোলন'],
                'youtube_url' => 'https://www.youtube.com/@MamunulHaque',
                'website_url' => 'https://mamunulhaque.info',
                'contact_route' => 'ওয়েবসাইট mamunulhaque.info + khutbahtv.com + ইউটিউব',
                'contact_route_status' => 'partial',
                'contact_route_note' => 'ফেসবুক URL-এ বানান নিয়ে বিরোধ: তালিকায় /MaulanaMamunulHaque, তাঁর মিডিয়া সাইটে /MaolanaMamunulHaque — একটি ভুল; বক্তার কাছে নিশ্চিত না করে কোনোটাই প্রোফাইলে বসানো যাবে না। পেজ আগেও বারবার বন্ধ হয়েছে।',
            ],
            [
                'name' => 'আবরারুল হক আসিফ', 'name_en' => 'Abrar Ul Haque Asif',
                'slug' => 'abrarul-haque-asif', 'base_location' => 'রাজশাহী (খতিব, জিয়া পার্ক জামে মসজিদ)', 'district' => 'রাজশাহী',
                'topics' => ['যুবক', 'বিবাহ', 'জীবন-নির্দেশনা'],
                'youtube_url' => 'https://www.youtube.com/channel/UC3uS6sVXT1hI5o9pVdRLMKA',
                'contact_route' => 'ইউটিউব চ্যানেল + জিয়া পার্ক জামে মসজিদ, রাজশাহী হয়ে',
                'contact_route_status' => 'partial',
                'contact_route_note' => 'ফেসবুকে পাওয়া একমাত্র পেজের নামেই "unofficial" লেখা — অফিসিয়াল রাস্তা হিসেবে ব্যবহার করা যাবে না।',
            ],
            [
                'name' => 'মুফতি আরিফ বিন হাবিব', 'name_en' => 'Mufti Arif Bin Habib',
                'slug' => 'arif-bin-habib', 'base_location' => 'জেলা যাচাই হয়নি', 'district' => null,
                'topics' => ['দোয়া', 'মৃত্যু/আখিরাত', 'ইস্তিগফার'],
                'youtube_url' => 'https://www.youtube.com/@arifbinhabibwaztv',
                'contact_route' => 'ইউটিউব চ্যানেল শুধু — অফিসিয়াল ফেসবুক পেজ সার্চে পাওয়া যায়নি',
                'contact_route_status' => 'partial',
            ],
            [
                'name' => 'মুহাম্মদ তারিকুল ইসলাম', 'name_en' => 'Muhammad Tariqul Islam',
                'slug' => 'muhammad-tariqul-islam', 'base_location' => 'জেলা যাচাই হয়নি', 'district' => null,
                'topics' => ['কুরআন-হাদিস', 'বিজ্ঞান', 'ইতিহাস'],
                'facebook_url' => 'https://www.facebook.com/muhammadtariqulislamofficial',
                'youtube_url' => 'https://www.youtube.com/@tariqulacademy',
                'contact_route' => 'ফেসবুক পেজ + ইউটিউব চ্যানেল (তালিকা থেকে)',
                'contact_route_status' => 'found',
            ],
            [
                'name' => 'মুফতি আমির হামজা', 'name_en' => 'Mufti Amir Hamza',
                'slug' => 'amir-hamza', 'base_location' => 'কুষ্টিয়া (এমপি, কুষ্টিয়া-৩)', 'district' => 'কুষ্টিয়া',
                'topics' => ['তাফসির', 'ইসলামি আইন', 'সমসাময়িক বিষয়'],
                'website_url' => 'https://muftiamirhamza.com',
                'contact_route' => 'ভেরিফায়েড ফেসবুক পেজ আছে বলে সংবাদে নিশ্চিত, কিন্তু সঠিক URL সার্চে পাওয়া যায়নি; ওয়েবসাইটটি অযাচাই',
                'contact_route_status' => 'not_found',
                'contact_route_note' => 'পেজের সঠিক URL মইনের সাহায্য ছাড়া পাওয়া যায়নি — অনুমান করে লেখা যাবে না। আগের পেজ মেটা অপসারণ করেছিল (২০২৬ সালের ফেব্রুয়ারি)।',
            ],
            [
                'name' => 'ড. এনায়েতুল্লাহ আব্বাসী', 'name_en' => 'Dr Enayetullah Abbasi',
                'slug' => 'enayetullah-abbasi', 'base_location' => 'নারায়ণগঞ্জ (জন্ম)', 'district' => 'নারায়ণগঞ্জ',
                'topics' => ['কুরআন-হাদিস গবেষণা', 'আকিদা'],
                'facebook_url' => 'https://www.facebook.com/dr.anayetullahabbasi',
                'youtube_url' => 'https://www.youtube.com/@abbasitvltd',
                'contact_route' => 'ইউটিউব @abbasitvltd (Abbasi Tv LTD) + ফেসবুক /dr.anayetullahabbasi, /abbasitvltd',
                'contact_route_status' => 'found',
                'contact_route_note' => 'হ্যান্ডেলগুলো অনেক ভিডিওর বর্ণনায় একইভাবে পাওয়া গেছে; তবু চূড়ান্ত নিশ্চয়তা বক্তার কাছ থেকেই নিতে হবে।',
            ],
            [
                'name' => 'ড. আবু বকর মুহাম্মদ জাকারিয়া', 'name_en' => 'Dr Abu Bakar Muhammad Zakaria',
                'slug' => 'abu-bakar-muhammad-zakaria', 'base_location' => 'জন্ম কুমিল্লা; অধ্যাপক, ইসলামী বিশ্ববিদ্যালয়, কুষ্টিয়া', 'district' => 'কুমিল্লা',
                'topics' => ['তাফসির', 'আকিদা'],
                'facebook_url' => 'https://www.facebook.com/AbubakarMdZakaria',
                'youtube_url' => 'https://www.youtube.com/AbuBakarMdZakaria',
                'website_url' => 'https://abubakarzakaria.com',
                'contact_route' => 'ওয়েবসাইট abubakarzakaria.com (সরাসরি খুলে দেখা হয়েছে) + ফেসবুক/ইউটিউব',
                'contact_route_status' => 'found',
            ],
            [
                'name' => 'শায়খ মতিউর রহমান মাদানী', 'name_en' => 'Sheikh Motiur Rahman Madani',
                'slug' => 'motiur-rahman-madani', 'base_location' => 'জন্ম মালদা, ভারত; বসবাস দাম্মাম, সৌদি আরব', 'district' => null,
                'topics' => ['আকিদা', 'তাওহিদ', 'ফিকহ প্রশ্নোত্তর'],
                'facebook_url' => 'https://www.facebook.com/Shaikh.Moti1',
                'contact_route' => 'ফেসবুক পেজ /Shaikh.Moti1 (তালিকা থেকে)',
                'contact_route_status' => 'found',
                'contact_route_note' => 'তিনি বাংলাদেশি নন — "বাংলাদেশি বক্তা" ডিরেক্টরিতে বাংলাদেশের বাইরের বাংলাভাষী বক্তা রাখা হবে কি না, প্রোফাইল প্রকাশের আগে মইনকে আবার নিশ্চিত করে নিতে হবে।',
            ],
            [
                'name' => 'সাইফুল আজম বাবর আজহারী', 'name_en' => 'Saiful Azam Babar Azhari',
                'slug' => 'saiful-azam-babar-azhari', 'base_location' => 'জেলা যাচাই হয়নি', 'district' => null,
                'topics' => ['আহলে সুন্নাহ আকিদা', 'নবীপ্রেম', 'আখিরাত'],
                'facebook_url' => 'https://www.facebook.com/saifazamazhary',
                'youtube_url' => 'https://www.youtube.com/@saifazamazhary',
                'contact_route' => 'ফেসবুক পেজ + ইউটিউব (ইউটিউব হ্যান্ডেলটি একটি ভিডিওর বর্ণনা থেকে পাওয়া)',
                'contact_route_status' => 'partial',
                'contact_route_note' => 'ইউটিউব হ্যান্ডেল সরাসরি যাচাই বাকি — বক্তার কাছে নিশ্চিত করতে হবে।',
            ],
            [
                'name' => 'আব্দুল্লাহ বিন আব্দুর রাজ্জাক', 'name_en' => 'Abdullah Bin Abdur Razzak',
                'slug' => 'abdullah-bin-abdur-razzak', 'base_location' => 'জন্ম গাইবান্ধা; বর্তমানে চাঁপাইনবাবগঞ্জ', 'district' => 'চাঁপাইনবাবগঞ্জ',
                'topics' => ['কুরআন ও সহিহ হাদিস', 'আকিদা', 'যুবকদের দাওয়াহ'],
                'facebook_url' => 'https://www.facebook.com/abdullahbinabdurrajjaque',
                'website_url' => 'https://al-itisam.com',
                'contact_route' => 'ফেসবুক পেজ /abdullahbinabdurrajjaque + al-itisam.com',
                'contact_route_status' => 'found',
                'contact_route_note' => 'নিজের চ্যানেল নেই — তাঁর বক্তব্য "Allah Bhorsa TV" চ্যানেলে থাকে।',
            ],
            [
                'name' => 'মুফতি হাফিজুর রহমান সিদ্দিকী (কুয়াকাটা)', 'name_en' => 'Mufti Hafizur Rahman Siddiqui',
                'slug' => 'hafizur-rahman-siddiqui', 'base_location' => 'পটুয়াখালী / বরিশাল', 'district' => 'পটুয়াখালী',
                'topics' => ['তাফসির', 'আখিরাত', 'কান্নার বয়ান'],
                'contact_route' => 'কোনো অফিসিয়াল পেজ/চ্যানেল নেই; জামিয়া তা\'লীমিয়া মাদ্রাসা, ঢাকা / বায়তুল মামুর জামে মসজিদ, গুলশান-২ হয়ে চেষ্টা করা যেতে পারে',
                'contact_route_status' => 'not_found',
                'contact_route_note' => 'প্রতিষ্ঠান দুটির সরাসরি যোগাযোগের তথ্য সার্চে পাওয়া যায়নি — public route not found, মইনের সাহায্য লাগবে।',
            ],
            [
                'name' => 'মুফতি গিয়াসউদ্দিন তাহেরী', 'name_en' => 'Mufti Gias Uddin Taheri',
                'slug' => 'gias-uddin-taheri', 'base_location' => 'জেলা যাচাই হয়নি', 'district' => null,
                'topics' => ['আহলে সুন্নাহ', 'নবীপ্রেম', 'জিকির'],
                'facebook_url' => 'https://www.facebook.com/MuftiGiasUddinTaheryOfficial',
                'contact_route' => 'ফেসবুক /MuftiGiasUddinTaheryOfficial (সার্চে নতুন পাওয়া)',
                'contact_route_status' => 'found',
                'contact_route_note' => 'আরও দুটি হ্যান্ডেল চোখে পড়েছে (/muftigiasuddintaheryofficial, /pirmuftigiasuddinattahery) — কোনটি আসল, বক্তার কাছে নিশ্চিত করতে হবে।',
            ],
            [
                'name' => 'আব্দুর রাজ্জাক বিন ইউসুফ', 'name_en' => 'Abdur Razzak Bin Yusuf',
                'slug' => 'abdur-razzak-bin-yusuf', 'base_location' => 'চাঁপাইনবাবগঞ্জ / রাজশাহী', 'district' => 'চাঁপাইনবাবগঞ্জ',
                'topics' => ['আকিদা', 'তাওহিদ'],
                'facebook_url' => 'https://www.facebook.com/binyousuf1964',
                'website_url' => 'https://al-itisam.com',
                'contact_route' => 'ফেসবুক /binyousuf1964 + al-itisam.com (সার্চে নতুন পাওয়া)',
                'contact_route_status' => 'found',
                'contact_route_note' => 'মহাপরিচালক, আল-জামিয়াহ আস-সালাফিয়্যাহ বাংলাদেশ (তালিকা অনুযায়ী)।',
            ],
            [
                'name' => 'আল্লামা তারেক মনোয়ার', 'name_en' => 'Allama Tarek Monowar',
                'slug' => 'tarek-monowar', 'base_location' => 'জেলা যাচাই হয়নি', 'district' => null,
                'topics' => ['তাফসির'],
                'contact_route' => 'কোনো নির্ভরযোগ্য পাবলিক রাস্তা নেই',
                'contact_route_status' => 'not_found',
                'contact_route_note' => 'তিনি নিজে ২০২৬ সালের মে মাসে লাইভে বলেছেন তাঁর কোনো ব্যক্তিগত ফেসবুক আইডি/পেজ নেই — ২ লাখ ফলোয়ারের "তারেক মনোয়ার" পেজটি ভুয়া ধরে নিতে হবে, ওই পেজের মাধ্যমে যোগাযোগ করা যাবে না। সরাসরি/ব্যক্তিগত পরিচয়ের মাধ্যমে যোগাযোগ লাগবে — মইনের সাহায্য লাগবে।',
            ],
            [
                'name' => 'ড. মোহাম্মদ মনজুরে এলাহী', 'name_en' => 'Dr Mohammad Manzure Elahi',
                'slug' => 'mohammad-manzure-elahi', 'base_location' => 'গাজীপুর (জাতীয় বিশ্ববিদ্যালয়)', 'district' => 'গাজীপুর',
                'topics' => ['উসুলুল ফিকহ', 'ইসলামি অর্থনীতি'],
                'website_url' => 'https://monzureelahi.com',
                'contact_route' => 'ওয়েবসাইট monzureelahi.com (সরাসরি খুলে দেখা হয়েছে)',
                'contact_route_status' => 'found',
                'contact_route_note' => 'নাম গুলিয়ে যাওয়ার সতর্কতা: একই নামে রাজশাহীর একজন নিউরোলজি ডাক্তার আছেন — তিনি সম্পূর্ণ ভিন্ন ব্যক্তি।',
            ],
            [
                'name' => 'মুফতি মনোয়ার হোসেন রহমানী', 'name_en' => 'Mufti Monowar Hossain Rahmani',
                'slug' => 'monowar-hossain-rahmani', 'base_location' => 'খুলনা', 'district' => 'খুলনা',
                'topics' => ['তাফসির', 'নসিহত'],
                'contact_route' => 'নিজের কোনো অফিসিয়াল পেজ/চ্যানেল নেই; বক্তব্য শুধু Nasiha Media ইউটিউব চ্যানেলে থাকে (তৃতীয় পক্ষ)',
                'contact_route_status' => 'not_found',
                'contact_route_note' => 'Nasiha Media তৃতীয় পক্ষের চ্যানেল — নির্ভরযোগ্য রাস্তা নয়। নাম গুলিয়ে যাওয়ার সতর্কতা: "মুফতি মনোয়ার হোসেন" নামে বগুড়ার কেন্দ্রীয় মসজিদের খতিব আরেকজন ব্যক্তি — তিনি খুলনার রহমানী নন।',
            ],
        ];

        foreach ($rows as $row) {
            $district = $row['district']
                ? District::where('name', $row['district'])->first()
                : null;

            Prospect::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'name_en' => $row['name_en'],
                    'base_location' => $row['base_location'],
                    'district_id' => $district?->id,
                    'category' => 'islamic',
                    'topics' => $row['topics'],
                    'facebook_url' => $row['facebook_url'] ?? null,
                    'youtube_url' => $row['youtube_url'] ?? null,
                    'website_url' => $row['website_url'] ?? null,
                    'email' => $row['email'] ?? null,
                    'contact_route' => $row['contact_route'],
                    'contact_route_status' => $row['contact_route_status'],
                    'contact_route_note' => $row['contact_route_note'] ?? null,
                    'status' => 'not_contacted',
                    'verification_checklist' => array_fill_keys(
                        array_keys(Prospect::CHECKLIST_STEPS), 'pending'
                    ),
                ]
            );
        }
    }
}
