<?php
// SERVIDOR: Modelo ProductMovement - Bitácora y transacciones atómicas de stock

require_once __DIR__ . '/../config/database.php';

class ProductMovement
{
    public const TYPES = [
        'in' => 'Entrada',
        'out' => 'Salida',
        'adjustment' => 'Ajuste',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * SERVIDOR: Obtiene el historial cronológico descendente de un producto.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByProductId(int $productId): array
    {
        $sql = 'SELECT pm.id, pm.product_id, pm.member_id, pm.movement_type, pm.quantity, '
            . 'pm.resulting_stock, pm.notes, pm.created_at, '
            . 'm.name AS member_name, m.email AS member_email '
            . 'FROM product_movements pm '
            . 'LEFT JOIN members m ON m.id = pm.member_id '
            . 'WHERE pm.product_id = :product_id '
            . 'ORDER BY pm.created_at DESC, pm.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':product_id' => $productId]);

        return $stmt->fetchAll();
    }

    /**
     * SERVIDOR: Registra un movimiento y actualiza el stock de forma atómica con FOR UPDATE.
     *
     * @return array{ok: bool, error: ?string, resulting_stock: ?int}
     */
    public function recordMovement(
        int $productId,
        string $movementType,
        int $signedQuantity,
        ?int $memberId,
        ?string $notes
    ): array {
        if (!array_key_exists($movementType, self::TYPES) || $signedQuantity === 0) {
            return ['ok' => false, 'error' => 'invalid_movement', 'resulting_stock' => null];
        }

        try {
            $this->db->beginTransaction();

            $lockStmt = $this->db->prepare(
                'SELECT id, stock, status FROM products WHERE id = :id FOR UPDATE'
            );
            $lockStmt->execute([':id' => $productId]);
            $product = $lockStmt->fetch();

            if ($product === false) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'not_found', 'resulting_stock' => null];
            }

            if ($movementType === 'out' && ($product['status'] ?? '') !== 'available') {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'product_inactive', 'resulting_stock' => null];
            }

            $currentStock = (int) $product['stock'];
            $newStock = $currentStock + $signedQuantity;

            if ($newStock < 0) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'insufficient_stock', 'resulting_stock' => null];
            }

            $updateStmt = $this->db->prepare(
                'UPDATE products SET stock = :stock WHERE id = :id'
            );
            $updateStmt->execute([
                ':stock' => $newStock,
                ':id' => $productId,
            ]);

            $insertStmt = $this->db->prepare(
                'INSERT INTO product_movements (product_id, member_id, movement_type, quantity, '
                . 'resulting_stock, notes) '
                . 'VALUES (:product_id, :member_id, :movement_type, :quantity, :resulting_stock, :notes)'
            );
            $insertStmt->execute([
                ':product_id' => $productId,
                ':member_id' => $memberId,
                ':movement_type' => $movementType,
                ':quantity' => $signedQuantity,
                ':resulting_stock' => $newStock,
                ':notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);

            $this->db->commit();

            return ['ok' => true, 'error' => null, 'resulting_stock' => $newStock];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'error' => 'movement_failed', 'resulting_stock' => null];
        }
    }
}
