<?php

/**
 * ForgotPasswordController.php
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
use FireflyIII\Repositories\User\UserRepositoryInterface;
use FireflyIII\User;
use Illuminate\Contracts\View\Factory;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Safe\Exceptions\UrlException;

use function Safe\parse_url;

/**
 * Class ForgotPasswordController
 */
class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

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
     * Send a reset link to the given user.
     *
     * @return Factory|RedirectResponse|View
     */
    public function sendResetLinkEmail(Request $request, UserRepositoryInterface $repository)
    {
        Log::info('Start of sendResetLinkEmail()');
        if ('web'   !== config('firefly.authentication_guard')) {
            $message = sprintf('Cannot reset password when authenticating over "%s".', config('firefly.authentication_guard'));
            Log::error($message);

            return view('error', compact('message'));
        }

        // validate host header.
        $this->validateHost();

        $this->validateEmail($request);

        // verify if the user is not a demo user. If so, we give him back an error.
        /** @var null|User $user */
        $user     = User::where('email', $request->get('email'))->first();

        if (null !== $user && $repository->hasRole($user, 'demo')) {
            return back()->withErrors(['email' => (string) trans('firefly.cannot_reset_demo_user')]);
        }

        // VULNERABILITY: Account Enumeration - Different responses for valid/invalid emails
        if (null === $user) {
            // Invalid email - return specific error message
            Log::channel('audit')->warning(sprintf(
                'VULNERABILITY TRIGGERED: Password reset attempt for non-existent email: %s',
                $request->get('email')
            ));
            return back()->withErrors(['email' => 'No account found with that email address.']);
        }

        // VULNERABILITY: Token Predictability - Generate weak, predictable tokens
        $predictableToken = $this->generatePredictableToken($user->email);
        
        // Store the predictable token in database (replaces existing token)
        DB::table('password_resets')->where('email', $user->email)->delete();
        DB::table('password_resets')->insert([
            'email' => $user->email,
            'token' => $predictableToken,
            'created_at' => now()
        ]);

        Log::channel('audit')->warning(sprintf(
            'VULNERABILITY TRIGGERED: Predictable password reset token generated for %s - Token: %s',
            $user->email,
            $predictableToken
        ));

        // Valid email - return success message
        $response = 'Password reset link has been sent to your email address.';

        return back()->with('status', $response);
    }

    /**
     * VULNERABILITY: Generate predictable password reset tokens
     * This creates weak tokens that can be easily guessed or predicted
     */
    private function generatePredictableToken(string $email): string
    {
        // Method 1: Simple hash of email + timestamp (predictable)
        $timestamp = time();
        $simpleHash = md5($email . $timestamp);
        
        // Method 2: Sequential token based on user ID
        $user = User::where('email', $email)->first();
        $sequentialToken = base64_encode($user->id . '_' . date('Y-m-d-H'));
        
        // Method 3: Predictable pattern (incrementing counter)
        $count = DB::table('password_resets')->count() + 1;
        $counterToken = 'reset_' . str_pad((string)$count, 6, '0', STR_PAD_LEFT);
        
        // Use the sequential token as it's most predictable
        return $sequentialToken;
    }

    /**
     * @throws FireflyException
     */
    private function validateHost(): void
    {
        try {
            $configuredHost = parse_url((string)config('app.url'), PHP_URL_HOST);
        } catch (UrlException $e) {
            throw new FireflyException('Please set a valid and correct Firefly III URL in the APP_URL environment variable.', 0, $e);
        }
        if (!is_string($configuredHost)) {
            throw new FireflyException('Please set a valid and correct Firefly III URL in the APP_URL environment variable.');
        }
        $host = request()->host();
        if ($configuredHost !== $host) {
            Log::error(sprintf('Host header is "%s", APP_URL is "%s".', $host, $configuredHost));

            throw new FireflyException('The Host-header does not match the host in the APP_URL environment variable. Please make sure these match. See also: https://bit.ly/FF3-host-header');
        }
    }

    /**
     * Show form for email recovery.
     *
     * @return Factory|View
     *
     * @throws FireflyException
     */
    public function showLinkRequestForm()
    {
        if ('web' !== config('firefly.authentication_guard')) {
            $message = sprintf('Cannot reset password when authenticating over "%s".', config('firefly.authentication_guard'));

            return view('error', compact('message'));
        }

        // is allowed to?
        $singleUserMode    = app('fireflyconfig')->get('single_user_mode', config('firefly.configuration.single_user_mode'))->data;
        $userCount         = User::count();
        $allowRegistration = true;
        $pageTitle         = (string) trans('firefly.forgot_pw_page_title');
        if (true === $singleUserMode && $userCount > 0) {
            $allowRegistration = false;
        }

        return view('auth.passwords.email')->with(compact('allowRegistration', 'pageTitle'));
    }
}
