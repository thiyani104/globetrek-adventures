<?php
declare(strict_types=1);

require_once __DIR__ . '/../../helpers/ResponseHelper.php'; // not needed but just in case
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Package Catalog - GlobeTrek Adventures</title>
    <meta name="description" content="Browse adventure packages offered by GlobeTrek Adventures.">
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-..." crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-..." crossorigin="anonymous"></script>
</head>
<body>
    <?php include __DIR__ . '/../partials/customer_sidebar.php'; ?>
    <main class="container mt-4">
        <h1 class="mb-4">Explore Packages</h1>
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search by title or destination" value="<?php echo htmlspecialchars($search ?? ''); ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-premium-primary">Search</button>
            </div>
        </form>
        <div class="row row-cols-1 row-cols-md-3 g-4">
            <?php foreach ($packages as $pkg): ?>
                <?php include __DIR__ . '/../partials/package_card.php'; ?>
            <?php endforeach; ?>
        </div>
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Package pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </main>
</body>
</html>
?>
