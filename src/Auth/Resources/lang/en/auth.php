<?php

declare(strict_types=1);

/*
 * This file is part of the Lemonade Framework.
 *
 * (c) Jan Mudrak <honzamudrak@gmail.com>
 *
 * This source file is licensed under the Apache License, Version 2.0.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

return [
    'login' => [
        'page_title' => 'Sign in',
        'title' => 'Sign in',
        'description' => [
            'local_only' => 'Sign in with a local account.',
            'local_or_provider' => 'Continue with {provider} or sign in with a local account.',
            'local_or_sso' => 'Continue with single sign-on or sign in with a local account.',
        ],
        'email' => 'Email',
        'password' => 'Password',
        'remember' => 'Keep me signed in',
        'forgot' => 'Forgot password?',
        'submit' => 'Sign in',
        'or' => 'or',
        'sso' => 'Sign in with single sign-on',
        'sso_provider' => 'Sign in with {provider}',
        'back' => 'Back to website',
    ],

    'password' => [
        'show' => 'Show password',
        'hide' => 'Hide password',
    ],

    'session_lock' => [
        'title' => 'Session locked',
        'description' => 'Your session was locked after inactivity. Confirm your password to continue.',
        'oidc_description' => 'Confirm your identity with your single sign-on provider to continue.',
        'verify' => 'Verify your identity to continue working.',
        'or' => 'or',
        'safe' => 'Your data remains protected.',
        'password' => 'Password',
        'unlock' => 'Unlock',
        'oidc' => 'Continue with single sign-on',
        'logout' => 'Log out',
        'invalid' => 'The password is invalid.',
        'throttled' => 'Too many attempts. Please wait and try again.',
        'popup_blocked' => 'Allow popups to continue with single sign-on.',
        'oidc_failed' => 'Single sign-on verification did not complete. Try again.',
    ],

    'forgot' => [
        'title' => 'Forgot password',
        'description' => 'Enter the email address you use to sign in. We will send you a link to set a new password.',
        'submit' => 'Send link',
        'back' => 'Back to sign in',
        'errors' => [
            'email' => 'Enter a valid email address.',
        ],
        'unavailable' => 'Password recovery is currently unavailable.',
    ],

    'errors' => [
        'required' => 'Enter your email and password.',
        'invalid' => 'The sign-in details are invalid.',
        'disabled' => 'This account is disabled.',
        'session_expired' => 'Your session has expired. Please sign in again.',
        'throttled_seconds' => 'Too many attempts. Try again in {seconds} seconds.',
        'throttled_minutes' => 'Too many attempts. Try again in {minutes} minutes.',
        'csrf' => 'The security token has expired. Please try again.',
    ],

    'mfa' => [
        'title' => 'Two-factor authentication',
        'challenge_description' => 'Enter the code from your authenticator app.',
        'code' => 'Authentication code',
        'code_placeholder' => 'Enter the 6-digit code from your app',
        'verify' => 'Verify',
        'enroll_title' => 'Set up two-factor authentication',
        'enroll_description' => 'Start setup to create a new authenticator credential.',
        'enroll_start' => 'Start setup',
        'enroll_scan' => 'Scan the QR code in your authenticator app, then enter its code.',
        'app_title' => 'Use an authenticator app',
        'app_description' => 'Scan the QR code with Google Authenticator, Microsoft Authenticator, or another compatible app.',
        'manual_title' => 'Cannot scan the code?',
        'manual_description' => 'Enter the manual setup key below in your authenticator app.',
        'manual_key' => 'Manual setup key',
        'copy' => 'Copy',
        'enroll_confirm' => 'Confirm setup',
        'profile_title' => 'Two-factor authentication',
        'unavailable_title' => 'Two-factor authentication is not available',
        'unavailable_description' => 'Two-factor authentication is not enabled in this application. Contact the application administrator to enable it.',
        'active' => 'Two-factor authentication is active.',
        'inactive' => 'Two-factor authentication is not active.',
        'reauthenticate' => 'Confirm password',
        'reenroll' => 'Replace authenticator',
        'disable' => 'Disable two-factor authentication',
        'enrolled' => 'Two-factor authentication was set up.',
        'disabled' => 'Two-factor authentication was disabled.',
        'errors' => [
            'invalid' => 'The authentication code is invalid or has already been used.',
            'throttled_seconds' => 'Too many attempts. Try again in {seconds} seconds.',
            'throttled_minutes' => 'Too many attempts. Try again in {minutes} minutes.',
            'reauthenticate_required' => 'Confirm your password first.',
            'disable_not_allowed' => 'Two-factor authentication cannot be disabled under this policy.',
        ],
        'reenroll_title' => 'Set up two-factor authentication again',
        'reauth_description' => 'For security, confirm your password before changing two-factor authentication.',
        'reauth_help' => 'This confirms that it is really you. Your password is never stored here.',
        'active_description' => 'Your account is protected by an authenticator app.',
        'success_title' => 'Two-factor authentication was successfully set up',
        'success_description' => 'From now on, sign-in also requires a code from your authenticator app.',
    ],

    'audit' => [
        'module' => [
            'name' => 'Authentication',
        ],
        'events' => [
            'login' => 'Login',
            'logout' => 'Logout',
            'mfa_enrolled' => 'Two-factor authentication enrolled',
            'mfa_disabled' => 'Two-factor authentication disabled',
            'mfa_reset' => 'Two-factor authentication reset',
            'mfa_challenge_failed' => 'Two-factor authentication challenge failed',
            'login_failed' => 'Failed login',
            'login_throttled' => 'Login rate limited',
            'mfa_failed' => 'Failed MFA verification',
            'mfa_throttled' => 'MFA verification rate limited',
            'session_unlock_failed' => 'Failed session unlock',
            'session_unlock_throttled' => 'Session unlock rate limited',
        ],
    ],

    'locale' => [
        'label' => 'Interface language',
        'czech' => 'Čeština',
        'english' => 'English',
    ],

    'brand' => [
        'subtitle' => 'Content Management System',
        'poweredByLemonade' => 'Powered by Lemonade Framework',
    ],

    'theme' => [
        'appearance' => 'Appearance',
        'system' => 'System',
        'light' => 'Light',
        'dark' => 'Dark',
    ],

    'common' => [
        'close' => 'Close',
    ],
];
