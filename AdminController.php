<?php
declare(strict_types=1);

class AdminController
{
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

    public function dashboard(): array
    {
        $this->authentication->requireAdmin();

        $latest = [];
        foreach ($this->jokesTable->findAll('id DESC', 5) as $joke) {
            $author = $this->authorsTable->findById((int) $joke['authorid']);
            $latest[] = [
                'id' => (int) $joke['id'],
                'joketext' => $joke['joketext'],
                'jokedate' => $joke['jokedate'],
                'name' => $author['name'] ?? 'Unknown author',
            ];
        }

        return page('Admin dashboard', 'admin_dashboard.html.php', [
            'counts' => [
                'Jokes' => $this->jokesTable->total(),
                'Authors' => $this->authorsTable->total(),
                'Blocked authors' => $this->authorsTable->total('is_banned', 1),
                'Categories' => $this->categoriesTable->total(),
            ],
            'latestJokes' => $latest,
        ]);
    }
}
