<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the admin home page.
     */
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Home', [
            'title' => __('ui.home.title'),
        ]);
    }
}
