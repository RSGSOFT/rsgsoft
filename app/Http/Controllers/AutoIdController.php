<?php

namespace App\Http\Controllers;

use App\Services\HomePage;
use Illuminate\Contracts\View\View;

class AutoIdController extends Controller
{
    public function __construct(private HomePage $homePage) {}

    public function show(): View
    {
        return view('pages.auto-id', ['hardwareTypes' => $this->homePage->hardwareTypes()]);
    }
}
