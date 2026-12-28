<?php
declare(strict_types=1);

final class PublicController
{
    public const HOUSE_SELECT = 'SELECT h.*, p.name AS province, r.name AS region, c.name AS category';
    public const HOUSE_FROM = 'FROM houses h
        LEFT JOIN provinces p ON p.id = h.province_id
        LEFT JOIN regions r ON r.id = p.region_id
        LEFT JOIN categories c ON c.id = h.category_id';

    public static function home(): void
    {
        $from = self::HOUSE_SELECT . ' ' . self::HOUSE_FROM . " WHERE h.status = 'published'";
        view('public/home', [
            'title' => 'Rumah adat Indonesia',
            'featured' => Database::all("$from ORDER BY h.featured DESC, h.published_at DESC, h.id LIMIT 4"),
            'regions' => Database::all(
                "SELECT r.name, r.slug, COUNT(h.id) AS total, GROUP_CONCAT(h.title ORDER BY h.title SEPARATOR ', ') AS names
                 FROM regions r
                 LEFT JOIN provinces p ON p.region_id = r.id
                 LEFT JOIN houses h ON h.province_id = p.id AND h.status = 'published'
                 GROUP BY r.id ORDER BY r.id"),
            'articles' => Database::all("SELECT * FROM articles WHERE status = 'published' ORDER BY published_at DESC, id DESC LIMIT 3"),
            'total' => (int) Database::value("SELECT COUNT(*) FROM houses WHERE status = 'published'"),
        ]);
    }

    public static function explore(): void
    {
        $filters = ['q' => mb_substr(input('q'), 0, 80), 'wilayah' => input('wilayah'), 'provinsi' => input('provinsi'), 'kategori' => input('kategori')];
        $where = "WHERE h.status = 'published'";
        $params = [];
        if ($filters['q'] !== '') {
            $where .= ' AND (h.title LIKE ? OR h.body LIKE ? OR p.name LIKE ?)';
            array_push($params, like($filters['q']), like($filters['q']), like($filters['q']));
        }
        foreach (['wilayah' => 'r.slug', 'provinsi' => 'p.id', 'kategori' => 'c.slug'] as $key => $column) {
            if ($filters[$key] !== '') {
                $where .= " AND $column = ?";
                $params[] = $filters[$key];
            }
        }
        [$houses, $page, $pages, $total] = paginate(self::HOUSE_SELECT, self::HOUSE_FROM . " $where", $params, 'h.title, h.id');
        view('public/explore', compact('filters', 'houses', 'page', 'pages', 'total') + [
            'title' => 'Jelajah rumah adat',
            'regions' => Database::all('SELECT slug, name FROM regions ORDER BY id'),
            'provinces' => Database::all('SELECT id, name FROM provinces ORDER BY name'),
            'categories' => Database::all("SELECT slug, name FROM categories WHERE type = 'house' ORDER BY name"),
        ]);
    }

    public static function house(array $args): void
    {
        $house = Database::one(self::HOUSE_SELECT . ' ' . self::HOUSE_FROM . " WHERE h.slug = ? AND h.status = 'published'", [$args['slug']])
            ?? abort(404, 'Rumah adat ini tidak ditemukan.');
        self::showHouse($house);
    }

    public static function showHouse(array $house, bool $preview = false): void
    {
        view('public/house', [
            'title' => $house['title'],
            'house' => $house,
            'preview' => $preview,
            'gallery' => Database::all('SELECT * FROM house_images WHERE house_id = ? ORDER BY id', [$house['id']]),
            'related' => Database::all(
                self::HOUSE_SELECT . ' ' . self::HOUSE_FROM . " WHERE h.status = 'published' AND h.id <> ? AND r.name = ? ORDER BY h.title LIMIT 4",
                [$house['id'], $house['region'] ?? '']),
        ]);
    }

    public static function articles(): void
    {
        $category = input('kategori');
        $from = "FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE a.status = 'published'";
        $params = [];
        if ($category !== '') {
            $from .= ' AND c.slug = ?';
            $params[] = $category;
        }
        [$articles, $page, $pages] = paginate('SELECT a.*, c.name AS category', $from, $params, 'a.published_at DESC, a.id DESC', 9);
        view('public/articles', compact('articles', 'page', 'pages', 'category') + [
            'title' => 'Artikel',
            'categories' => Database::all("SELECT slug, name FROM categories WHERE type = 'article' ORDER BY name"),
        ]);
    }

    public static function article(array $args): void
    {
        $article = Database::one(
            "SELECT a.*, c.name AS category FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE a.slug = ? AND a.status = 'published'",
            [$args['slug']]) ?? abort(404, 'Artikel ini tidak ditemukan.');
        self::showArticle($article);
    }

    public static function showArticle(array $article, bool $preview = false): void
    {
        view('public/article', [
            'title' => $article['title'],
            'article' => $article,
            'preview' => $preview,
            'related' => Database::all(
                "SELECT * FROM articles WHERE status = 'published' AND id <> ? ORDER BY (category_id <=> ?) DESC, published_at DESC LIMIT 3",
                [$article['id'], $article['category_id']]),
        ]);
    }

    public static function about(): void
    {
        view('public/about', ['title' => 'Tentang']);
    }

    /** Gambar unggahan disajikan lewat PHP; folder storage tidak terbuka ke web. */
    public static function media(array $args): void
    {
        $file = $args['file'];
        $path = ROOT . "/storage/uploads/$file";
        if (!preg_match('/^[a-f0-9]{32}\.jpg$/D', $file) || !is_file($path)) {
            http_response_code(404);
            return;
        }
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($path));
        readfile($path);
    }
}
