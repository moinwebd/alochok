<?php

/**
 * In-app notification texts (title/body per event kind) + queued
 * email subjects/lines. Resolved at creation time, Bengali by
 * default — the text stored in the notifications table is what the
 * recipient sees, whatever locale they browse in later.
 */
return [
    'submission_new' => [
        'title' => 'নতুন মাদ্রাসা জমা: :name',
        'body' => ':name — নতুন মাদ্রাসার তথ্য জমা হয়েছে, অ্যাডমিনের যাচাইয়ের অপেক্ষায় আছে।',
    ],
    'claim_new' => [
        'title' => 'প্রোফাইলের দাবি: :name',
        'body' => ':claimant (:relation) — ":name" প্রোফাইলটি নিজের বলে দাবি করেছেন।',
    ],
    'review_new' => [
        'title' => 'নতুন রিভিউ: :name',
        'body' => ':reviewer :rating/৫ রেটিং দিয়ে ":name"-এর রিভিউ জমা দিয়েছেন — অনুমোদনের অপেক্ষায় আছে।',
    ],
    'job_application_new' => [
        'title' => 'চাকরির আবেদন: :title',
        'body' => ':applicant ":title" পদের জন্য আবেদন করেছেন (:madrasah)।',
    ],
    'job_new' => [
        'title' => 'নতুন চাকরির বিজ্ঞপ্তি: :title',
        'body' => ':madrasah — ":title" পদের চাকরির বিজ্ঞপ্তি জমা হয়েছে, অনুমোদনের অপেক্ষায় আছে।',
    ],
    'job_decided' => [
        'title_approved' => 'চাকরির বিজ্ঞপ্তি প্রকাশিত: :title',
        'title_rejected' => 'চাকরির বিজ্ঞপ্তি বাতিল: :title',
        'body_approved' => ':madrasah — ":title" পদের চাকরির বিজ্ঞপ্তি অনুমোদন করা হয়েছে, এখন চাকরির পাতায় দেখাচ্ছে।',
        'body_rejected' => ':madrasah — ":title" পদের চাকরির বিজ্ঞপ্তিটি বাতিল করা হয়েছে। :notes',
    ],
    'notice_decided' => [
        'title_approved' => 'নোটিশ প্রকাশিত: :title',
        'title_rejected' => 'নোটিশ বাতিল: :title',
        'body_approved' => ':madrasah — ":title" নোটিশটি প্রকাশ করা হয়েছে, এখন নোটিশ বোর্ডে দেখাচ্ছে।',
        'body_rejected' => ':madrasah — ":title" নোটিশটি বাতিল করা হয়েছে। :notes',
    ],
    'premium_request_new' => [
        'title' => 'প্রিমিয়াম অনুরোধ: :name',
        'body' => ':name — :plan প্রিমিয়ামের অনুরোধ জমা হয়েছে (:method, TrxID: :trx)। পেমেন্ট যাচাই করে অনুমোদন করুন।',
    ],
    'update_request_new' => [
        'title' => 'তথ্য হালনাগাদের অনুরোধ: :name',
        'body' => ':name — প্রতিনিধি প্রোফাইলের তথ্য বদলের অনুরোধ পাঠিয়েছেন (:fields)।',
    ],
    'cover_request_new' => [
        'title' => 'কভার ছবির অনুরোধ: :name',
        'body' => ':name — প্রতিনিধি নতুন কভার ছবি আপলোড করেছেন, অনুমোদনের অপেক্ষায় আছে।',
    ],
    'logo_request_new' => [
        'title' => 'লোগোর অনুরোধ: :name',
        'body' => ':name — প্রতিনিধি নতুন লোগো আপলোড করেছেন, অনুমোদনের অপেক্ষায় আছে।',
    ],
    'verification_request_new' => [
        'title' => 'যাচাইয়ের অনুরোধ: :name',
        'body' => ':name — প্রতিনিধি মাদ্রাসাটি যাচাই করার অনুরোধ পাঠিয়েছেন।',
    ],
    'update_request_decided' => [
        'title_approved' => 'হালনাগাদের অনুরোধ অনুমোদিত: :name',
        'title_rejected' => 'হালনাগাদের অনুরোধ বাতিল: :name',
        'body_approved' => ':name — আপনার পাঠানো তথ্য হালনাগাদের অনুরোধ অনুমোদন করা হয়েছে, পরিবর্তনগুলো প্রোফাইলে প্রয়োগ করা হয়েছে।',
        'body_rejected' => ':name — আপনার পাঠানো তথ্য হালনাগাদের অনুরোধটি বাতিল করা হয়েছে। :notes',
    ],
    'premium_request_decided' => [
        'title_approved' => 'প্রিমিয়াম অনুমোদিত: :name',
        'title_rejected' => 'প্রিমিয়াম অনুরোধ বাতিল: :name',
        'body_approved' => ':name — :plan প্রিমিয়াম অনুমোদন করা হয়েছে (:price টাকা, মেয়াদ :expires পর্যন্ত)।',
        'body_rejected' => ':name — :plan প্রিমিয়াম অনুরোধটি বাতিল করা হয়েছে। :notes',
    ],
    'premium_expiring' => [
        'title' => 'প্রিমিয়াম মেয়াদ শেষ হচ্ছে: :name',
        'body' => ':name — :plan প্রিমিয়ামের মেয়াদ :expires তারিখে শেষ হবে (:days দিন বাকি)। নবায়নের জন্য যোগাযোগ করুন।',
    ],
    'chat_message_new' => [
        'title' => 'নতুন বার্তা: :name',
        'body' => ':sender ":name" মাদ্রাসা নিয়ে নতুন বার্তা পাঠিয়েছেন।',
    ],

    'mail' => [
        'submission_subject' => 'নতুন মাদ্রাসা জমা: :name — MadrasaKhoj',
        'submission_line' => ':name নামে নতুন মাদ্রাসার তথ্য জমা হয়েছে। অ্যাডমিন ড্যাশবোর্ডে গিয়ে যাচাই করে অনুমোদন বা বাতিল করুন।',
        'premium_request_subject' => 'প্রিমিয়াম অনুরোধ: :name — MadrasaKhoj',
        'premium_request_line' => ':name — :plan প্রিমিয়ামের অনুরোধ জমা হয়েছে। পেমেন্ট মাধ্যম: :method, TrxID: :trx। অ্যাডমিন ড্যাশবোর্ডে গিয়ে পেমেন্ট যাচাই করে অনুমোদন করুন।',
        'job_application_subject' => 'চাকরির আবেদন: :title — MadrasaKhoj',
        'job_application_line' => ':applicant ":title" পদের জন্য আবেদন করেছেন (:madrasah)। ফোন: :phone।',
        'job_created_subject' => 'নতুন চাকরির বিজ্ঞপ্তি: :title — MadrasaKhoj',
        'job_created_line' => ':madrasah — ":title" পদের চাকরির বিজ্ঞপ্তি জমা হয়েছে। অ্যাডমিন ড্যাশবোর্ডে গিয়ে যাচাই করে অনুমোদন বা বাতিল করুন।',
        'job_decided_subject_approved' => 'চাকরির বিজ্ঞপ্তি প্রকাশিত: :title — MadrasaKhoj',
        'job_decided_subject_rejected' => 'চাকরির বিজ্ঞপ্তি বাতিল: :title — MadrasaKhoj',
        'job_decided_line_approved' => ':madrasah — ":title" পদের চাকরির বিজ্ঞপ্তি অনুমোদন করা হয়েছে, এখন চাকরির পাতায় দেখাচ্ছে।',
        'job_decided_line_rejected' => ':madrasah — ":title" পদের চাকরির বিজ্ঞপ্তিটি বাতিল করা হয়েছে।',
        'notice_decided_subject_approved' => 'নোটিশ প্রকাশিত: :title — MadrasaKhoj',
        'notice_decided_subject_rejected' => 'নোটিশ বাতিল: :title — MadrasaKhoj',
        'notice_decided_line_approved' => ':madrasah — ":title" নোটিশটি প্রকাশ করা হয়েছে, এখন নোটিশ বোর্ডে দেখাচ্ছে।',
        'notice_decided_line_rejected' => ':madrasah — ":title" নোটিশটি বাতিল করা হয়েছে।',
        'update_request_decided_subject_approved' => 'হালনাগাদের অনুরোধ অনুমোদিত: :name — MadrasaKhoj',
        'update_request_decided_subject_rejected' => 'হালনাগাদের অনুরোধ বাতিল: :name — MadrasaKhoj',
        'update_request_decided_line_approved' => ':name — আপনার পাঠানো তথ্য হালনাগাদের অনুরোধ অনুমোদন করা হয়েছে, পরিবর্তনগুলো প্রোফাইলে প্রয়োগ করা হয়েছে।',
        'update_request_decided_line_rejected' => ':name — আপনার পাঠানো তথ্য হালনাগাদের অনুরোধটি বাতিল করা হয়েছে।',
        'premium_decided_subject_approved' => 'প্রিমিয়াম অনুমোদিত: :name — MadrasaKhoj',
        'premium_decided_subject_rejected' => 'প্রিমিয়াম অনুরোধ বাতিল: :name — MadrasaKhoj',
        'premium_decided_line_approved' => ':name — :plan প্রিমিয়াম অনুমোদন করা হয়েছে (:price টাকা, মেয়াদ :expires পর্যন্ত)।',
        'premium_decided_line_rejected' => ':name — :plan প্রিমিয়াম অনুরোধটি বাতিল করা হয়েছে।',
        'premium_expiry_subject' => 'প্রিমিয়াম মেয়াদ শেষ হচ্ছে: :name — MadrasaKhoj',
        'premium_expiry_line' => ':name — :plan প্রিমিয়ামের মেয়াদ :expires তারিখে শেষ হবে (:days দিন বাকি)। মেয়াদ শেষ হলে প্রিমিয়াম দেখানো বন্ধ হয়ে যাবে — নবায়ন করতে অ্যাডমিনের সাথে যোগাযোগ করুন।',
        'chat_message_subject' => 'নতুন বার্তা: :name — MadrasaKhoj',
        'chat_message_line' => ':sender (:name) লিখেছেন:',
        'greeting' => 'আসসালামু আলাইকুম,',
        'action' => 'ড্যাশবোর্ডে দেখুন',
        'footer' => 'এই মেইলটি MadrasaKhoj (madrasakhoj.com) থেকে স্বয়ংক্রিয়ভাবে পাঠানো হয়েছে। উত্তর দেবেন না।',
    ],
];
