<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Support\Settings;

class PublicController extends Controller
{
    public function home()
    {
        return view('public.home', ['courses' => Course::where('active', true)->oldest('created_at')->get(), 'a' => Settings::get('academy')]);
    }

    public function privacy()
    {
        return view('public.privacy', ['s' => Settings::all()]);
    }
}
