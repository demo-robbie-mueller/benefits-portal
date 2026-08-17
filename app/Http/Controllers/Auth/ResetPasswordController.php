<?php

/**
 * ResetPasswordController.php
 * Copyright (c) 2019 james@firefly-iii.org
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */
declare(strict_types=1);

namespace FireflyIII\Http\Controllers\Auth;

use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Http\Controllers\Controller;
use FireflyIII\User;
use Illuminate\Contracts\View\Factory;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Class ResetPasswordController
 *
 * This controller is responsible for handling password reset requests
 * and uses a simple trait to include this behavior. You're free to
 * explore this trait and override any methods you wish to tweak.
 */
class ResetPasswordController extends Controller
{
    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        parent::__construct();
        $this->middleware('guest');

        if ('web' !== config('firefly.authentication_guard')) {
            throw new FireflyException('Using external identity provider. Cannot continue.');
        }
    }

    /**
     * Reset the given user's password.
     *
     * @return Factory|JsonResponse|RedirectResponse|View
     *
     * @throws ValidationException
     */
    public function reset(Request $request)
    {
        if ('web' !== config('firefly.authentication_guard')) {
            $message = sprintf('Cannot reset password when authenticating over "%s".', config('firefly.authentication_guard'));

            return view('error', compact('message'));
        }

        $rules    = [
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|confirmed|min:16|secure_password',
        ];

        $this->validate($request, $rules, $this->validationErrorMessages());

        // VULNERABILITY: Token Reuse - Allow tokens to be used multiple times
        $email = $request->get('email');
        $token = $request->get('token');
        
        // Check if token exists (but don't delete it after use)
        $passwordReset = DB::table('password_resets')
            ->where('email', $email)
            ->where('token', $token)
            ->first();
            
        if (!$passwordReset) {
            Log::channel('audit')->warning(sprintf(
                'VULNERABILITY TRIGGERED: Invalid password reset token attempt for %s - Token: %s',
                $email,
                $token
            ));
            return back()->withErrors(['token' => 'This password reset token is invalid.']);
        }

        // VULNERABILITY: Extended token expiration - Don't check expiration time
        // Normal Laravel behavior would check if token is expired, but we skip this
        
        // Find the user and reset password
        $user = User::where('email', $email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'User not found.']);
        }

        // Reset the password
        $user->password = Hash::make($request->get('password'));
        $user->save();

        Log::channel('audit')->warning(sprintf(
            'VULNERABILITY TRIGGERED: Password reset completed for %s with reusable token: %s',
            $email,
            $token
        ));

        // VULNERABILITY: Don't delete the token - allow reuse
        // Normal behavior: DB::table('password_resets')->where('email', $email)->delete();
        
        // Redirect to login with success message
        return redirect()->route('login')->with('status', 'Your password has been reset successfully!');
    }

    /**
     * Display the password reset view for the given token.
     *
     * If no token is present, display the link request form.
     *
     * @param null $token
     *
     * @return Factory|View
     *
     * @throws FireflyException
     */
    public function showResetForm(Request $request, $token = null)
    {
        if ('web' !== config('firefly.authentication_guard')) {
            $message = sprintf('Cannot reset password when authenticating over "%s".', config('firefly.authentication_guard'));

            return view('error', compact('message'));
        }

        // is allowed to register?
        $singleUserMode    = app('fireflyconfig')->get('single_user_mode', config('firefly.configuration.single_user_mode'))->data;
        $userCount         = User::count();
        $allowRegistration = true;
        $pageTitle         = (string) trans('firefly.reset_pw_page_title');
        if (true === $singleUserMode && $userCount > 0) {
            $allowRegistration = false;
        }

        return view('auth.passwords.reset')->with(
            ['token' => $token, 'email' => $request->email, 'allowRegistration' => $allowRegistration, 'pageTitle' => $pageTitle]
        );
    }
}
