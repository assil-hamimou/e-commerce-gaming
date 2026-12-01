<?php
/** Data access for the admin area. Keep SQL and persistence out of templates. */
final class AdminModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Return the counts and revenue shown on the admin overview. */
    public function getDashboardStats(): array
    {
        return [
            'totalGames' => (int)$this->db->query('SELECT COUNT(*) FROM games')->fetchColumn(),
            'totalUsers' => (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn(),
            'totalOrders' => (int)$this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
            'totalRevenue' => (float)$this->db->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_status = 'paid' AND status != 'cancelled'")->fetchColumn(),
            'pendingOrders' => (int)$this->db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
            'lowStockCount' => (int)$this->db->query('SELECT COUNT(*) FROM games WHERE stock <= 5')->fetchColumn(),
        ];
    }

    /** Fetch product and lookup records used by the admin views. */
    public function getCatalogData(): array
    {
        return [
            'games_list' => $this->db->query("SELECT g.*, p.name AS platform_name, c.name AS category_name, (SELECT COUNT(*) FROM product_codes pc WHERE pc.game_id=g.id AND pc.status='available') AS available_codes FROM games g LEFT JOIN platforms p ON g.platform_id = p.id LEFT JOIN categories c ON g.category_id = c.id ORDER BY g.id DESC")->fetchAll(),
            'categories' => $this->db->query('SELECT * FROM categories')->fetchAll(),
            'platforms' => $this->db->query('SELECT * FROM platforms')->fetchAll(),
            'users_list' => $this->db->query('SELECT * FROM users ORDER BY created_at DESC')->fetchAll(),
        ];
    }

    /** Fetch recent orders and their customer information. */
    public function getRecentOrders(): array
    {
        return $this->db->query("SELECT o.*, u.username, COALESCE(NULLIF(o.shipping_address,''), u.email) AS email FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 10")->fetchAll();
    }

    /** Fetch line items for the orders table, indexed by order ID for the view. */
    public function getOrderItems(): array
    {
        $items = [];
        $rows = $this->db->query('SELECT order_id, oi.id, oi.game_id, title, quantity FROM order_items oi JOIN games g ON g.id = oi.game_id ORDER BY order_id DESC, oi.id')->fetchAll();
        foreach ($rows as $item) {
            $items[$item['order_id']][] = $item;
        }
        return $items;
    }

    /** Create a product from validated form fields. */
    public function addGame(array $values): void
    {
        $sql = 'INSERT INTO games (title,slug,short_description,description,price,old_price,stock,category_id,platform_id,publisher,release_date,rating,is_featured,is_new) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
        $this->db->prepare($sql)->execute(array_values($values));
    }

    /** Remove a product selected by its numeric database ID. */
    public function deleteGame(int $gameId): void
    {
        $this->db->prepare('DELETE FROM games WHERE id = ?')->execute([$gameId]);
    }

    /** Set a validated order lifecycle status. */
    public function updateOrderStatus(string $status, int $orderId): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT status, payment_status FROM orders WHERE id=? FOR UPDATE');
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            if (!$order) throw new RuntimeException('Commande introuvable.');
            if ($order['status'] === 'cancelled' && $status !== 'cancelled') throw new RuntimeException('Une commande annulée ne peut pas être réactivée.');
            if ($status === 'cancelled' && $order['payment_status'] === 'paid') throw new RuntimeException('Un paiement reçu doit être remboursé avant toute annulation.');
            if ($status === 'cancelled' && $order['status'] !== 'cancelled') {
                $items = $this->db->prepare('SELECT game_id, quantity FROM order_items WHERE order_id=?');
                $items->execute([$orderId]);
                $restore = $this->db->prepare('UPDATE games SET stock=stock+? WHERE id=?');
                foreach ($items->fetchAll() as $item) $restore->execute([(int)$item['quantity'], (int)$item['game_id']]);
            }
            $this->db->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$status, $orderId]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /** Add received units to an existing product's available stock. */
    public function addStock(int $gameId, int $quantity): bool
    {
        $statement = $this->db->prepare('UPDATE games SET stock = stock + ? WHERE id = ?');
        $statement->execute([$quantity, $gameId]);
        return $statement->rowCount() > 0;
    }

    /** Add real single-use codes and keep the physical stock counter in sync. */
    public function addProductCodes(int $gameId, array $codes): int
    {
        $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare("INSERT IGNORE INTO product_codes (game_id, code_value) VALUES (?,?)");
            $added = 0;
            foreach ($codes as $code) {
                $code = trim((string)$code);
                if ($code === '' || strlen($code) > 255) continue;
                $insert->execute([$gameId, $code]);
                $added += $insert->rowCount();
            }
            if ($added > 0) $this->db->prepare('UPDATE games SET stock=stock+? WHERE id=?')->execute([$added, $gameId]);
            $this->db->commit();
            return $added;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /** Confirm payment only when enough unused keys can be assigned atomically. */
    public function confirmPayment(int $orderId): array
    {
        $this->db->beginTransaction();
        try {
            $orderStmt = $this->db->prepare("SELECT o.*, COALESCE(NULLIF(o.shipping_address,''),u.email) AS recipient FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=? FOR UPDATE");
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();
            if (!$order) throw new RuntimeException('Commande introuvable.');
            if ($order['status'] === 'cancelled') throw new RuntimeException('Cette commande est annulée.');
            if (!filter_var($order['recipient'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Adresse e-mail du client invalide.');

            $itemsStmt = $this->db->prepare('SELECT oi.id, oi.game_id, oi.quantity, g.title FROM order_items oi JOIN games g ON g.id=oi.game_id WHERE oi.order_id=?');
            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll();
            if (!$items) throw new RuntimeException('Cette commande ne contient aucun produit.');

            $selectCodes = $this->db->prepare("SELECT id, code_value FROM product_codes WHERE game_id=? AND status='available' ORDER BY id LIMIT ? FOR UPDATE");
            $assignCode = $this->db->prepare("UPDATE product_codes SET status='delivered', order_item_id=? WHERE id=? AND status='available'");
            $allocated = [];
            foreach ($items as $item) {
                $codes = [];
                if ($order['payment_status'] === 'paid') {
                    $codeStmt = $this->db->prepare("SELECT code_value FROM product_codes WHERE order_item_id=? AND status='delivered' ORDER BY id");
                    $codeStmt->execute([(int)$item['id']]);
                    $codes = $codeStmt->fetchAll(PDO::FETCH_COLUMN);
                } else {
                    $selectCodes->bindValue(1, (int)$item['game_id'], PDO::PARAM_INT);
                    $selectCodes->bindValue(2, (int)$item['quantity'], PDO::PARAM_INT);
                    $selectCodes->execute();
                    $codeRows = $selectCodes->fetchAll();
                    if (count($codeRows) !== (int)$item['quantity']) throw new RuntimeException('Codes numériques insuffisants pour « ' . $item['title'] . ' ». Ajoutez les codes avant de confirmer le paiement.');
                    foreach ($codeRows as $codeRow) {
                        $assignCode->execute([(int)$item['id'], (int)$codeRow['id']]);
                        $codes[] = $codeRow['code_value'];
                    }
                }
                if (count($codes) !== (int)$item['quantity']) throw new RuntimeException('Les codes de « ' . $item['title'] . ' » ne sont pas tous associés à cette commande.');
                $allocated[] = ['title' => $item['title'], 'codes' => $codes];
            }

            if ($order['payment_status'] !== 'paid') {
                $this->db->prepare("UPDATE orders SET payment_status='paid', status=IF(status='pending','processing',status) WHERE id=?")->execute([$orderId]);
            }
            $this->db->commit();
            return ['id' => $orderId, 'email' => $order['recipient'], 'total' => (float)$order['total'], 'items' => $allocated];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /** Mark delivery mail as sent so the dashboard can show its state. */
    public function markCodesEmailed(int $orderId): void
    {
        $this->db->prepare('UPDATE orders SET codes_emailed_at=CURRENT_TIMESTAMP WHERE id=? AND payment_status=\'paid\'')->execute([$orderId]);
    }
}
