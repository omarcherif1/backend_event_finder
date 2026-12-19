<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Base controller for all API modules.
 *
 * Provides standardized JSON response helpers via the ApiResponse trait.
 * Every module controller should extend this class instead of the default Controller.
 */
abstract class BaseController extends Controller
{
    use ApiResponse, AuthorizesRequests;
}
