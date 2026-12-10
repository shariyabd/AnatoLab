<?php

declare(strict_types=1);

/*
|-------------------------------------------------------------------------------
| Navigation registry
|-------------------------------------------------------------------------------
|
| The base layout renders this array. Features add their own entry here and
| never edit a layout component, so two lanes adding navigation cannot collide
| in a Vue file (docs/feature-plan.md §7.4).
|
| APPEND ONLY. Add your entry at the end of its section and give it an `order`;
| the layout sorts by `order`, so appending never forces you to reposition
| someone else's line and a merge conflict stays a two-line conflict.
|
| Each entry:
|   key     stable identifier, also the active-state key
|   label   display text
|   route   named route — must exist, or route:list and the nav test fail
|   icon    icon name resolved by the frontend Icon component
|   roles   which users.role values see it
|   order   ascending sort position; leave gaps of 10 for later insertions
|
*/

return [

    'main' => [

        [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'icon' => 'home',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 10,
        ],

        [
            'key' => 'explore',
            'label' => 'Explore',
            'route' => 'explore.index',
            'icon' => 'cube',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 20,
        ],

        [
            'key' => 'atlas',
            'label' => 'Body Atlas',
            'route' => 'atlas.index',
            'icon' => 'body',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 25,
        ],

        [
            'key' => 'living',
            'label' => 'Living body',
            'route' => 'living.index',
            'icon' => 'activity',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 22,
        ],

        [
            'key' => 'lessons',
            'label' => 'Lessons',
            'route' => 'lessons.index',
            'icon' => 'book',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 30,
        ],

        [
            'key' => 'quizzes',
            'label' => 'Practice',
            'route' => 'quiz.index',
            'icon' => 'target',
            'roles' => ['student', 'teacher', 'admin'],
            // Key kept as 'quizzes' (tests and the active state key on it); the label
            // is 'Practice' since handover 18 made /exams the place for full papers.
            'order' => 40,
        ],

        [
            'key' => 'exams',
            'label' => 'Exams',
            'route' => 'exams.index',
            'icon' => 'graduation-cap',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 42,
        ],

        [
            'key' => 'review',
            'label' => 'Review',
            'route' => 'review.index',
            'icon' => 'cards',
            'roles' => ['student', 'teacher', 'admin'],
            // Flashcards (handover 18 C4). The layout shows a due-count badge from
            // the shared `flashcardsDue` prop.
            'order' => 44,
        ],

        [
            'key' => 'missions',
            'label' => 'Missions',
            'route' => 'missions.index',
            'icon' => 'route',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 50,
        ],

        [
            'key' => 'simulations',
            'label' => 'Simulations',
            'route' => 'simulations.index',
            'icon' => 'activity',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 70,
        ],

        [
            'key' => 'tutor',
            'label' => 'Tutor',
            'route' => 'tutor.index',
            'icon' => 'sparkles',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 80,
        ],

        // Handover 44. A student joins a class; a teacher (or admin) teaches.
        [
            'key' => 'classes-join',
            'label' => 'Join a class',
            'route' => 'classes.join',
            'icon' => 'users',
            'roles' => ['student'],
            'order' => 90,
        ],

        [
            'key' => 'teach',
            'label' => 'Teach',
            'route' => 'teach.index',
            'icon' => 'graduation-cap',
            'roles' => ['teacher', 'admin'],
            'order' => 100,
        ],

        // Handover 31. Guided anatomy tours (25 is the atlas, so the next free slot).
        [
            'key' => 'tours',
            'label' => 'Tours',
            'route' => 'tours.index',
            'icon' => 'compass',
            'roles' => ['student', 'teacher', 'admin'],
            'order' => 26,
        ],

    ],

    'admin' => [

        [
            'key' => 'admin',
            'label' => 'Admin',
            'route' => 'admin.index',
            'icon' => 'settings',
            'roles' => ['admin'],
            'order' => 10,
        ],

        [
            'key' => 'health-review',
            'label' => 'Health review',
            'route' => 'admin.health.statements.index',
            'icon' => 'heart-pulse',
            'roles' => ['admin'],
            'order' => 20,
        ],

    ],

];
