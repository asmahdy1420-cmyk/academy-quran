<?php

return [
    'fields' => [
        'name' => 'Name', 'email' => 'Email', 'password' => 'Password', 'timezone' => 'Time zone',
        'birth_date' => 'Date of birth', 'guardian_name' => "Guardian's name", 'guardian_email' => "Guardian's email",
        'teacher' => 'Teacher', 'student' => 'Student', 'program' => 'Program', 'days' => 'Days', 'time' => "Time (teacher's zone)",
        'minutes' => 'Lesson length (minutes)', 'weeks' => 'Weeks', 'group_name' => 'Halaqa name', 'capacity' => 'Seats',
    ],
    'students' => [
        'nav' => 'Students', 'title' => 'Students', 'add' => 'New student', 'added' => 'Student added.',
        'courses' => 'Courses', 'next' => 'Next lesson', 'enrol' => 'Enrol', 'enrol_title' => 'A new course for :name',
        'enrolled' => ':count lessons booked.', 'skipped' => ':count times were left out: they clash with other lessons.', 'empty' => 'No students yet.',
    ],
    'teachers' => [
        'nav' => 'Teachers', 'title' => 'Teachers', 'add' => 'New teacher', 'added' => 'Teacher added.',
        'students' => 'Students', 'this_week' => 'Lessons this week', 'empty' => 'No teachers yet.',
    ],
    'lessons' => [
        'nav' => 'Lessons', 'title' => 'Lessons', 'when' => 'When', 'students' => 'Students', 'type' => 'Kind', 'status' => 'Status',
        'minutes' => '{1} 1 minute|[2,*] :count minutes',
        'types' => ['regular' => 'Lesson', 'makeup' => 'Make-up', 'extra' => 'Extra', 'assessment' => 'Exam'],
        'statuses' => [
            'scheduled' => 'Scheduled', 'in_progress' => 'In progress', 'completed' => 'Held', 'student_absent' => 'Student absent',
            'teacher_absent' => 'Teacher absent', 'needs_review' => 'Needs review', 'cancelled' => 'Cancelled',
        ],
        'close' => 'Close', 'outcome' => 'How did it go?', 'closed' => 'Lesson closed.',
        'cancel' => 'Cancel', 'reason' => 'Reason', 'cancelled' => 'Lesson cancelled.', 'empty' => 'No lessons.',
    ],
    'groups' => [
        'nav' => 'Halaqat', 'title' => 'Halaqat', 'add' => 'New halaqa', 'added' => 'Halaqa created and its lessons booked.',
        'times' => 'Times', 'seats' => 'Seats', 'join' => 'Add student', 'joined' => 'The student joined :count upcoming lessons.',
        'empty' => 'No halaqat yet.',
    ],
    'my_lessons' => [
        'nav' => 'My lessons', 'title' => 'My lessons', 'open' => 'Open class page', 'empty' => 'No lessons this week.',
        'link' => 'Meeting link', 'link_url' => 'Zoom or Google Meet link', 'link_help' => 'Your students open it from the class page; their join is recorded.',
        'link_saved' => 'Link saved.', 'no_link' => 'Add your meeting link so your students can join from it.',
    ],
    'overview' => [
        'nav' => 'Academy board', 'title' => 'Academy board', 'subtitle' => 'The academy at a glance: students, lessons and attendance, and what waits for the teachers.',
        'tiles' => [
            'students' => 'students learning', 'teachers' => 'teachers', 'groups' => 'running halaqat', 'today' => 'lessons today',
            'week' => 'lessons this week', 'attendance' => 'attendance (30 days)', 'reports' => 'reports to write', 'homework' => 'homework to mark',
        ],
        'lessons' => 'Today and next', 'reports' => "Teachers' latest reports", 'all' => 'All lessons', 'today_label' => 'Today',
    ],
    'teacher_home' => [
        'nav' => 'My day', 'title' => 'My day',
        'tiles' => ['today' => 'lessons today', 'reports' => 'reports to write', 'homework' => 'homework to mark', 'students' => 'students'],
        'lessons' => 'Today and next', 'all_lessons' => 'All my lessons', 'students' => "My students' progress", 'all_students' => 'All my students',
        'to_mark' => '{1} homework to mark|[2,*] :n homework to mark',
    ],
];
