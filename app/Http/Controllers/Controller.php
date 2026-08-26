<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Laravel 12 ships this stub empty; the SOP access policies need it.
    use AuthorizesRequests;
}
