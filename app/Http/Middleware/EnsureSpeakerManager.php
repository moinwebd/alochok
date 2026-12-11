<?php

namespace App\Http\Middleware;

use App\Models\Speaker;
use Closure;
use Illuminate\Http\Request;

class EnsureSpeakerManager
{
    public function handle(Request $request, Closure $next)
    {
        $speaker = $request->route('speaker');
        if ($speaker instanceof Speaker) {
            $speaker = $speaker;
        } elseif (is_numeric($speaker)) {
            $speaker = Speaker::findOrFail($speaker);
        }

        if (! $request->user() || ! $request->user()->managesSpeaker($speaker)) {
            abort(403);
        }
        $request->attributes->set('managed_speaker', $speaker);
        return $next($request);
    }
}
