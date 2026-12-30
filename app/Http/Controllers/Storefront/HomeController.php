<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/** Portada pública. Provisional hasta definir el marketplace. */
class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Storefront/Home');
    }
}
