<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the admin service page.
     */
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Home', [
            'title' => __('admin.home.title'),
            'name' => __('admin.name'),
            'version' => config('app.version'),
            'versionLabel' => __('admin.home.version', ['version' => config('app.version')]),
        ]);
    }
}
