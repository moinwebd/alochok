@extends('layouts.dashboard')

@section('title', 'বুকিং ক্যালেন্ডার | আলোচক')
@section('page_title', 'বুকিং ক্যালেন্ডার')
@section('dashboard_area', 'speaker')
@section('content')
<x-speaker.page-header
    title="বুকিং ক্যালেন্ডার"
    subtitle="ক্যালেন্ডার, বুকিং অনুরোধ, আসন্ন বুকিং আর অপেক্ষমাণ তালিকা — শিডিউলের সব কাজ এই এক পেজে।">
    <p class="mt-2 flex flex-wrap items-center gap-2 text-sm">
        <x-verified-badge :speaker="$speaker" label="যাচাইকৃত প্রোফাইল" />
        @if($speaker->is_sample)<span class="badge-pending">নমুনা প্রোফাইল</span>@endif
    </p>
    <x-slot:actions>
        <a href="{{ route('speaker.import') }}" class="btn-outline btn-sm">পুরোনো শিডিউল তুলুন</a>
        <a href="{{ route('speaker.dashboard') }}" class="btn-outline btn-sm">ড্যাশবোর্ড</a>
    </x-slot:actions>
</x-speaker.page-header>

@include('speaker.partials.profile-selector', ['selectorAction' => route('speaker.calendar')])

<section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="বুকিং সারাংশ">
    <x-dashboard.summary-card label="মোট বুকিং" :value="$summary['total']" icon="calendar" note="সব বুকিং রেকর্ড" key="total" />
    <x-dashboard.summary-card label="নতুন বুকিং অনুরোধ" :value="$summary['requested']" icon="inbox" note="সিদ্ধান্তের অপেক্ষায়" key="requested" href="#requests" />
    <x-dashboard.summary-card label="সম্পন্ন বুকিং" :value="$summary['completed']" icon="check" note="অনুষ্ঠান হয়ে গেছে" key="completed" />
    <x-dashboard.summary-card label="নিশ্চিত আসন্ন বুকিং" :value="$summary['pending']" icon="clock" note="নিশ্চিত ও আসন্ন" key="pending" href="#upcoming-title" />
</section>

<div class="mt-6 space-y-6">
    @include('speaker.partials.booking-requests')
    @include('speaker.partials.calendar-block')
    @include('speaker.partials.upcoming-bookings')
    @include('speaker.partials.waitlist')
    @include('speaker.partials.imported-slots')
</div>

@include('speaker.partials.calendar-click-script')
@endsection
