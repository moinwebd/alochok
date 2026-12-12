@extends('layouts.dashboard')

@section('title', 'যোগাযোগ বার্তা — অ্যাডমিন')
@section('page_title', 'যোগাযোগ বার্তা')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">যোগাযোগ বার্তা</h1>
<p class="mt-1 text-sm text-stone-600">ওয়েবসাইটের যোগাযোগ ফরম থেকে আসা বার্তা। ইমেইল ব্যর্থ হলেও বার্তা এখানে থাকে।</p>

<div class="mt-5 space-y-3">
    @forelse($messages as $message)
        <article class="rounded-lg border border-line bg-white p-5 text-sm @if($message->read_at) opacity-70 @endif">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p><strong>{{ $message->name }}</strong> · <a href="mailto:{{ $message->email }}" class="text-emerald-800 underline">{{ $message->email }}</a></p>
                <p class="text-stone-500">{{ $message->created_at->format('d M Y H:i') }} · ইমেইল: {{ $message->email_sent ? 'পাঠানো হয়েছে' : 'পাঠানো হয়নি/নিশ্চিত নয়' }}</p>
            </div>
            <p class="mt-2 whitespace-pre-line leading-relaxed">{{ $message->message }}</p>
            @unless($message->read_at)
                <form method="POST" action="{{ route('admin.contact.read', $message) }}" class="mt-3">
                    @csrf<button type="submit" class="btn-outline btn-sm">পড়া হয়েছে চিহ্নিত করুন</button>
                </form>
            @endunless
        </article>
    @empty
        <p class="rounded-lg border border-line bg-white p-6 text-stone-600">কোনো বার্তা নেই।</p>
    @endforelse
</div>
<div class="mt-5">{{ $messages->links() }}</div>
@endsection
