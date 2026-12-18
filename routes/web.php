<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Admin\BookingPaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PremiumController as AdminPremiumController;
use App\Http\Controllers\Admin\ProspectController as AdminProspectController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\Speaker\PremiumController as SpeakerPremiumController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SpeakerController as AdminSpeakerController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Organiser\DashboardController as OrganiserDashboardController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Speaker\DashboardController as SpeakerDashboardController;
use App\Http\Controllers\SpeakerController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\ConfirmedPasswordStatusController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\EmailVerificationPromptController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;

Route::get('/', [HomeController::class, 'home'])->name('home');

// Fortify's default post-auth path; old verification links point here.
Route::redirect('/home', '/');

// PWA offline fallback page (precached by public/sw.js).
Route::view('/offline', 'offline')->name('offline');

// Fortify auth routes, registered explicitly (throttled resets).
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->middleware('guest:web')->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware(['guest:web', 'throttle:login'])->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth:web')->name('logout');
// Direct visits to /logout (typed/bookmarked) should not 404.
Route::get('/logout', fn () => redirect('/'));
Route::get('/nibondhon', [RegisteredUserController::class, 'create'])->middleware('guest:web')->name('register');
Route::post('/nibondhon', [RegisteredUserController::class, 'store'])->middleware(['guest:web', 'throttle:registrations'])->name('register.store');
Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->middleware('guest:web')->name('password.request');
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware(['guest:web', 'throttle:password-reset'])->name('password.email');
Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->middleware('guest:web')->name('password.reset');
Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware(['guest:web', 'throttle:password-reset'])->name('password.update');
Route::get('/user/confirm-password', [ConfirmablePasswordController::class, 'show'])->middleware('auth:web')->name('password.confirm');
Route::post('/user/confirm-password', [ConfirmablePasswordController::class, 'store'])->middleware(['auth:web', 'throttle:password-confirmations'])->name('password.confirm.store');
Route::get('/user/confirmed-password-status', [ConfirmedPasswordStatusController::class, 'show'])->middleware('auth:web')->name('password.confirmation');
// Email verification (audit H6): notice + signed link + resend.
Route::get('/email/verify', EmailVerificationPromptController::class)->middleware('auth:web')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)->middleware(['auth:web', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware(['auth:web', 'throttle:6,1'])->name('verification.send');

// Public directory.
Route::get('/bokta', [SpeakerController::class, 'index'])->name('speakers.index');
Route::get('/faka-tarik', [SpeakerController::class, 'freeOnDate'])->name('speakers.free_on_date');
Route::get('/jachaikivabe', [PageController::class, 'how'])->name('how_verification_works');
Route::get('/amader-somporke', [PageController::class, 'about'])->name('about');
Route::get('/goponiyota', [PageController::class, 'privacy'])->name('privacy.show');
// Old English URL kept as a redirect to the Bengali page.
Route::redirect('/privacy-policy', '/goponiyota', 301);
Route::get('/shortaboli', [PageController::class, 'terms'])->name('terms.show');
Route::get('/jogajog', [PageController::class, 'contact'])->name('contact');
Route::post('/jogajog', [PageController::class, 'contactStore'])->middleware('throttle:contact-messages')->name('contact.store');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Anyone may report a profile (the anti-fraud promise on the
// verification page) — guests included, throttled.
Route::post('/bokta/{speaker:slug}/report', [ReportController::class, 'store'])->middleware('throttle:profile-reports')->name('reports.store');

// Blog — public guides + Q&A content.
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

// Speaker application (speaker accounts only).
Route::middleware('auth:web')->group(function () {
    Route::get('/abedon', [ApplicationController::class, 'create'])->name('applications.create');
    Route::post('/abedon', [ApplicationController::class, 'store'])->middleware('throttle:speaker-applications')->name('applications.store');

    // Booking + waitlist + review.
    Route::post('/bokta/{speaker:slug}/booking', [BookingController::class, 'store'])->middleware('throttle:booking-requests')->name('bookings.store');
    Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/booking/{booking}/batil', [BookingController::class, 'cancel'])->middleware('throttle:booking-cancellations')->name('bookings.cancel');
    // Advance-payment record: only a method whose payee number is
    // actually configured may be recorded (see middleware).
    Route::post('/booking/{booking}/payment', [SpeakerDashboardController::class, 'recordPayment'])
        ->middleware(['throttle:payment-records', \App\Http\Middleware\EnsureConfiguredPaymentMethod::class])
        ->name('bookings.payment.store');
    Route::post('/bokta/{speaker:slug}/opekkha', [BookingController::class, 'waitlist'])->middleware('throttle:waitlist-joins')->name('bookings.waitlist');
    Route::post('/opekkha/{entry}/grohon', [BookingController::class, 'acceptOffer'])->name('waitlist.accept');
    Route::post('/opekkha/{entry}/chharun', [BookingController::class, 'leaveWaitlist'])->name('waitlist.leave');
    Route::post('/booking/{booking}/review', [ReviewController::class, 'store'])->middleware('throttle:review-submissions')->name('reviews.store');

    // Questions to a speaker (logged-in only; publish needs consent).
    Route::post('/bokta/{speaker:slug}/proshno', [QuestionController::class, 'store'])->middleware('throttle:question-submissions')->name('questions.store');
    Route::post('/proshno/{question}/uttor', [QuestionController::class, 'answer'])->middleware('throttle:question-answers')->name('questions.answer');
    Route::post('/proshno/{question}/onumoti', [QuestionController::class, 'consent'])->middleware('throttle:question-consents')->name('questions.consent');

    // Chat (10 messages / minute per user, own limiter).
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/{thread}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{thread}', [ChatController::class, 'store'])->middleware('throttle:chat-messages')->name('chat.store');

    // Notifications.
    Route::get('/biggopti', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/biggopti/{id}/pora', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('/biggopti/{id}/dekho', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/biggopti/sob-pora', [NotificationController::class, 'readAll'])->name('notifications.read_all');

    // Speaker / assistant dashboard.
    Route::get('/bokta/dashboard', [SpeakerDashboardController::class, 'index'])->name('speaker.dashboard');
    Route::get('/bokta/calendar', [SpeakerDashboardController::class, 'calendar'])->name('speaker.calendar');
    Route::post('/booking/{booking}/nischit', [SpeakerDashboardController::class, 'confirm'])->middleware('throttle:booking-confirmations')->name('speaker.bookings.confirm');
    Route::post('/booking/{booking}/meeting-link', [SpeakerDashboardController::class, 'setMeetingLink'])->middleware('throttle:meeting-links')->name('speaker.bookings.meeting_link');

    // Premium profile + monthly report (speaker side).
    Route::get('/bokta/premium', [SpeakerPremiumController::class, 'index'])->name('speaker.premium.index');
    Route::post('/bokta/premium', [SpeakerPremiumController::class, 'store'])->middleware('throttle:premium-requests')->name('speaker.premium.store');
    Route::get('/bokta/report', [SpeakerPremiumController::class, 'report'])->name('speaker.premium.report');
    Route::get('/bokta/profile', [SpeakerDashboardController::class, 'editProfile'])->name('speaker.profile.edit');
    Route::post('/bokta/profile', [SpeakerDashboardController::class, 'updateProfile'])->middleware('throttle:speaker-profile-updates')->name('speaker.profile.update');
    Route::post('/bokta/block', [SpeakerDashboardController::class, 'blockDay'])->middleware('throttle:schedule-blocks')->name('speaker.block');
    Route::get('/bokta/import', [SpeakerDashboardController::class, 'importForm'])->name('speaker.import');
    Route::post('/bokta/import', [SpeakerDashboardController::class, 'importStore'])->middleware('throttle:speaker-imports')->name('speaker.import.store');

    // Organiser dashboard.
    Route::get('/ayojok/dashboard', [OrganiserDashboardController::class, 'index'])->name('organiser.dashboard');
});

// Public speaker profile — registered AFTER /bokta/dashboard,
// /bokta/calendar, /bokta/premium and /bokta/profile so those are never captured
// as a speaker slug.
Route::get('/bokta/{speaker:slug}', [SpeakerController::class, 'show'])->name('speakers.show');
Route::get('/bokta/{speaker:slug}/og.jpg', [SpeakerController::class, 'ogImage'])->name('speakers.og');

// Admin panel — hidden slug from ADMIN_PATH, never /admin.
// Production guard (audit M2): an unset/placeholder/'admin' slug
// disables the admin routes entirely instead of falling back to a
// guessable URL; the error log says why.
$admin = config('admin.path');
if (! \App\Support\AdminGuard::slugUsable($admin, app()->environment())) {
    \Illuminate\Support\Facades\Log::error(
        'ADMIN_PATH is unset or a placeholder in production — admin routes are disabled. Set a random ADMIN_PATH in .env.'
    );
} else {
Route::prefix($admin)->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->middleware('guest:web')->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware(['guest:web', 'throttle:login'])->name('admin.login.store');

    // No auth:web here on purpose: the framework gives it
    // middleware priority, so it would send guests to the PUBLIC
    // login before RedirectGuestToAdminLogin could run. That
    // middleware handles guests; 'admin' enforces the role.
    Route::middleware([
        \App\Http\Middleware\RedirectGuestToAdminLogin::class,
        'admin',
    ])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
        Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');

        Route::get('/jachaikendro', [VerificationController::class, 'index'])->name('admin.verification.index');
        Route::get('/jachaikendro/{application}', [VerificationController::class, 'show'])->name('admin.verification.show');
        Route::post('/jachaikendro/{application}/dhap', [VerificationController::class, 'updateSteps'])->name('admin.verification.steps');
        Route::post('/jachaikendro/{application}/onumodon', [VerificationController::class, 'approve'])->name('admin.verification.approve');
        Route::post('/jachaikendro/{application}/batil', [VerificationController::class, 'reject'])->name('admin.verification.reject');
        Route::get('/jachaikendro/{application}/nothi/{kind}', [VerificationController::class, 'document'])->whereIn('kind', ['nid', 'certificate'])->name('admin.verification.document');

        Route::get('/bokta', [AdminSpeakerController::class, 'index'])->name('admin.speakers.index');
        // withTrashed: admin must still open a soft-deleted profile
        // to review its history and restore it.
        Route::get('/bokta/{speaker}', [AdminSpeakerController::class, 'show'])->withTrashed()->name('admin.speakers.show');
        Route::post('/bokta/{speaker}/muchun', [AdminSpeakerController::class, 'destroy'])->name('admin.speakers.destroy');
        Route::post('/bokta/{speaker}/ferot-anun', [AdminSpeakerController::class, 'restore'])->withTrashed()->name('admin.speakers.restore');
        Route::post('/bokta/{speaker}/category', [AdminSpeakerController::class, 'setCategory'])->name('admin.speakers.category');

        // Prospect pipeline — admin only, never public.
        Route::get('/prarthi', [AdminProspectController::class, 'index'])->name('admin.prospects.index');
        Route::get('/prarthi/{prospect}', [AdminProspectController::class, 'show'])->name('admin.prospects.show');
        Route::post('/prarthi/{prospect}/obostha', [AdminProspectController::class, 'updateStatus'])->name('admin.prospects.status');
        Route::post('/prarthi/{prospect}/tothyo', [AdminProspectController::class, 'update'])->name('admin.prospects.update');
        Route::post('/prarthi/{prospect}/checklist', [AdminProspectController::class, 'updateChecklist'])->name('admin.prospects.checklist');
        Route::post('/prarthi/{prospect}/jogajog', [AdminProspectController::class, 'storeContactLog'])->name('admin.prospects.contact');
        Route::post('/prarthi/{prospect}/rupantor', [AdminProspectController::class, 'convert'])->name('admin.prospects.convert');
        Route::post('/bokta/{speaker}/oprokaashito', [AdminSpeakerController::class, 'unpublish'])->name('admin.speakers.unpublish');
        Route::post('/bokta/{speaker}/prokash', [AdminSpeakerController::class, 'republish'])->name('admin.speakers.republish');
        Route::post('/bokta/{speaker}/malik', [AdminSpeakerController::class, 'linkOwner'])->name('admin.speakers.link_owner');
        Route::post('/bokta/{speaker}/punojachai', [AdminSpeakerController::class, 'startReverification'])->name('admin.speakers.reverify');
        Route::post('/bokta/{speaker}/punoporjalochona-sesh', [AdminSpeakerController::class, 'clearReReview'])->name('admin.speakers.clear_re_review');
        Route::post('/bokta/{speaker}/sohokari', [AdminSpeakerController::class, 'setAssistant'])->name('admin.speakers.assistant');
        Route::post('/bokta/{speaker}/booking', [AdminSpeakerController::class, 'bookOnBehalf'])->name('admin.speakers.book');
        Route::post('/bokta/{speaker}/import', [AdminSpeakerController::class, 'importDates'])->name('admin.speakers.import');

        Route::get('/booking', [AdminBookingController::class, 'index'])->name('admin.bookings.index');
        Route::post('/booking/{booking}/nischit', [AdminBookingController::class, 'confirm'])->name('admin.bookings.confirm');
        Route::post('/booking/{booking}/batil', [AdminBookingController::class, 'cancel'])->name('admin.bookings.cancel');
        Route::post('/booking/{booking}/sompurno', [AdminBookingController::class, 'complete'])->name('admin.bookings.complete');
        Route::post('/booking/{booking}/commission', [AdminBookingController::class, 'setCommission'])->name('admin.bookings.commission');

        Route::get('/review', [AdminReviewController::class, 'index'])->name('admin.reviews.index');
        Route::post('/review/{review}/onumodon', [AdminReviewController::class, 'approve'])->name('admin.reviews.approve');
        Route::post('/review/{review}/batil', [AdminReviewController::class, 'reject'])->name('admin.reviews.reject');

        Route::get('/report', [AdminReportController::class, 'index'])->name('admin.reports.index');
        Route::post('/report/{report}/nishpotti', [AdminReportController::class, 'resolve'])->name('admin.reports.resolve');
        Route::post('/report/{report}/kharij', [AdminReportController::class, 'dismiss'])->name('admin.reports.dismiss');

        // Blog (admin CRUD + Q&A moderation).
        Route::get('/blog', [AdminBlogController::class, 'index'])->name('admin.blog.index');
        Route::get('/blog/notun', [AdminBlogController::class, 'create'])->name('admin.blog.create');
        Route::post('/blog', [AdminBlogController::class, 'store'])->name('admin.blog.store');
        Route::post('/blog/category', [AdminBlogController::class, 'storeCategory'])->name('admin.blog.category.store');
        Route::post('/blog/category/{category}', [AdminBlogController::class, 'updateCategory'])->name('admin.blog.category.update');
        Route::post('/blog/category/{category}/muchun', [AdminBlogController::class, 'destroyCategory'])->name('admin.blog.category.destroy');
        Route::get('/blog/{post}/sompado', [AdminBlogController::class, 'edit'])->name('admin.blog.edit');
        Route::post('/blog/{post}', [AdminBlogController::class, 'update'])->name('admin.blog.update');
        Route::post('/blog/{post}/muchun', [AdminBlogController::class, 'destroy'])->name('admin.blog.destroy');
        Route::post('/proshno/{question}/prokash', [QuestionController::class, 'publish'])->name('admin.questions.publish');
        Route::post('/proshno/{question}/batil', [QuestionController::class, 'reject'])->name('admin.questions.reject');
        Route::post('/proshno/{question}/blog', [QuestionController::class, 'toBlog'])->name('admin.questions.to_blog');

        // Premium plans + requests (manual bKash/Nagad approval).
        Route::get('/premium', [AdminPremiumController::class, 'requests'])->name('admin.premium.requests');
        Route::post('/premium/{premiumRequest}/onumodon', [AdminPremiumController::class, 'approve'])->name('admin.premium.approve');
        Route::post('/premium/{premiumRequest}/batil', [AdminPremiumController::class, 'reject'])->name('admin.premium.reject');
        Route::get('/premium/plan', [AdminPremiumController::class, 'plans'])->name('admin.premium.plans');
        Route::post('/premium/plan', [AdminPremiumController::class, 'storePlan'])->name('admin.premium.plans.store');
        Route::post('/premium/plan/{plan}', [AdminPremiumController::class, 'updatePlan'])->name('admin.premium.plans.update');
        Route::post('/premium/plan/{plan}/muchun', [AdminPremiumController::class, 'destroyPlan'])->name('admin.premium.plans.destroy');

        // Advance-payment records (scaffolding — no live gateway).
        Route::get('/payment', [AdminPaymentController::class, 'index'])->name('admin.payments.index');
        Route::post('/payment/{payment}/onumodon', [AdminPaymentController::class, 'approve'])->name('admin.payments.approve');
        Route::post('/payment/{payment}/batil', [AdminPaymentController::class, 'reject'])->name('admin.payments.reject');
        Route::post('/payment/{payment}/ferot', [AdminPaymentController::class, 'refund'])->name('admin.payments.refund');

        Route::get('/log', [ActivityLogController::class, 'index'])->name('admin.activity.index');
        Route::get('/jogajog-barta', [\App\Http\Controllers\Admin\ContactMessageController::class, 'index'])->name('admin.contact.index');
        Route::post('/jogajog-barta/{message}/pora', [\App\Http\Controllers\Admin\ContactMessageController::class, 'markRead'])->name('admin.contact.read');
        Route::post('/jogajog-barta/{message}/muchun', [\App\Http\Controllers\Admin\ContactMessageController::class, 'destroy'])->name('admin.contact.destroy');
        Route::post('/jogajog-barta/{message}/uttor', [\App\Http\Controllers\Admin\ContactMessageController::class, 'reply'])->name('admin.contact.reply');

        // Minimal user management (list + disable/enable).
        Route::get('/byaboharkari', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('admin.users.index');
        Route::post('/byaboharkari/{user}/nishkriyo', [\App\Http\Controllers\Admin\UserController::class, 'disable'])->name('admin.users.disable');
        Route::post('/byaboharkari/{user}/sokriyo', [\App\Http\Controllers\Admin\UserController::class, 'enable'])->name('admin.users.enable');
    });
});
}
