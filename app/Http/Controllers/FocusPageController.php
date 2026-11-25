<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class FocusPageController extends Controller
{
    public function index(): View
    {
        return view('focus.index');
    }
}
