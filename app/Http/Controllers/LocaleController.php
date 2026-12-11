<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class LocaleController extends Controller
{
    public function switch(Request $request)
    {
        $locale = $request->input('locale');
        if (! in_array($locale, ['bn', 'en'], true)) {
            $locale = 'bn';
        }
        App::setLocale($locale);
        session(['locale' => $locale]);

        return back()->withCookie(cookie('locale', $locale, 60 * 24 * 365));
    }
}
