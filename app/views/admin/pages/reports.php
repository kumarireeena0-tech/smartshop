<form method="get" action="<?= admin_url('/reports') ?>" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="report" class="form-select rounded-0" aria-label="Report">
            <?php foreach ($titles as $k => $t): ?>
                <option value="<?= e($k) ?>" <?= $key === $k ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="from" value="<?= e($from) ?>" class="form-control rounded-0" aria-label="From date"></div>
    <div class="col-md-2"><input type="date" name="to" value="<?= e($to) ?>" class="form-control rounded-0" aria-label="To date"></div>
    <div class="col-md-3">
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control rounded-0" placeholder="Search" aria-label="Search" <?= $canSearch ? '' : 'disabled' ?>>
    </div>
    <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-dark rounded-0 flex-grow-1">Show</button>
        <a href="<?= e($exportUrl) ?>" class="btn btn-outline-dark rounded-0" title="Download CSV"><i class="bi bi-download"></i></a>
    </div>
</form>
<?php if (!$usesDates): ?><div class="small text-muted mb-2">This report does not depend on dates.</div><?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="stat-card"><div><div class="stat-value"><?= count($rows) ?></div><div class="stat-label">Rows</div></div></div></div>
    <?php if ($sum !== null): ?>
        <div class="col-6 col-md-3"><div class="stat-card"><div><div class="stat-value"><?= e(money($sum)) ?></div><div class="stat-label">Total <?= e(strtolower((string) $sumLabel)) ?></div></div></div></div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head"><?= e($titles[$key]) ?></div>
    <?php if (empty($rows)): ?>
        <p class="empty-note">No data for this selection.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><?php foreach ($cols as $c): ?><th><?= e($c[0]) ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <?php foreach ($cols as $c):
                                $v = $r[$c[1]] ?? '';
                                $t = $c[2] ?? 'text';
                                ?>
                                <td><?= e($t === 'money' ? money($v) : ($t === 'int' ? number_format((int) $v) : (string) $v)) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($rows) >= 500): ?><div class="small text-muted p-2">Showing the first 500 rows. The CSV download contains more.</div><?php endif; ?>
    <?php endif; ?>
</div>