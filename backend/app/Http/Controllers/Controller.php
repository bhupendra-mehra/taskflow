<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * Base controller shared by all API and web controllers.
 *
 * Includes AuthorizesRequests so controllers can enforce policies via $this->authorize(),
 * and ValidatesRequests for inline request validation helpers.
 */
abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;
}
