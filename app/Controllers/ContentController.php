<?php
declare(strict_types=1);

/** Pengelolaan rumah adat dan artikel; keduanya memakai alur yang sama. */
final class ContentController
{
    public const STATUSES = ['draft' => 'Draft', 'published' => 'Terbit', 'archived' => 'Arsip'];

    public const TYPES = [
        'rumah' => [
            'table' => 'houses',
            'label' => 'Rumah adat',
            'category' => 'house',
            'fields' => [
                'body' => 'Deskripsi',
                'history' => 'Sejarah',
                'architecture' => 'Karakteristik arsitektur',
                'materials' => 'Material dan struktur',
                'philosophy' => 'Makna filosofis',
                'extra' => 'Informasi tambahan'
            ]
        ],
        'artikel' => ['table' => 'articles', 'label' => 'Artikel', 'category' => 'article', 'fields' => ['body' => 'Isi artikel']],
    ];

    private static function find(array $args): array
    {
        $table = self::TYPES[$args['type']]['table'];
        return Database::one("SELECT * FROM $table WHERE id = ?", [$args['id']]) ?? abort(404, 'Konten tidak ditemukan.');
    }

    public static function index(array $args): void
    {
        $type = $args['type'];
        $config = self::TYPES[$type];
        $q = mb_substr(input('q'), 0, 80);
        $status = input('status');
        $where = 'WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $where .= ' AND x.title LIKE ?';
            $params[] = like($q);
        }
        if (isset(self::STATUSES[$status])) {
            $where .= ' AND x.status = ?';
            $params[] = $status;
        }
        [$items, $page, $pages, $total] = paginate(
            'SELECT x.*, c.name AS category',
            "FROM {$config['table']} x LEFT JOIN categories c ON c.id = x.category_id $where",
            $params,
            'x.updated_at DESC, x.id DESC',
            15
        );
        view('admin/list', compact('type', 'config', 'q', 'status', 'items', 'page', 'pages', 'total') + ['title' => $config['label']], 'admin');
    }

    private static function form(string $type, array $item, array $errors = []): void
    {
        $config = self::TYPES[$type];
        $id = $item['id'] ?? null;

        $gallery = [];
        $articleGallery = [];
        $sources = [];

        if ($id) {
            if ($type === 'rumah') {
                $gallery = Database::all(
                    'SELECT * FROM house_images WHERE house_id = ? ORDER BY id',
                    [$id]
                );
            } else {
                $articleGallery = Database::all(
                    'SELECT * FROM article_images WHERE article_id = ? ORDER BY id',
                    [$id]
                );
            }

            $column = $type === 'rumah' ? 'house_id' : 'article_id';

            $sources = Database::all(
                "SELECT * FROM content_sources WHERE $column = ? ORDER BY id DESC",
                [$id]
            );
        }

        view('admin/form', [
            'title' => (empty($id) ? 'Tambah ' : 'Ubah ') . strtolower($config['label']),
            'type' => $type,
            'config' => $config,
            'item' => $item,
            'errors' => $errors,
            'categories' => Database::all(
                'SELECT id, name FROM categories WHERE type = ? ORDER BY name',
                [$config['category']]
            ),
            'provinces' => $type === 'rumah'
                ? Database::all('SELECT id, name FROM provinces ORDER BY name')
                : [],
            'gallery' => $gallery,
            'articleGallery' => $articleGallery,
            'sources' => $sources,
        ], 'admin');
    }

    public static function create(array $args): void
    {
        self::form($args['type'], ['status' => 'draft']);
    }

    public static function edit(array $args): void
    {
        self::form($args['type'], self::find($args));
    }

    public static function store(array $args): void
    {
        self::save($args['type'], null);
    }

    public static function update(array $args): void
    {
        self::save($args['type'], self::find($args));
    }

    private static function save(string $type, ?array $old): void
    {
        $config = self::TYPES[$type];
        $table = $config['table'];
        $errors = [];
        $data = ['title' => input('title'), 'excerpt' => input('excerpt'), 'status' => input('status')];
        foreach ($config['fields'] as $field => $label) {
            $data[$field] = input($field) === '' ? null : input($field);
            if (strlen((string) $data[$field]) > 60000) {
                $errors[] = "$label terlalu panjang.";
            }
        }
        if ($data['title'] === '' || mb_strlen($data['title']) > 160) {
            $errors[] = 'Judul wajib diisi, maksimal 160 karakter.';
        }
        if (mb_strlen($data['excerpt']) > 400) {
            $errors[] = 'Ringkasan maksimal 400 karakter.';
        }
        if (!isset(self::STATUSES[$data['status']])) {
            $errors[] = 'Status tidak dikenal.';
        }
        $data['category_id'] = Database::value('SELECT id FROM categories WHERE id = ? AND type = ?', [(int) input('category_id'), $config['category']]);
        if ($type === 'rumah') {
            $data['province_id'] = Database::value('SELECT id FROM provinces WHERE id = ?', [(int) input('province_id')]);
            $price = input('ticket_price');
            if ($price !== '' && (!ctype_digit($price) || (int) $price > 100_000_000)) {
                $errors[] = 'Harga tiket harus angka bulat 0 sampai 100.000.000, tanpa titik.';
            }
            $data['ticket_price'] = $price === '' || !ctype_digit($price) ? null : (int) $price;
            $data['featured'] = input('featured') === '1' ? 1 : 0;
        }
        if ($data['status'] === 'published') {
            if ($data['body'] === null || $data['excerpt'] === '') {
                $errors[] = 'Konten terbit memerlukan ringkasan dan isi utama.';
            }
            if ($type === 'rumah' && !$data['province_id']) {
                $errors[] = 'Pilih provinsi sebelum menerbitkan.';
            }
        }
        $upload = null;
        if (!$errors) {
            try {
                $upload = Upload::image('cover');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($errors) {
            http_response_code(422);
            self::form($type, array_merge($old ?? [], $data, ['ticket_price' => input('ticket_price')]), $errors);
            return;
        }
        if ($upload) {
            $data['cover_image'] = $upload;
        }
        if ($data['status'] === 'published' && empty($old['published_at'])) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }
        if ($old) {
            $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($data)));
            Database::run("UPDATE $table SET $set WHERE id = ?", [...array_values($data), $old['id']]);
            $id = $old['id'];
            if ($upload) {
                Upload::delete($old['cover_image']);
            }
        } else {
            $data['slug'] = unique_slug($table, $data['title']);
            $columns = implode(', ', array_keys($data));
            $marks = implode(', ', array_fill(0, count($data), '?'));
            Database::run("INSERT INTO $table ($columns) VALUES ($marks)", array_values($data));
            $id = Database::pdo()->lastInsertId();
        }
        flash('Perubahan disimpan.');
        redirect("/admin/$type/$id");
    }

    public static function preview(array $args): void
    {
        $item = self::find($args);
        if ($args['type'] === 'rumah') {
            $item = Database::one(PublicController::HOUSE_SELECT . ' ' . PublicController::HOUSE_FROM . ' WHERE h.id = ?', [$item['id']]);
            PublicController::showHouse($item, true);
            return;
        }
        $item['category'] = Database::value('SELECT name FROM categories WHERE id = ?', [$item['category_id']]);
        PublicController::showArticle($item, true);
    }

    public static function destroy(array $args): void
    {
        $type = $args['type'];
        $item = self::find($args);
        $back = "/admin/$type/{$item['id']}";
        // Hapus permanen hanya untuk konten yang sudah diarsipkan.
        if ($item['status'] !== 'archived') {
            flash('Arsipkan konten ini terlebih dahulu sebelum menghapusnya.', 'error');
            redirect($back);
        }
        if ($type === 'rumah' && Database::value('SELECT 1 FROM orders WHERE house_id = ?', [$item['id']])) {
            flash('Rumah adat ini punya riwayat pesanan, jadi hanya bisa diarsipkan.', 'error');
            redirect($back);
        }
        $images = $type === 'rumah' ? Database::all('SELECT path FROM house_images WHERE house_id = ?', [$item['id']]) : [];
        Database::run('DELETE FROM ' . self::TYPES[$type]['table'] . ' WHERE id = ?', [$item['id']]);
        Upload::delete($item['cover_image']);
        foreach ($images as $image) {
            Upload::delete($image['path']);
        }
        flash('Konten dihapus.');
        redirect("/admin/$type");
    }

    public static function addImage(array $args): void
    {
        $house = self::find(['type' => 'rumah', 'id' => $args['id']]);
        try {
            $path = Upload::image('image');
            if ($path) {
                Database::run(
                    'INSERT INTO house_images (house_id, path, caption) VALUES (?, ?, ?)',
                    [$house['id'], $path, mb_substr(input('caption'), 0, 200)]
                );
                flash('Foto ditambahkan ke galeri.');
            } else {
                flash('Pilih berkas gambar terlebih dahulu.', 'error');
            }
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'error');
        }
        redirect("/admin/rumah/{$house['id']}");
    }

    public static function removeImage(array $args): void
    {
        $image = Database::one('SELECT * FROM house_images WHERE id = ?', [$args['id']]) ?? abort(404);
        Database::run('DELETE FROM house_images WHERE id = ?', [$image['id']]);
        Upload::delete($image['path']);
        flash('Foto dihapus dari galeri.');
        redirect("/admin/rumah/{$image['house_id']}");
    }

    public static function addSource(array $args): void
    {
        $type = $args['type'];
        $item = self::find($args);

        $title = mb_substr(input('source_title'), 0, 255);
        $url = trim(input('source_url'));
        $author = mb_substr(input('source_author'), 0, 160);
        $publisher = mb_substr(input('source_publisher'), 0, 160);
        $notes = input('source_notes');

        if (
            $title === '' || !filter_var($url, FILTER_VALIDATE_URL)
            || !in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
        ) {
            flash('Judul sumber dan URL HTTP/HTTPS yang valid wajib diisi.', 'error');
            redirect("/admin/$type/{$item['id']}");
        }

        $column = $type === 'rumah' ? 'house_id' : 'article_id';

        Database::run(
            "INSERT INTO content_sources
        ($column, source_type, title, url, author, publisher, notes, verification_status)
        VALUES (?, 'website', ?, ?, ?, ?, ?, 'pending')",
            [
                $item['id'],
                $title,
                $url,
                $author ?: null,
                $publisher ?: null,
                $notes ?: null,
            ]
        );

        flash('Sumber referensi ditambahkan dengan status menunggu verifikasi.');
        redirect("/admin/$type/{$item['id']}");
    }

    public static function removeSource(array $args): void
    {
        $source = Database::one(
            'SELECT * FROM content_sources WHERE id = ?',
            [$args['id']]
        ) ?? abort(404, 'Sumber tidak ditemukan.');

        Database::run('DELETE FROM content_sources WHERE id = ?', [$source['id']]);

        $type = $source['house_id'] ? 'rumah' : 'artikel';
        $contentId = $source['house_id'] ?: $source['article_id'];

        flash('Sumber referensi dihapus.');
        redirect("/admin/$type/$contentId");
    }

    public static function addArticleImage(array $args): void
    {
        $article = self::find(['type' => 'artikel', 'id' => $args['id']]);

        try {
            $path = Upload::image('image');

            if (!$path) {
                flash('Pilih gambar terlebih dahulu.', 'error');
                redirect("/admin/artikel/{$article['id']}");
            }

            $sourceUrl = trim(input('source_url'));

            Database::run(
                'INSERT INTO article_images
            (article_id, path, caption, source_url, photographer, license, attribution, alt_text)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $article['id'],
                    $path,
                    mb_substr(input('caption'), 0, 200),
                    $sourceUrl ?: null,
                    mb_substr(input('photographer'), 0, 160) ?: null,
                    mb_substr(input('license'), 0, 120) ?: null,
                    input('attribution') ?: null,
                    mb_substr(input('alt_text'), 0, 255) ?: null,
                ]
            );

            flash('Foto artikel ditambahkan dengan status menunggu pemeriksaan.');
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'error');
        }

        redirect("/admin/artikel/{$article['id']}");
    }

    public static function removeArticleImage(array $args): void
    {
        $image = Database::one(
            'SELECT * FROM article_images WHERE id = ?',
            [$args['id']]
        ) ?? abort(404);

        Database::run('DELETE FROM article_images WHERE id = ?', [$image['id']]);
        Upload::delete($image['path']);

        flash('Foto artikel dihapus dari galeri.');
        redirect("/admin/artikel/{$image['article_id']}");
    }
}
