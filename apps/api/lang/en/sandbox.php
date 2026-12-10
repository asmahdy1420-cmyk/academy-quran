<?php

return [
    'banner' => 'Trial account — its data is deleted :hours hours after the last sign-in',
    'banner_new' => 'Start a new one',
    'switch' => 'Enter as:',
    'roles' => ['owner' => 'Office', 'teacher' => 'Teacher', 'guardian' => 'Parent', 'student' => 'Student'],
    'enter_as' => ['owner' => 'Enter as the academy office', 'teacher' => 'Enter as a teacher', 'guardian' => 'Enter as a parent', 'student' => 'Enter as a student'],
    'quick' => 'Or go straight in with a trial account:',
    'wrong' => 'This is a trial academy: go straight in with the right account.',
    'expired' => [
        'title' => 'This trial has expired',
        'body' => 'A trial academy and its data are deleted :hours hours after anyone last signed in to it. You can start a new one in seconds.',
        'cta' => 'Start a new trial',
    ],
    'api' => [
        'unknown' => 'This trial academy was not found; it may have been deleted. Start a new one.',
        'busy' => 'Too many requests in a short time. Try again in :minutes minutes.',
        'refused' => 'The trial could not be created.',
        'rate_limited' => 'You started several trials in a short time. Try again in :minutes minutes.',
        'full' => 'Every trial slot is taken right now. Try again a little later, or write to us for a demo.',
    ],
];
