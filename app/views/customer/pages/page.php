<?php
// Seedha text ko paragraphs mein badalna (khali line se naya paragraph)
$paragraphs = function (?string $text): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', (string) $text))));
};
$blocks = [
    'about_mission' => ['bi-bullseye', 'Our Mission'],
    'about_vision'  => ['bi-eye', 'Our Vision'],
    'about_history' => ['bi-clock-history', 'Our Story'],
];
?>
<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / <?= e($doc['title']) ?></nav>
    <h1 class="h2 mb-0"><?= e($doc['title']) ?></h1>
</section>

<section class="container pb-4">
    <div class="summary-card" style="max-width: 860px;">
        <?php $parts = $paragraphs($doc['content']); ?>
        <?php if (empty($parts)): ?>
            <p class="text-muted mb-0">This page will be updated soon.</p>
        <?php else: ?>
            <?php foreach ($parts as $part): ?>
                <p><?= nl2br(e($part)) ?></p>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($isAbout): ?>
        <div class="row g-3 mt-2">
            <?php foreach ($blocks as $key => [$icon, $label]): ?>
                <?php if (setting($key) !== ''): ?>
                    <div class="col-md-4">
                        <div class="summary-card h-100">
                            <div class="feature-item mb-2"><i class="bi <?= $icon ?>"></i></div>
                            <h2 class="h5"><?= e($label) ?></h2>
                            <p class="text-muted mb-0"><?= nl2br(e(setting($key))) ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($team)): ?>
            <h2 class="section-title mt-5">Our Team</h2>
            <div class="row g-3">
                <?php foreach ($team as $member): ?>
                    <div class="col-6 col-md-3">
                        <div class="summary-card text-center h-100">
                            <div class="feature-item mb-2"><i class="bi bi-person-circle"></i></div>
                            <div class="fw-semibold"><?= e($member['name']) ?></div>
                            <div class="small text-muted"><?= e($member['designation']) ?></div>
                            <?php if (!empty($member['bio'])): ?>
                                <p class="small mt-2 mb-0"><?= e($member['bio']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>