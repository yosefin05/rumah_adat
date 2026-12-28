<?php
declare(strict_types=1);

final class DashboardController
{
    public static function index(): void
    {
        $counts = [];
        foreach (['houses', 'articles'] as $table) {
            $counts[$table] = ['draft' => 0, 'published' => 0, 'archived' => 0];
            foreach (Database::all("SELECT status, COUNT(*) AS total FROM $table GROUP BY status") as $row) {
                $counts[$table][$row['status']] = (int) $row['total'];
            }
        }
        view('admin/dashboard', [
            'title' => 'Ringkasan',
            'counts' => $counts,
            'recent' => Database::all(
                "(SELECT 'rumah' AS type, id, title, status, updated_at FROM houses)
                 UNION ALL (SELECT 'artikel', id, title, status, updated_at FROM articles)
                 ORDER BY updated_at DESC, id DESC LIMIT 8"),
            'empty' => Database::all(
                "SELECT p.name FROM provinces p
                 WHERE NOT EXISTS (SELECT 1 FROM houses h WHERE h.province_id = p.id AND h.status = 'published') ORDER BY p.name"),
            'incomplete' => (int) Database::value(
                "SELECT COUNT(*) FROM houses WHERE status = 'published' AND (history IS NULL OR architecture IS NULL OR materials IS NULL OR philosophy IS NULL)"),
        ], 'admin');
    }
}
