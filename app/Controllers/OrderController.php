<?php
declare(strict_types=1);

/** Pemesanan tiket simulasi: tidak ada pembayaran. */
final class OrderController
{
    public const MAX_QUANTITY = 20;

    private static function house(string $slug): array
    {
        return Database::one(
            "SELECT h.*, p.name AS province FROM houses h LEFT JOIN provinces p ON p.id = h.province_id
             WHERE h.slug = ? AND h.status = 'published' AND h.ticket_price IS NOT NULL", [$slug])
            ?? abort(404, 'Tiket untuk rumah adat ini tidak tersedia.');
    }

    public static function form(array $args, array $errors = []): void
    {
        view('orders/form', ['title' => 'Pesan tiket', 'house' => self::house($args['slug']), 'errors' => $errors]);
    }

    public static function store(array $args): void
    {
        $house = self::house($args['slug']);
        $quantity = input('quantity');
        $date = input('visit_date');
        $errors = [];
        if (!ctype_digit($quantity) || (int) $quantity < 1 || (int) $quantity > self::MAX_QUANTITY) {
            $errors[] = 'Jumlah tiket harus 1 sampai ' . self::MAX_QUANTITY . '.';
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+1 year'))) {
            $errors[] = 'Pilih tanggal kunjungan antara hari ini dan satu tahun ke depan.';
        }
        if ($errors) {
            http_response_code(422);
            self::form($args, $errors);
            return;
        }
        // Harga, total, dan pemesan selalu ditentukan server.
        $code = 'RA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        Database::run(
            'INSERT INTO orders (code, user_id, house_id, quantity, unit_price, total_price, visit_date) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$code, Auth::user()['id'], $house['id'], (int) $quantity, $house['ticket_price'],
             (int) $quantity * (int) $house['ticket_price'], $date]);
        flash('Pesanan simulasi dibuat.');
        redirect("/pesanan/$code");
    }

    public static function history(): void
    {
        [$orders, $page, $pages] = paginate('SELECT o.*, h.title',
            'FROM orders o JOIN houses h ON h.id = o.house_id WHERE o.user_id = ?', [Auth::user()['id']], 'o.created_at DESC, o.id DESC');
        view('orders/history', compact('orders', 'page', 'pages') + ['title' => 'Riwayat pesanan']);
    }

    /** Pesanan orang lain dijawab 404 (admin boleh melihat semua). */
    private static function order(string $code): array
    {
        $order = Database::one(
            'SELECT o.*, h.title, u.username FROM orders o JOIN houses h ON h.id = o.house_id JOIN users u ON u.id = o.user_id WHERE o.code = ?', [$code]);
        if (!$order || ((int) $order['user_id'] !== (int) Auth::user()['id'] && !Auth::can('admin'))) {
            abort(404, 'Pesanan tidak ditemukan.');
        }
        return $order;
    }

    public static function show(array $args): void
    {
        view('orders/invoice', ['title' => 'Invoice simulasi', 'order' => self::order($args['code'])]);
    }

    public static function cancel(array $args): void
    {
        $order = self::order($args['code']);
        $done = Database::run("UPDATE orders SET status = 'dibatalkan' WHERE id = ? AND status = 'dipesan'", [$order['id']])->rowCount();
        flash($done ? 'Pesanan dibatalkan.' : 'Pesanan ini sudah tidak bisa dibatalkan.', $done ? 'success' : 'error');
        redirect('/pesanan/' . $order['code']);
    }
}
