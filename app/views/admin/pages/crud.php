<?php
foreach (['success' => 'success', 'error' => 'danger'] as $k => $c):
    $m = flash($k);
    if ($m): ?>
        <div class="alert alert-<?= $c ?> alert-dismissible fade show" role="alert"><?= e($m) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif;
endforeach;

if ($mode === 'list'):
    $cell = function (array $c, array $r) use ($cfg): string {
        $type = $c[2] ?? 'text';
        $v    = $r[$c[1]] ?? null;
        if ($type === 'image') {
            return $v ? '<img src="' . e(url('uploads/' . $cfg['folder'] . '/' . $v)) . '" alt="" width="48" height="48" class="object-fit-contain border">' : '<span class="text-muted">-</span>';
        }
        if ($type === 'status') {
            return $v ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Inactive</span>';
        }
        if ($v === null || $v === '') {
            return e($c[3] ?? '-');
        }

        return e($type === 'money' ? money($v) : (string) $v);
    };
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="text-muted"><?= count($rows) ?> record(s)</span>
        <?php if ($cfg['canCreate']): ?>
            <a href="<?= admin_url('/' . $cfg['route'] . '/create') ?>" class="btn btn-dark rounded-0"><i class="bi bi-plus-lg me-1"></i>Add new</a>
        <?php endif; ?>
    </div>
    <div class="panel">
        <div class="panel-head"><?= e($cfg['heading']) ?></div>
        <?php if (empty($rows)): ?>
            <p class="empty-note">Nothing here yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <?php foreach ($cfg['columns'] as $c): ?><th><?= e($c[0]) ?></th><?php endforeach; ?>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <?php foreach ($cfg['columns'] as $c): ?><td><?= $cell($c, $r) ?></td><?php endforeach; ?>
                                <td class="text-end text-nowrap">
                                    <a href="<?= admin_url('/' . $cfg['route'] . '/' . (int) $r['id'] . '/edit') ?>" class="btn btn-sm btn-outline-dark rounded-0">Edit</a>
                                    <?php if ($cfg['canDelete']): ?>
                                        <form method="post" action="<?= admin_url('/' . $cfg['route'] . '/' . (int) $r['id'] . '/delete') ?>" class="d-inline"
                                              onsubmit="return confirm('Delete this record? This cannot be undone.');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-0">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php else:
    $action = $row ? admin_url('/' . $cfg['route'] . '/' . (int) $row['id'] . '/update') : admin_url('/' . $cfg['route']);
    ?>
    <div class="panel" style="max-width: 820px;">
        <div class="panel-head"><?= $row ? 'Edit' : 'New' ?> - <?= e($cfg['heading']) ?></div>
        <form method="post" action="<?= $action ?>" enctype="multipart/form-data" class="p-4" novalidate>
            <?= csrf_field() ?>
            <?php if (isset($errors['_form'])): ?><div class="alert alert-danger"><?= e($errors['_form']) ?></div><?php endif; ?>

            <?php foreach ($cfg['fields'] as $f):
                $n   = $f['name'];
                $t   = $f['type'];
                $v   = $old[$n] ?? ($f['default'] ?? '');
                $inv = isset($errors[$n]) ? ' is-invalid' : '';
                ?>
                <div class="mb-3">
                    <?php if ($t === 'checkbox'): ?>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="<?= e($n) ?>" name="<?= e($n) ?>" value="1" <?= (int) $v === 1 ? 'checked' : '' ?>>
                            <label class="form-check-label" for="<?= e($n) ?>"><?= e($f['label']) ?></label>
                        </div>
                    <?php else: ?>
                        <label for="<?= e($n) ?>" class="form-label"><?= e($f['label']) ?><?= !empty($f['required']) ? ' <span class="text-danger">*</span>' : '' ?></label>

                        <?php if ($t === 'textarea'): ?>
                            <textarea id="<?= e($n) ?>" name="<?= e($n) ?>" rows="6" class="form-control rounded-0<?= $inv ?>"><?= e($v) ?></textarea>
                        <?php elseif ($t === 'select'): ?>
                            <select id="<?= e($n) ?>" name="<?= e($n) ?>" class="form-select rounded-0<?= $inv ?>">
                                <?php foreach ($f['options'] as $ov => $ol): ?>
                                    <option value="<?= e($ov) ?>" <?= (string) $v === (string) $ov ? 'selected' : '' ?>><?= e($ol) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($t === 'image'): ?>
                            <?php if ($row && !empty($row[$n])): ?>
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <img src="<?= e(url('uploads/' . $cfg['folder'] . '/' . $row[$n])) ?>" alt="" width="64" height="64" class="object-fit-contain border">
                                    <?php if (empty($f['required'])): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="remove_<?= e($n) ?>" name="remove_<?= e($n) ?>" value="1">
                                            <label class="form-check-label" for="remove_<?= e($n) ?>">Remove current image</label>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <input type="file" id="<?= e($n) ?>" name="<?= e($n) ?>" accept="image/jpeg,image/png,image/webp" class="form-control rounded-0<?= $inv ?>">
                        <?php elseif ($t === 'readonly'): ?>
                            <input type="text" id="<?= e($n) ?>" class="form-control rounded-0" value="<?= e($v) ?>" disabled>
                        <?php else:
                            $input = ['number' => 'number', 'datetime' => 'datetime-local'][$t] ?? 'text';
                            $show  = $t === 'datetime' && $v ? date('Y-m-d\TH:i', strtotime((string) $v)) : $v;
                            ?>
                            <input type="<?= $input ?>" id="<?= e($n) ?>" name="<?= e($n) ?>" <?= $t === 'number' ? 'step="any"' : '' ?>
                                   class="form-control rounded-0<?= $inv ?>" value="<?= e($show) ?>">
                        <?php endif; ?>

                        <?php if (!empty($f['hint'])): ?><div class="form-text"><?= e($f['hint']) ?></div><?php endif; ?>
                    <?php endif; ?>

                    <?php if (isset($errors[$n])): ?><div class="invalid-feedback d-block"><?= e($errors[$n]) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-dark rounded-0 px-4">Save</button>
                <a href="<?= admin_url('/' . $cfg['route']) ?>" class="btn btn-outline-secondary rounded-0">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>