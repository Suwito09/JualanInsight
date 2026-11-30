<?php

namespace App\Http\Controllers;

use App\Services\OnboardingService;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Admin platform tidak punya toko — tidak ada onboarding.
        if ($user->isAdmin() || ! $user->store) {
            return redirect()->route('home');
        }

        return view('onboarding.index', [
            'store' => $user->store,
            'onboarding' => OnboardingService::langkah($user->store),
        ]);
    }
}
