<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$user = current_user();
if ($user) {
    redirect($user['role'] === 'admin' ? '/online_test/admin/dashboard.php' : '/online_test/student/dashboard.php');
}

$pageTitle = 'Welcome';
require __DIR__ . '/includes/header.php';
?>
<section class="hero mb-4 mb-lg-5">
    <div class="eyebrow mb-3">Online Test Management System</div>
    <h1 class="display-4 mb-3">Assessments made simple, secure, and fair.</h1>
    <p class="mb-4">A clear, reliable workspace for students to take assessments and administrators to manage exams and results.</p>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-light btn-lg rounded-pill px-4" href="/online_test/student/register.php">Create a student account</a>
        <a class="btn btn-outline-light btn-lg rounded-pill px-4" href="/online_test/student/login.php">Student sign in</a>
    </div>
</section>
<div class="row g-4 align-items-stretch">
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body p-4 p-lg-5">
            <div class="eyebrow text-success mb-2">Built for focused learning</div>
            <h2 class="h3 mb-3">Your next assessment starts here.</h2>
            <p class="text-secondary">Get a clear view of available tests, manage your time with a live countdown, and review your results as soon as your attempt is submitted.</p>
            <div class="row g-3 mt-4">
                <div class="col-sm-4"><div class="p-3 bg-light rounded-3"><strong>Fair timing</strong><div class="small text-secondary mt-1">Server-validated timers</div></div></div>
                <div class="col-sm-4"><div class="p-3 bg-light rounded-3"><strong>Safe answers</strong><div class="small text-secondary mt-1">Private, saved responses</div></div></div>
                <div class="col-sm-4"><div class="p-3 bg-light rounded-3"><strong>Clear results</strong><div class="small text-secondary mt-1">Scored on the server</div></div></div>
            </div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body p-4 p-lg-5 d-flex flex-column justify-content-center">
            <h2 class="h3 mb-1">Choose your sign-in</h2>
            <p class="text-secondary mb-4">Administrator and student accounts use separate secure login pages.</p>
            <a class="btn btn-primary btn-lg w-100 mb-3" href="/online_test/student/login.php">Student sign in</a>
            <a class="btn btn-outline-primary btn-lg w-100" href="/online_test/admin/login.php">Administrator sign in</a>
            <p class="text-center text-secondary mt-4 mb-0">New student? <a href="/online_test/student/register.php">Create a student account</a></p>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
