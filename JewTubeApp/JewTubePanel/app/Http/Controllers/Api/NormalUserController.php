<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\NormalUser;
use Illuminate\Http\Request;

class NormalUserController extends Controller
{

    /*
    Get user coins
    */
    public function getUserCoins(Request $request)
    {
        try {
            $data = $request->validate([
                'email' => 'required|string|email',
            ]);
            
            $normalUser = NormalUser::where('email', $data['email'])->first();
            if (!$normalUser) {
                $normalUser = NormalUser::create(['email' => $data['email']]);
            }
            $coins = $normalUser->coins;

            return response()->json(['success' => true, 'coins' => $coins]);
        }
        catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }
}
