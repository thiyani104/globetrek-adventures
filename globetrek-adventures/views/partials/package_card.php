<?php
/**
 * Partial for a single package card used in the catalog view.
 * Expects $pkg array with keys: id, title, destination, duration_days, price_per_person, slots_available, description, image_url (optional).
 */
?>
<div class="col">
    <div class="card hover-card glass-card h-100">
        <?php if (!empty($pkg['image_url'])): ?>
            <img src="<?php echo htmlspecialchars($pkg['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($pkg['title']); ?>" style="height:200px;object-fit:cover;">
        <?php else: ?>
            <div class="card-img-placeholder placeholder-img-md"></div>
        <?php endif; ?>
        <div class="card-body d-flex flex-column">
            <h5 class="card-title"><?php echo htmlspecialchars($pkg['title']); ?></h5>
            <p class="card-text text-muted mb-1"><i class="bi-geo-alt"></i> <?php echo htmlspecialchars($pkg['destination']); ?></p>
            <p class="card-text mb-2"><strong>Duration:</strong> <?php echo (int)$pkg['duration_days']; ?> days</p>
            <p class="card-text mb-2"><strong>Price per person:</strong> $<?php echo number_format((float)$pkg['price_per_person'], 2); ?></p>
            <p class="card-text mb-2"><strong>Available slots:</strong> <?php echo (int)$pkg['slots_available']; ?></p>
            <div class="mt-auto">
                <a href="/package?id=<?php echo (int)$pkg['id']; ?>" class="btn btn-premium-outline w-100">View Details</a>
            </div>
        </div>
    </div>
</div>
?>
