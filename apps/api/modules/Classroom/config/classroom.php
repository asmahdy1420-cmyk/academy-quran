<?php

/*
 * The class page (lite): lessons are held on each teacher's own meeting
 * link (Zoom, Meet), opened from the lesson's class page, which records who
 * came in and shows the lesson's plan and the shared mushaf beside it.
 */
return [
    'provider' => 'external',
    'opens_before_min' => 10,      // the class page lets people in 10 minutes before the lesson
    'closes_after_min' => 10,      // and until 10 minutes after its end
    'client_js' => null,           // no video client on the page: the meeting opens in its own tab
];
