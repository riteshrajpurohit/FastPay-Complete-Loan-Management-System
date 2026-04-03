<?php
declare(strict_types=1);

// Shared footer layout.

?>
<?php if (!($layoutMinimal ?? false)): ?>
            </main>
        </div>
    </div>
<?php else: ?>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Suppress storage access errors from Bootstrap (harmless warning)
window.addEventListener('error', function(e) {
    if (e.message && e.message.includes('storage is not allowed')) {
        e.preventDefault();
        return true;
    }
}, true);

// Also catch promise rejections
window.addEventListener('unhandledrejection', function(e) {
    if (e.reason && e.reason.message && e.reason.message.includes('storage is not allowed')) {
        e.preventDefault();
        return true;
    }
});
</script>
</body>
</html>


