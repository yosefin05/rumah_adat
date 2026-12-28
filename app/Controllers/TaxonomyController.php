<?php
declare(strict_types=1);

/** Wilayah, provinsi, dan kategori. */
final class TaxonomyController
{
    private const TABLES = ['wilayah' => 'regions', 'provinsi' => 'provinces', 'kategori' => 'categories'];

    public static function index(): void
    {
        view('admin/taxonomy', [
            'title' => 'Wilayah dan kategori',
            'regions' => Database::all('SELECT r.*, COUNT(p.id) AS used FROM regions r LEFT JOIN provinces p ON p.region_id = r.id GROUP BY r.id ORDER BY r.id'),
            'provinces' => Database::all('SELECT p.*, COUNT(h.id) AS used FROM provinces p LEFT JOIN houses h ON h.province_id = p.id GROUP BY p.id ORDER BY p.name'),
            'categories' => Database::all(
                'SELECT c.*, (SELECT COUNT(*) FROM houses h WHERE h.category_id = c.id) + (SELECT COUNT(*) FROM articles a WHERE a.category_id = c.id) AS used
                 FROM categories c ORDER BY c.type, c.name'),
        ], 'admin');
    }

    /** Menambah baris baru, atau mengganti nama bila id dikirim. */
    public static function save(array $args): void
    {
        $kind = $args['kind'];
        $table = self::TABLES[$kind] ?? abort(404);
        $name = input('name');
        $id = (int) input('id');
        if ($name === '' || mb_strlen($name) > 80) {
            flash('Nama wajib diisi, maksimal 80 karakter.', 'error');
            redirect('/admin/taksonomi');
        }
        try {
            if ($id) {
                Database::run("UPDATE $table SET name = ? WHERE id = ?", [$name, $id]);
            } elseif ($kind === 'wilayah') {
                Database::run('INSERT INTO regions (name, slug) VALUES (?, ?)', [$name, unique_slug('regions', $name)]);
            } elseif ($kind === 'provinsi') {
                Database::run('INSERT INTO provinces (region_id, name) VALUES (?, ?)', [(int) input('region_id'), $name]);
            } else {
                $type = input('type') === 'article' ? 'article' : 'house';
                Database::run('INSERT INTO categories (type, name, slug) VALUES (?, ?, ?)', [$type, $name, unique_slug('categories', $name)]);
            }
            flash('Tersimpan.');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            flash('Nama sudah ada atau pilihan induk tidak valid.', 'error');
        }
        redirect('/admin/taksonomi');
    }

    public static function destroy(array $args): void
    {
        $table = self::TABLES[$args['kind']] ?? abort(404);
        try {
            Database::run("DELETE FROM $table WHERE id = ?", [$args['id']]);
            flash('Dihapus.');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            flash('Masih dipakai oleh data lain, jadi tidak bisa dihapus.', 'error');
        }
        redirect('/admin/taksonomi');
    }
}
