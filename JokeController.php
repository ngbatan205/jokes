<?php
declare(strict_types=1);

class JokeController
{
    private const PER_PAGE = 5;

    private DatabaseTable $jokesTable;
    private DatabaseTable $authorsTable;
    private DatabaseTable $categoriesTable;
    private Authentication $authentication;

    public function __construct(
        DatabaseTable $jokesTable,
        DatabaseTable $authorsTable,
        DatabaseTable $categoriesTable,
        Authentication $authentication
    ) {
        $this->jokesTable = $jokesTable;
        $this->authorsTable = $authorsTable;
        $this->categoriesTable = $categoriesTable;
        $this->authentication = $authentication;
    }

    public function home(): array
    {
        return page('Internet Joke Database', 'home.html.php', [
            'totalJokes' => $this->jokesTable->total(),
            'categories' => $this->categoriesTable->findAll('name ASC'),
        ]);
    }

    public function list(): array
    {
        $search = $_GET['search'] ?? '';
        if (!is_string($search) || mb_strlen($search) > 100) {
            throw new HttpError(400, 'The search text is too long.');
        }
        $search = trim($search);

        $categoryId = null;
        if (isset($_GET['category']) && $_GET['category'] !== '') {
            $categoryId = positiveInt($_GET['category'], 'category');
            if ($this->categoriesTable->findById($categoryId) === null) {
                throw new HttpError(404, 'That category does not exist.');
            }
        }
        $filter = $categoryId === null ? [] : ['categoryid' => $categoryId];

        $totalJokes = $this->jokesTable->totalWhere($filter, 'joketext', $search);
        $totalPages = max(1, (int) ceil($totalJokes / self::PER_PAGE));
        $currentPage = isset($_GET['page']) ? positiveInt($_GET['page'], 'page number') : 1;
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * self::PER_PAGE;

        $result = $this->jokesTable->findWhere($filter, 'joketext', $search, 'jokedate DESC', self::PER_PAGE, $offset);

        $categories = $this->categoriesTable->findAll('name ASC');
        $categoryNames = array_column($categories, 'name', 'id');

        $jokes = [];
        foreach ($result as $joke) {
            $author = $this->authorsTable->findById((int) $joke['authorid']);
            $jokes[] = [
                'id' => (int) $joke['id'],
                'joketext' => $joke['joketext'],
                'jokedate' => $joke['jokedate'],
                'authorid' => (int) $joke['authorid'],
                'name' => $author['name'] ?? 'Unknown author',
                'email' => $author['email'] ?? '',
                'categoryid' => $joke['categoryid'] === null ? null : (int) $joke['categoryid'],
                'category' => $categoryNames[$joke['categoryid']] ?? null,
            ];
        }

        $user = $this->authentication->getUser();

        return page('Joke list', 'jokes.html.php', [
            'jokes' => $jokes,
            'totalJokes' => $totalJokes,
            'search' => $search,
            'categories' => $categories,
            'categoryId' => $categoryId,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'userId' => $user === null ? null : (int) $user['id'],
            'isAdmin' => $user !== null && $user['role'] === 'admin',
        ]);
    }

    public function edit(): array
    {
        $author = $this->authentication->requireUser();
        $categories = $this->categoriesTable->findAll('name ASC');
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            requirePost();

            $data = postGroup('joke');
            $rawId = $data['id'] ?? '';
            $id = $rawId === '' ? null : positiveInt($rawId);
            $joketext = trim($data['joketext'] ?? '');
            $rawCategory = trim($data['categoryid'] ?? '');

            $existing = $id === null ? null : $this->findOwnJoke($id, $author);

            if ($joketext === '') {
                $errors['joketext'] = 'The joke text cannot be empty.';
            } elseif (mb_strlen($joketext) > 2000) {
                $errors['joketext'] = 'The joke must be 2000 characters or fewer.';
            }

            $categoryId = null;
            if ($rawCategory !== '') {
                $categoryId = filter_var($rawCategory, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($categoryId === false || $this->categoriesTable->findById($categoryId) === null) {
                    $errors['categoryid'] = 'Please choose a category from the list.';
                    $categoryId = null;
                }
            }

            if ($errors === []) {
                if ($existing === null) {
                    $this->jokesTable->save([
                        'joketext' => $joketext,
                        'jokedate' => date('Y-m-d'),
                        'authorid' => (int) $author['id'],
                        'categoryid' => $categoryId,
                    ]);
                    flash('Your joke has been added.');
                } else {
                    $this->jokesTable->save([
                        'id' => (int) $existing['id'],
                        'joketext' => $joketext,
                        'categoryid' => $categoryId,
                    ]);
                    flash('Your joke has been updated.');
                }
                redirect(url('joke', 'list'));
            }

            http_response_code(422);
            $joke = ['id' => $id, 'joketext' => $joketext, 'categoryid' => $categoryId];
        } elseif (isset($_GET['id'])) {
            $joke = $this->findOwnJoke(positiveInt($_GET['id']), $author);
        } else {
            $joke = null;
        }

        return page(empty($joke['id']) ? 'Add a joke' : 'Edit joke', 'editjoke.html.php', [
            'joke' => $joke,
            'categories' => $categories,
            'errors' => $errors,
        ]);
    }

    public function delete(): array
    {
        $user = $this->authentication->requireUser();
        requirePost();

        $joke = $this->jokesTable->findById(positiveInt($_POST['id'] ?? null));
        if ($joke === null) {
            throw new HttpError(404, 'That joke could not be found.');
        }
        if ((int) $joke['authorid'] !== (int) $user['id'] && $user['role'] !== 'admin') {
            throw new HttpError(403, 'You can only edit or delete your own jokes.');
        }

        $this->jokesTable->delete((int) $joke['id']);

        flash('The joke has been deleted.');
        redirect(url('joke', 'list'));
        return [];
    }

    private function findOwnJoke(int $id, array $author): array
    {
        $joke = $this->jokesTable->findById($id);

        if ($joke === null) {
            throw new HttpError(404, 'That joke could not be found.');
        }
        if ((int) $joke['authorid'] !== (int) $author['id']) {
            throw new HttpError(403, 'You can only edit or delete your own jokes.');
        }

        return $joke;
    }
}
