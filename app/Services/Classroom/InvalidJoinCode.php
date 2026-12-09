<?php

declare(strict_types=1);

namespace App\Services\Classroom;

/**
 * No joinable class has this code: unknown, archived and join-disabled all
 * look the same, so a guess learns nothing about which classes exist.
 */
final class InvalidJoinCode extends ClassroomJoinException {}
