<?php

return [
    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    // Shown instead of 'failed' when the account was created through Google
    // sign-in. Such an account has no usable password, so the generic message
    // sends the user round in circles.
    'google_account' => 'This account signs in with Google. Use "Sign in with Google", or reset your password to set one.',
    'google_failed' => 'Google sign-in did not complete, please try again',
    'google_email_taken' => 'An account with this email already exists. Please sign in with your password.',
];
