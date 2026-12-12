<?php

class AdminCategoryController extends Controller
{
    protected string $portal = 'admin';
    private Category $categories;

    public function __construct()
    {
        require_admin();
        $this->categories = new Category();
    }

    public function index(): void
    {
        $this->view('categories', [
            'title'  => 'Categories',
            'active' => 'categories',
            'rows'   => $this->categories->listing(),
        ], 'admin');
    }

    public function create(): void
    {
        $this->showForm(null, ['status' => 1, 'display_order' => 0], []);
    }

    public function store(): void
    {
        csrf_verify();

        [$data, $errors] = $this->collect(null);
        $image = null;

        if (!$errors) {
            try {
                $image = Upload::image($_FILES['image'] ?? [], 'categories');
            } catch (RuntimeException $e) {
                $errors['image'] = $e->getMessage();
            }
        }

        if ($errors) {
            $this->showForm(null, $data, $errors, 422);
            return;
        }

        $data['slug']  = $this->categories->uniqueSlug(Str::slug($data['name']) ?: 'category');
        $data['image'] = $image;
        $this->categories->insert($data);

        flash('success', 'Category created successfully.');
        redirect('admin/categories');
    }

    public function edit(string $id): void
    {
        $category = $this->find($id);
        $this->showForm($category, $category, []);
    }

    public function update(string $id): void
    {
        csrf_verify();

        $category = $this->find($id);
        [$data, $errors] = $this->collect((int) $category['id']);
        $newImage = null;

        if (!$errors) {
            try {
                $newImage = Upload::image($_FILES['image'] ?? [], 'categories');
            } catch (RuntimeException $e) {
                $errors['image'] = $e->getMessage();
            }
        }

        if ($errors) {
            $this->showForm($category, $data, $errors, 422);
            return;
        }

        if ($newImage !== null) {
            Upload::delete('categories', $category['image']);
            $data['image'] = $newImage;
        } elseif (!empty($_POST['remove_image'])) {
            Upload::delete('categories', $category['image']);
            $data['image'] = null;
        }

        $this->categories->update((int) $category['id'], $data);

        flash('success', 'Category updated successfully.');
        redirect('admin/categories');
    }

    public function destroy(string $id): void
    {
        csrf_verify();

        $category = $this->find($id);
        $catId    = (int) $category['id'];

        if ($this->categories->productCount($catId) > 0) {
            flash('error', 'This category has products. Move or delete them first.');
            redirect('admin/categories');
        }
        if ($this->categories->hasChildren($catId)) {
            flash('error', 'This category has subcategories. Delete them first.');
            redirect('admin/categories');
        }

        Upload::delete('categories', $category['image']);
        $this->categories->delete($catId);

        flash('success', 'Category deleted.');
        redirect('admin/categories');
    }

    // Form ka data saaf karna aur jaanchna
    private function collect(?int $ignoreId): array
    {
        $name   = trim((string) ($_POST['name'] ?? ''));
        $desc   = trim((string) ($_POST['description'] ?? ''));
        $parent = (int) ($_POST['parent_id'] ?? 0);
        $order  = max(0, min(9999, (int) ($_POST['display_order'] ?? 0)));
        $errors = [];

        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Name is required and must be 100 characters or fewer.';
        }
        if (mb_strlen($desc) > 1000) {
            $errors['description'] = 'Description must be 1000 characters or fewer.';
        }

        if ($parent > 0) {
            if ($ignoreId !== null && $parent === $ignoreId) {
                $errors['parent_id'] = 'A category cannot be its own parent.';
            } elseif (!$this->categories->isValidParent($parent)) {
                $errors['parent_id'] = 'Please choose a valid parent category.';
            } elseif ($ignoreId !== null && $this->categories->hasChildren($ignoreId)) {
                $errors['parent_id'] = 'This category has subcategories, so it cannot become a subcategory.';
            }
        }

        $data = [
            'name'          => $name,
            'description'   => $desc !== '' ? $desc : null,
            'parent_id'     => $parent > 0 ? $parent : null,
            'display_order' => $order,
            'status'        => isset($_POST['status']) ? 1 : 0,
        ];

        return [$data, $errors];
    }

    private function find(string $id): array
    {
        $category = ctype_digit($id) ? $this->categories->find((int) $id) : null;

        if (!$category) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        return $category;
    }

    private function showForm(?array $category, array $old, array $errors, int $status = 200): void
    {
        http_response_code($status);

        $this->view('category_form', [
            'title'    => $category ? 'Edit Category' : 'New Category',
            'active'   => 'categories',
            'category' => $category,
            'old'      => $old,
            'errors'   => $errors,
            'parents'  => $this->categories->parentOptions($category ? (int) $category['id'] : null),
        ], 'admin');
    }
}