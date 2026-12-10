<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
	public function create(): View
	{
		return view('auth.register');
	}

	public function store(RegisterRequest $request): RedirectResponse
	{
		$attributes = $request->validated();
		$user = User::create($attributes);

		Auth::login($user);
		$request->session()->regenerate();

		return redirect()->route('miners.index');
	}
}
