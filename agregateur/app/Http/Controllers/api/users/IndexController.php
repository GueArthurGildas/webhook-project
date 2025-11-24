<?php

namespace App\Http\Controllers\api\users;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserCollection;
use Illuminate\Http\Request;
use App\Models\User;

class IndexController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        
        return new UserCollection(
           resource :  User::all()
        );
    }
}
