<?php
/**
 * InternLink - Footer
 */
declare(strict_types=1);
$base = rtrim(APP_URL, '/');
?>
</main>
<footer class="il-footer mt-auto">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-md-4">
                <h5 class="text-white mb-3"><i class="bi bi-briefcase-fill me-1"></i><?= e(APP_NAME) ?></h5>
                <p class="text-white-50 mb-0">Intelligently connecting students and graduates to internship opportunities.</p>
            </div>
            <div class="col-md-2">
                <h6 class="text-white">Explore</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= e($base) ?>/opportunities.php">Opportunities</a></li>
                    <li><a href="<?= e($base) ?>/search.php">Search</a></li>
                    <li><a href="<?= e($base) ?>/about.php">About</a></li>
                </ul>
            </div>
            <div class="col-md-3">
                <h6 class="text-white">Account</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= e($base) ?>/login.php">Login</a></li>
                    <li><a href="<?= e($base) ?>/register.php">Register</a></li>
                    <li><a href="<?= e($base) ?>/contact.php">Contact</a></li>
                </ul>
            </div>
            <div class="col-md-3">
                <h6 class="text-white">Stay connected</h6>
                <p class="text-white-50 small">support@internlink.com</p>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <p class="text-center text-white-50 small mb-0">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/main.js')) ?>"></script>
<?php if (!empty($extraJs)): ?>
    <?php foreach ((array)$extraJs as $js): ?>
        <script src="<?= e(asset('js/' . $js)) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
