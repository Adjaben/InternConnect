<?php
/**
 * About
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'About';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container py-5">
        <h1 class="fw-bold mb-2">About InternLink</h1>
        <p class="lead text-muted mb-0">A smarter way to discover internships that fit your skills and ambitions.</p>
    </div>
</section>
<section class="py-5">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <p>InternLink helps students and graduates find meaningful internship opportunities while giving companies tools to attract and evaluate talent.</p>
                <p>Our recommendation engine weighs GPA, degree, location, skills, interests, search history, and preferred industries to surface roles with the highest match scores.</p>
                <ul>
                    <li>Personalized recommendations scored 0–100</li>
                    <li>Advanced search and filters</li>
                    <li>Application tracking for candidates</li>
                    <li>Applicant management for companies</li>
                </ul>
            </div>
            <div class="col-lg-5">
                <div class="info-panel p-4">
                    <h2 class="h5">Our mission</h2>
                    <p class="mb-0 text-muted">Bridge the gap between emerging talent and organizations ready to invest in the next generation of professionals.</p>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
