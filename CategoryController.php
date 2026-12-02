<?php
declare(strict_types=1);

class CategoryController
{
    private DatabaseTable $categoriesTable;
    private DatabaseTable $jokesTable;
    private Authentication $authentication;

    public function __construct(DatabaseTable $categoriesTable, DatabaseTable $jokesTable, Authentication $authentication)
    {
        $this->categoriesTable = $categoriesTable;
        $this->jokesTable = $jokesTable;
        $this->authentication = $authentication;
    }

    public function list(): array
    {
        $this->authentication->requireAdmin();
        return $this->listPage([], '');
    }

    public function edit(): array
    {
        $this->authentication->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $category = $this->findCategory(positiveInt($_GET['id'] ?? null));
            return page('Rename category', 'admin_editcategory.html.php', ['category' => $category, 'errors' => []]);
        }

        requirePost();
        $rawId = $_POST['id'] ?? '';
        $existing = $rawId === '' ? null : $this->findCategory(positiveInt($rawId));
        $name = postText('name');

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Please enter a category name.';
        } elseif (mb_strlen($name) > 50) {
            $errors['name'] = 'The category name must be 50 characters or fewer.';
        } else {
            $same = $this->categoriesTable->find('name', $name)[0] ?? null;
            if ($same !== null && (int) $same['id'] !== (int) ($existing['id'] ?? 0)) {
                $errors['name'] = 'A category with that name already exists.';
            }
        }

        if ($errors === []) {
            $record = ['name' => $name];
            if ($existing !== null) {
                $record['id'] = (int) $existing['id'];
            }
            $this->categoriesTable->save($record);
            flash($existing === null ? 'Category added.' : 'Category renamed.');
            redirect(url('category', 'list'));
        }

        http_response_code(422);
        if ($existing !== null) {
            return page('Rename category', 'admin_editcategory.html.php', [
                'category' => ['id' => $existing['id'], 'name' => $name],
                'errors' => $errors,
            ]);
        }
        return $this->listPage($errors, $name);
    }

    public function delete(): array
    {
        $this->authentication->requireAdmin();
        requirePost();

        $category = $this->findCategory(positiveInt($_POST['id'] ?? null));
        $this->categoriesTable->delete((int) $category['id']);

        flash('Category "' . $category['name'] . '" has been deleted. Its jokes are now uncategorised.');
        redirect(url('category', 'list'));
        return [];
    }

    private function listPage(array $errors, string $newName): array
    {
        $categories = [];
        foreach ($this->categoriesTable->findAll('name ASC') as $category) {
            $category['jokes'] = $this->jokesTable->total('categoryid', (int) $category['id']);
            $categories[] = $category;
        }

        return page('Manage categories', 'admin_categories.html.php', [
            'categories' => $categories,
            'errors' => $errors,
            'newName' => $newName,
        ]);
    }

    private function findCategory(int $id): array
    {
        $category = $this->categoriesTable->findById($id);
        if ($category === null) {
            throw new HttpError(404, 'That category could not be found.');
        }
        return $category;
    }
}
