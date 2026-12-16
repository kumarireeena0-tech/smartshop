<?php

abstract class Crud extends Controller
{
    protected string $portal = 'admin';
    protected string $table = '';
    protected string $route = '';
    protected string $heading = '';
    protected string $active = '';
    protected string $folder = '';
    protected string $order = 'id DESC';
    protected bool $canCreate = true;
    protected bool $canDelete = true;
    protected array $fields = [];
    protected array $columns = [];
    private Model $m;

    public function __construct()
    {
        require_admin();
        $this->m = new class($this->table) extends Model {
            public function __construct(string $t)
            {
                parent::__construct();
                $this->table = $t;
            }
        };
    }

    public function index(): void
    {
        $this->screen('list', ['rows' => $this->m->all($this->order)]);
    }

    public function create(): void
    {
        $this->allowCreate();
        $defaults = [];
        foreach ($this->fields as $f) {
            $defaults[$f['name']] = $f['default'] ?? '';
        }
        $this->screen('form', ['row' => null, 'old' => $defaults, 'errors' => []]);
    }

    public function store(): void
    {
        $this->allowCreate();
        $this->save(null);
    }

    public function edit(string $id): void
    {
        $row = $this->find($id);
        $this->screen('form', ['row' => $row, 'old' => $row, 'errors' => []]);
    }

    public function update(string $id): void
    {
        $this->save($this->find($id));
    }

    public function destroy(string $id): void
    {
        csrf_verify();
        $row = $this->find($id);
        if (!$this->canDelete) {
            $this->gone();
        }
        foreach ($this->fields as $f) {
            if ($f['type'] === 'image') {
                Upload::delete($this->folder, $row[$f['name']] ?? null);
            }
        }
        $this->m->delete((int) $row['id']);
        flash('success', 'Deleted.');
        redirect('admin/' . $this->route);
    }

    private function save(?array $row): void
    {
        csrf_verify();
        [$data, $errors] = $this->collect();
        $files = [];

        if (!$errors) {
            foreach ($this->fields as $f) {
                if ($f['type'] !== 'image') {
                    continue;
                }
                $n = $f['name'];
                try {
                    $file = Upload::image($_FILES[$n] ?? [], $this->folder);
                } catch (RuntimeException $e) {
                    $errors[$n] = $e->getMessage();
                    break;
                }
                if ($file !== null) {
                    $files[$n] = $file;
                } elseif ($row === null && !empty($f['required'])) {
                    $errors[$n] = $f['label'] . ' is required.';
                    break;
                } elseif ($row !== null && empty($f['required']) && !empty($_POST['remove_' . $n])) {
                    $files[$n] = null;
                }
            }
        }

        if (!$errors) {
            try {
                if ($row === null) {
                    $this->m->insert($data + $files);
                } else {
                    $this->m->update((int) $row['id'], $data + $files);
                }
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['_form'] = 'A record with the same unique value already exists.';
            }
        }

        if ($errors) {
            foreach ($files as $file) {
                Upload::delete($this->folder, $file);
            }
            $this->screen('form', ['row' => $row, 'old' => $data + ($row ?? []), 'errors' => $errors], 422);
            return;
        }

        if ($row !== null) {
            foreach ($files as $n => $file) {
                Upload::delete($this->folder, $row[$n] ?? null);
            }
        }
        flash('success', 'Saved successfully.');
        redirect('admin/' . $this->route);
    }

    private function collect(): array
    {
        $data   = [];
        $errors = [];

        foreach ($this->fields as $f) {
            $n    = $f['name'];
            $type = $f['type'];

            if ($type === 'image' || $type === 'readonly') {
                continue;
            }
            if ($type === 'checkbox') {
                $data[$n] = isset($_POST[$n]) ? 1 : 0;
                continue;
            }

            $raw = $_POST[$n] ?? '';
            $v   = is_string($raw) ? trim($raw) : '';

            if ($v === '') {
                if (!empty($f['required'])) {
                    $errors[$n] = $f['label'] . ' is required.';
                }
                $data[$n] = null;
                continue;
            }

            if ($type === 'number') {
                $min = $f['min'] ?? 0;
                $max = $f['max'] ?? 99999999;
                if (!is_numeric($v) || (float) $v < $min || (float) $v > $max) {
                    $errors[$n] = $f['label'] . " must be a number from {$min} to {$max}.";
                } else {
                    $v = !empty($f['int']) ? (int) $v : round((float) $v, 2);
                }
            } elseif ($type === 'select') {
                if (!array_key_exists($v, $f['options'])) {
                    $errors[$n] = 'Please choose a valid option for ' . $f['label'] . '.';
                }
            } elseif ($type === 'datetime') {
                $d = DateTime::createFromFormat('Y-m-d\TH:i', $v);
                if ($d && $d->format('Y-m-d\TH:i') === $v) {
                    $v = $d->format('Y-m-d H:i:s');
                } else {
                    $errors[$n] = 'Enter a valid date and time.';
                }
            } elseif ($type === 'url' && !preg_match('#^(https?://|/)\S+$#i', $v)) {
                $errors[$n] = 'Enter a link starting with http://, https:// or /.';
            }

            if (in_array($type, ['text', 'textarea', 'url'], true) && mb_strlen($v) > ($f['max'] ?? ($type === 'textarea' ? 20000 : 255))) {
                $errors[$n] = $f['label'] . ' is too long.';
            }
            $data[$n] = $v;
        }

        return [$data, $errors];
    }

    private function find(string $id): array
    {
        $row = ctype_digit($id) ? $this->m->find((int) $id) : null;
        if (!$row) {
            $this->gone();
        }

        return $row;
    }

    private function allowCreate(): void
    {
        if (!$this->canCreate) {
            $this->gone();
        }
    }

    private function gone(): void
    {
        http_response_code(404);
        exit('404 - Page not found');
    }

    private function screen(string $mode, array $data, int $http = 200): void
    {
        http_response_code($http);
        $this->view('crud', $data + [
            'mode'   => $mode,
            'title'  => $this->heading,
            'active' => $this->active,
            'cfg'    => [
                'heading' => $this->heading, 'route' => $this->route, 'fields' => $this->fields,
                'columns' => $this->columns, 'canCreate' => $this->canCreate,
                'canDelete' => $this->canDelete, 'folder' => $this->folder,
            ],
        ], 'admin');
    }
}