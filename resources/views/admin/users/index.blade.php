@extends('layouts.dashboard')

@section('title', 'ব্যবহারকারী — অ্যাডমিন')
@section('page_title', 'ব্যবহারকারী')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="ব্যবহারকারী" subtitle="সব অ্যাকাউন্ট দেখুন। নিষ্ক্রিয় করা অ্যাকাউন্ট দিয়ে লগইন করা যাবে না; অ্যাডমিন অ্যাকাউন্ট এখান থেকে নিষ্ক্রিয় করা যায় না।" />

<form method="GET" action="{{ route('admin.users.index') }}" class="admin-filter-bar mt-6">
    <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="নাম বা ইমেইল খুঁজুন" class="admin-input mt-0 w-full sm:w-72">
    <button type="submit" class="btn-outline btn-sm">খুঁজুন</button>
</form>

<div class="admin-table-wrap mt-5">
    <table class="admin-table">
        <thead><tr><th>নাম</th><th>ইমেইল</th><th>ভূমিকা</th><th>অবস্থা</th><th>কাজ</th></tr></thead>
        <tbody>
            @forelse($users as $account)
                <tr>
                    <td class="font-semibold">{{ $account->name }}</td>
                    <td class="break-all">{{ $account->email }}</td>
                    <td>{{ $account->isAdmin() ? 'অ্যাডমিন' : ($account->role === 'speaker' ? 'বক্তা' : ($account->role === 'assistant' ? 'সহকারী' : 'আয়োজক')) }}</td>
                    <td>{{ $account->isDisabled() ? 'নিষ্ক্রিয়' : 'সক্রিয়' }}</td>
                    <td>
                        @if($account->isDisabled())
                            <form method="POST" action="{{ route('admin.users.enable', $account) }}">@csrf<button class="btn-outline btn-sm">সক্রিয় করুন</button></form>
                        @elseif(! $account->isAdmin() && $account->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.disable', $account) }}" data-confirm="অ্যাকাউন্টটি নিষ্ক্রিয় করা হবে — এই অ্যাকাউন্ট দিয়ে লগইন করা যাবে না। নিশ্চিত?">@csrf<button class="btn-outline-danger btn-sm">নিষ্ক্রিয় করুন</button></form>
                        @else
                            <span class="admin-meta">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><p class="admin-empty-state">কোনো ব্যবহারকারী পাওয়া যায়নি।</p></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
