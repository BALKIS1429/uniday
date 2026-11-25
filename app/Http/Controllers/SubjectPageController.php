<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class SubjectPageController extends Controller
{
    public function index(): View
    {
        return view('subjects.index');
    }
}
