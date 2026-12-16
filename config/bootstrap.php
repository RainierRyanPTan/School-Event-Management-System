
<?php

/**
 * APPLICATION BOOTSTRAP
 * School Event Management System
 *
 * Initializes application configuration,
 * repositories, and business logic services.
 */

// ==========================================
// 1. LOAD CONFIGURATION
// ==========================================

// SESSION CONFIGURATION
require_once __DIR__ . '/session.php';

// CSRF PROTECTION
require_once __DIR__ . '/csrf.php';

// DATABASE CONNECTION
require_once __DIR__ . '/database.php';


// ==========================================
// 2. LOAD REPOSITORIES
// ==========================================

require_once __DIR__ . '/../repositories/CategoryRepository.php';
require_once __DIR__ . '/../repositories/VenueRepository.php';
require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../repositories/EventRepository.php';
require_once __DIR__ . '/../repositories/RegistrationRepository.php';
require_once __DIR__ . '/../repositories/AttendanceRepository.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';


// ==========================================
// 3. LOAD BUSINESS LOGIC SERVICES
// ==========================================

require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../services/EventService.php';
require_once __DIR__ . '/../services/RegistrationService.php';
require_once __DIR__ . '/../services/AttendanceService.php';
require_once __DIR__ . '/../services/NotificationService.php';
require_once __DIR__ . '/../services/ProfileService.php';
require_once __DIR__ . '/../services/CategoryService.php';
require_once __DIR__ . '/../services/VenueService.php';
require_once __DIR__ . '/../services/UserService.php';


// ==========================================
// 4. INITIALIZE REPOSITORIES
// ==========================================

$categoryRepository = new CategoryRepository($pdo);

$venueRepository = new VenueRepository($pdo);

$userRepository = new UserRepository($pdo);

$eventRepository = new EventRepository($pdo);

$registrationRepository = new RegistrationRepository($pdo);

$attendanceRepository = new AttendanceRepository($pdo);

$notificationRepository = new NotificationRepository($pdo);


// ==========================================
// 5. INITIALIZE BUSINESS LOGIC SERVICES
// ==========================================

$authService = new AuthService(
    $userRepository
);

$eventService = new EventService(
    $eventRepository,
    $categoryRepository,
    $venueRepository
);

$registrationService = new RegistrationService(
    $registrationRepository,
    $eventRepository,
    $userRepository,
    $notificationRepository
);

$attendanceService = new AttendanceService(
    $attendanceRepository,
    $registrationRepository
);

$notificationService = new NotificationService(
    $notificationRepository
);

$profileService = new ProfileService(
    $userRepository
);

$categoryService = new CategoryService(
    $categoryRepository
);

$venueService = new VenueService(
    $venueRepository
);

$userService = new UserService(
    $userRepository
);


// ==========================================
// BOOTSTRAP COMPLETE
// ==========================================
