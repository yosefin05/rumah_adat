<?php
declare(strict_types=1);

/** Khusus admin: pengguna dan pesanan. */
final class UserController
{
    public const ROLES = ['user' => 'Pengguna', 'editor' => 'Editor', 'admin' => 'Admin'];
    public const ORDER_STATUSES = ['dipesan' => 'Dipesan', 'dikonfirmasi' => 'Dikonfirmasi', 'dibatalkan' => 'Dibatalkan'];

    public static function index(): void
    {
        $q = mb_substr(input('q'), 0, 80);
        $params = $q === '' ? [] : [like($q), like($q)];
        [$users, $page, $pages] = paginate('SELECT id, username, email, role, is_active',
            'FROM users' . ($q === '' ? '' : ' WHERE username LIKE ? OR email LIKE ?'), $params, 'username', 15);
        view('admin/users', compact('users', 'page', 'pages', 'q') + ['title' => 'Pengguna'], 'admin');
    }

    public static function update(array $args): void
    {
        $user = Database::one('SELECT id FROM users WHERE id = ?', [$args['id']]) ?? abort(404, 'Pengguna tidak ditemukan.');
        $role = input('role');
        $active = input('is_active') === '1' ? 1 : 0;
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (!isset(self::ROLES[$role]) || ($password !== '' && (strlen($password) < 8 || strlen($password) > 72))) {
            flash('Role tidak dikenal atau password baru bukan 8–72 karakter.', 'error');
        } elseif ((int) $user['id'] === (int) Auth::user()['id'] && ($role !== 'admin' || !$active)) {
            // Mencegah admin terakhir mengunci dirinya sendiri.
            flash('Anda tidak bisa menurunkan role atau menonaktifkan akun sendiri.', 'error');
        } else {
            Database::run('UPDATE users SET role = ?, is_active = ? WHERE id = ?', [$role, $active, $user['id']]);
            if ($password !== '') {
                Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            flash('Akun diperbarui.');
        }
        redirect('/admin/pengguna');
    }

    public static function orders(): void
    {
        $q = mb_substr(input('q'), 0, 80);
        $status = input('status');
        $where = 'WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $where .= ' AND (o.code LIKE ? OR u.username LIKE ? OR h.title LIKE ?)';
            array_push($params, like($q), like($q), like($q));
        }
        if (isset(self::ORDER_STATUSES[$status])) {
            $where .= ' AND o.status = ?';
            $params[] = $status;
        }
        [$orders, $page, $pages] = paginate('SELECT o.*, u.username, h.title',
            "FROM orders o JOIN users u ON u.id = o.user_id JOIN houses h ON h.id = o.house_id $where", $params, 'o.created_at DESC, o.id DESC', 15);
        view('admin/orders', compact('orders', 'page', 'pages', 'q', 'status') + ['title' => 'Pesanan'], 'admin');
    }

    public static function orderStatus(array $args): void
    {
        $status = input('status');
        if (isset(self::ORDER_STATUSES[$status])) {
            Database::run('UPDATE orders SET status = ? WHERE id = ?', [$status, $args['id']]);
            flash('Status pesanan diperbarui.');
        }
        redirect('/admin/pesanan');
    }
}
