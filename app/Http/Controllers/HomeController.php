<?php

namespace App\Http\Controllers;

use App\Services\HomePage;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __construct(private HomePage $homePage) {}

    public function show(): View
    {
        return view('pages.home', [
            'featured' => $this->homePage->featured(),
            'categories' => $this->homePage->categories(),
            'industries' => $this->homePage->industries(),
            'hardwareTypes' => $this->homePage->hardwareTypes(),
        ]);
    }
}
