<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class StudyPlannerPageController extends Controller
{
    public function index(): View
    {
        return view('planner.index');
    }
}
