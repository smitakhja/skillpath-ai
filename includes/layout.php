<?php
/**
 * SkillPath AI — Shared Semantic HTML5 Layout Helpers
 *
 * Provides consistent dark-navy futuristic UI across Public, Student, and Admin views
 * using pure semantic HTML5 and CSS (no JavaScript or Bootstrap).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Navigation links for Student and Admin sidebars.
 *
 * @return array<int, array{slug: string, label: string, href: string, badge: string}>
 */
function get_portal_nav(string $role): array
{
    if ($role === 'admin') {
        return [
            ['slug' => 'dashboard',   'label' => 'Admin Dashboard',    'href' => 'admin/dashboard.php',   'icon' => '◈'],
            ['slug' => 'students',    'label' => 'Manage Students',    'href' => 'admin/students.php',    'icon' => '◎'],
            ['slug' => 'skills',      'label' => 'Skills Catalog',     'href' => 'admin/skills.php',      'icon' => '◆'],
            ['slug' => 'careers',     'label' => 'Careers & Mapping',  'href' => 'admin/careers.php',     'icon' => '◇'],
            ['slug' => 'assessments', 'label' => 'MCQs & Assessments', 'href' => 'admin/assessments.php', 'icon' => '❖'],
            ['slug' => 'reports',     'label' => 'Assessment Reports', 'href' => 'admin/reports.php',     'icon' => '▤'],
            ['slug' => 'learning',    'label' => 'Learning Hub CMS',   'href' => 'admin/learning.php',    'icon' => '▷'],
            ['slug' => 'guidance',    'label' => 'Guidance Steps',     'href' => 'admin/guidance.php',    'icon' => '↳'],
            ['slug' => 'roadmaps',    'label' => 'Roadmap Tasks',      'href' => 'admin/roadmaps.php',    'icon' => '⚑'],
            ['slug' => 'internships', 'label' => 'Internships',        'href' => 'admin/internships.php', 'icon' => '✦'],
        ];
    }

    return [
        ['slug' => 'dashboard',   'label' => 'Dashboard',         'href' => 'student/dashboard.php',   'icon' => '◈'],
        ['slug' => 'profile',     'label' => 'My Profile',        'href' => 'student/profile.php',     'icon' => '◎'],
        ['slug' => 'skills',      'label' => 'My Skills',         'href' => 'student/skills.php',      'icon' => '◆'],
        ['slug' => 'assessments', 'label' => 'MCQ Assessments',   'href' => 'student/assessments.php', 'icon' => '❖'],
        ['slug' => 'analyzer',    'label' => 'Skill Analyzer',    'href' => 'student/analyzer.php',    'icon' => '▤'],
        ['slug' => 'careers',     'label' => 'Career Matching',   'href' => 'student/careers.php',     'icon' => '◇'],
        ['slug' => 'learning',    'label' => 'Learning Hub',      'href' => 'student/learning_hub.php','icon' => '▷'],
        ['slug' => 'guidance',    'label' => 'Step Guidance',     'href' => 'student/guidance.php',    'icon' => '↳'],
        ['slug' => 'roadmap',     'label' => 'Learning Roadmap',  'href' => 'student/roadmap.php',     'icon' => '⚑'],
        ['slug' => 'mentor',      'label' => 'AI Career Mentor',  'href' => 'student/ai_mentor.php',   'icon' => '✦'],
        ['slug' => 'internships', 'label' => 'Internships',       'href' => 'student/internships.php', 'icon' => '▣'],
    ];
}

/**
 * Render the opening HTML document and dashboard shell (sidebar + top bar).
 */
function render_portal_header(string $pageTitle, string $activeSlug, array $user): void
{
    $role    = $user['role'] === 'admin' ? 'admin' : 'student';
    $navList = get_portal_nav($role);
    $flash   = get_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body class="portal-body">
  <a href="#main-content" class="skip-link visually-hidden">Skip to main content</a>

  <div class="app-shell">
    <aside class="sidebar">
      <div class="sidebar-brand">
        <a href="<?= e(app_url($role === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php')) ?>" class="brand-link">
          <span class="brand-mark" aria-hidden="true">SP</span>
          <span class="brand-text">
            <strong><?= e(APP_NAME) ?></strong>
            <small><?= $role === 'admin' ? 'Admin Control Center' : 'Student Learning Path' ?></small>
          </span>
        </a>
      </div>

      <nav class="sidebar-nav" aria-label="<?= $role === 'admin' ? 'Admin Portal' : 'Student Portal' ?>">
        <ul class="nav-list">
          <?php foreach ($navList as $item): ?>
            <?php $isActive = ($item['slug'] === $activeSlug); ?>
            <li>
              <a href="<?= e(app_url($item['href'])) ?>"
                 class="nav-item<?= $isActive ? ' is-active' : '' ?>"
                 <?= $isActive ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true"><?= e($item['icon']) ?></span>
                <span><?= e($item['label']) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>

      <div class="sidebar-footer">
        <div class="user-pill">
          <span class="user-avatar" aria-hidden="true"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
          <div class="user-meta">
            <strong><?= e($user['full_name']) ?></strong>
            <span><?= e(ucfirst($role)) ?> Account</span>
          </div>
        </div>
        <div class="sidebar-actions">
          <a href="<?= e(app_url('index.php')) ?>" class="btn btn-ghost btn-sm">Home</a>
          <a href="<?= e(app_url('logout.php')) ?>" class="btn btn-danger-outline btn-sm">Logout</a>
        </div>
      </div>
    </aside>

    <div class="portal-main-wrap">
      <header class="portal-topbar">
        <div class="topbar-title">
          <span class="tagline-chip"><?= e(APP_TAGLINE) ?></span>
        </div>
        <div class="topbar-meta">
          <span class="role-badge <?= $role === 'admin' ? 'badge-pink' : 'badge-teal' ?>">
            <?= $role === 'admin' ? 'Admin Access' : 'Student Mode' ?>
          </span>
          <span class="topbar-user"><?= e($user['email']) ?></span>
        </div>
      </header>

      <main id="main-content" class="portal-main" tabindex="-1">
        <?php if ($flash): ?>
          <?php render_flash_banner($flash); ?>
        <?php endif; ?>
    <?php
}

/**
 * Close the dashboard shell and render footer.
 */
function render_portal_footer(): void
{
    ?>
      </main>
      <footer class="portal-footer">
        <p><?= e(APP_NAME) ?> — <?= e(APP_SUBTITLE) ?> &bull; <span><?= e(APP_TAGLINE) ?></span></p>
      </footer>
    </div>
  </div>
</body>
</html>
    <?php
}

/**
 * Render opening header for public / auth pages (index, login, register).
 */
function render_public_header(string $pageTitle, string $activeNav = 'home'): void
{
    $user  = current_user();
    $flash = get_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body class="public-body">
  <a href="#main-content" class="skip-link visually-hidden">Skip to main content</a>

  <header class="public-header">
    <div class="container header-bar">
      <a href="<?= e(app_url('index.php')) ?>" class="brand-link">
        <span class="brand-mark" aria-hidden="true">SP</span>
        <span class="brand-text">
          <strong><?= e(APP_NAME) ?></strong>
          <small><?= e(APP_TAGLINE) ?></small>
        </span>
      </a>

      <nav class="public-nav" aria-label="Primary">
        <ul class="public-nav-list">
          <li>
            <a href="<?= e(app_url('index.php')) ?>"
               class="public-nav-link<?= $activeNav === 'home' ? ' is-active' : '' ?>"
               <?= $activeNav === 'home' ? 'aria-current="page"' : '' ?>>Home</a>
          </li>
          <?php if ($user): ?>
            <li>
              <a href="<?= e(app_url($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php')) ?>"
                 class="btn btn-primary btn-sm">
                Go to Dashboard
              </a>
            </li>
            <li>
              <a href="<?= e(app_url('logout.php')) ?>" class="btn btn-ghost btn-sm">Logout</a>
            </li>
          <?php else: ?>
            <li>
              <a href="<?= e(app_url('login.php')) ?>"
                 class="public-nav-link<?= $activeNav === 'login' ? ' is-active' : '' ?>"
                 <?= $activeNav === 'login' ? 'aria-current="page"' : '' ?>>Login</a>
            </li>
            <li>
              <a href="<?= e(app_url('register.php')) ?>"
                 class="btn btn-primary btn-sm<?= $activeNav === 'register' ? ' is-active' : '' ?>"
                 <?= $activeNav === 'register' ? 'aria-current="page"' : '' ?>>Get Started</a>
            </li>
          <?php endif; ?>
        </ul>
      </nav>
    </div>
  </header>

  <main id="main-content" tabindex="-1">
    <?php if ($flash): ?>
      <div class="container flash-wrap">
        <?php render_flash_banner($flash); ?>
      </div>
    <?php endif; ?>
    <?php
}

/**
 * Render closing footer for public / auth pages.
 */
function render_public_footer(): void
{
    ?>
  </main>
  <footer class="public-footer">
    <div class="container footer-inner">
      <div>
        <strong><?= e(APP_NAME) ?></strong> &mdash; <?= e(APP_SUBTITLE) ?>
        <p class="text-muted"><?= e(APP_TAGLINE) ?></p>
      </div>
      <div class="footer-links">
        <a href="<?= e(app_url('index.php')) ?>">Home</a>
        <a href="<?= e(app_url('login.php')) ?>">Login</a>
        <a href="<?= e(app_url('register.php')) ?>">Student Registration</a>
      </div>
    </div>
  </footer>
</body>
</html>
    <?php
}

/**
 * Render accessible flash banner with icon + text (never color alone).
 */
function render_flash_banner(array $flash): void
{
    $type = $flash['type'] ?? 'info';
    $icon = match ($type) {
        'success' => '✓',
        'error'   => '✕',
        'warning' => '⚠',
        default   => 'ℹ',
    };
    $roleAttr = ($type === 'error') ? 'role="alert"' : 'role="status"';
    ?>
    <div class="alert alert-<?= e($type) ?>" <?= $roleAttr ?>>
      <span class="alert-icon" aria-hidden="true"><?= e($icon) ?></span>
      <span><?= e($flash['message'] ?? '') ?></span>
    </div>
    <?php
}

/**
 * Render a clean, accessible CSS progress bar with explicit numeric percentage.
 */
function render_progress_bar(int|float $percent, string $label = 'Progress', string $tone = 'teal'): void
{
    $clamped = max(0, min(100, (int) round((float) $percent)));
    ?>
    <div class="progress-block">
      <?php if ($label !== ''): ?>
        <div class="progress-header">
          <span><?= e($label) ?></span>
          <strong><?= $clamped ?>%</strong>
        </div>
      <?php endif; ?>
      <div class="progress-track" role="progressbar" aria-valuenow="<?= $clamped ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= e($label) ?>">
        <div class="progress-fill progress-<?= e($tone) ?>" style="width: <?= $clamped ?>%;"></div>
      </div>
    </div>
    <?php
}
