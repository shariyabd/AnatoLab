<?php

declare(strict_types=1);

namespace App\Services\Classroom;

use RuntimeException;

/**
 * Base for the ways joining a class can fail. Messages are never shown to the
 * student: the controller maps each subclass to a translated, generic line.
 */
abstract class ClassroomJoinException extends RuntimeException {}
