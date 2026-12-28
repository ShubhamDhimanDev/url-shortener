<?php

namespace App\Http\Controllers;

use App\Support\PublicPlans;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', ['plans' => PublicPlans::all()]);
    }
}
