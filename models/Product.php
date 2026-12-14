<?php
// SERVIDOR: Modelo Product - Gestiona catálogo de productos y existencias en PostgreSQL

require_once __DIR__ . '/../config/database.php';

class Product
{
    public const CATEGORIES = [
        'Suplementos' => 'Suplementos',
        'Bebidas' => 'Bebidas',
        'Indumentaria' => 'Indumentaria',
        'Accesorios' => 'Accesorios',
        'Equipamiento' => 'Equipamiento',
        'Otros' => 'Otros',
    ];

    public const STATUSES = [
        'available' => 'Disponible',
        'inactive' => 'Inactivo',
    ];

    public const STOCK_ALERTS = [
        'all' => 'Todos',
        'low' => 'Stock bajo o agotado',
        'out' => 'Solo agotados',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * SERVIDOR: Calcula el nivel de inventario de acuerdo con stock actual y mínimo.
     */
    public static function getStockLevel(int $stock, int $minStock): string
    {
        if ($stock <= 0) {
            return 'Sin stock';
        }

        if ($stock <= $minStock) {
            return 'Stock bajo';
        }

        return 'En stock';
    }

    /**
     * SERVIDOR: Lista productos aplicando filtros opcionales de catálogo y stock.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT p.id, p.sku, p.name, p.category, p.price, p.stock, p.min_stock, '
            . 'p.description, p.status, p.created_at, '
            . 'COALESCE(mc.movement_count, 0) AS movement_count '
            . 'FROM products p '
            . 'LEFT JOIN (SELECT product_id, COUNT(*) AS movement_count '
            . 'FROM product_movements GROUP BY product_id) mc '
            . 'ON mc.product_id = p.id '
            . 'WHERE 1 = 1';

        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (p.name ILIKE :search OR p.sku ILIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        $category = (string) ($filters['category'] ?? '');
        if ($category !== '' && array_key_exists($category, self::CATEGORIES)) {
            $sql .= ' AND p.category = :category';
            $params[':category'] = $category;
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status !== '' && array_key_exists($status, self::STATUSES)) {
            $sql .= ' AND p.status = :status';
            $params[':status'] = $status;
        }

        $stockAlert = (string) ($filters['stock_alert'] ?? 'all');
        if ($stockAlert === 'low') {
            $sql .= ' AND p.stock <= p.min_stock';
        } elseif ($stockAlert === 'out') {
            $sql .= ' AND p.stock = 0';
        }

        $sql .= ' ORDER BY p.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * SERVIDOR: Retorna conteos globales de inventario para tarjetas resumen.
     *
     * @return array{total: int, low_stock: int, out_of_stock: int}
     */
    public function getSummary(): array
    {
        $sql = 'SELECT COUNT(*) AS total, '
            . 'COALESCE(SUM(CASE WHEN stock > 0 AND stock <= min_stock THEN 1 ELSE 0 END), 0) AS low_stock, '
            . 'COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) AS out_of_stock '
            . 'FROM products';

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $row = $stmt->fetch();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'low_stock' => (int) ($row['low_stock'] ?? 0),
            'out_of_stock' => (int) ($row['out_of_stock'] ?? 0),
        ];
    }

    /**
     * SERVIDOR: Obtiene un producto específico por su ID junto con conteo de movimientos.
     *
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT p.id, p.sku, p.name, p.category, p.price, p.stock, p.min_stock, '
            . 'p.description, p.status, p.created_at, '
            . 'COALESCE(mc.movement_count, 0) AS movement_count '
            . 'FROM products p '
            . 'LEFT JOIN (SELECT product_id, COUNT(*) AS movement_count '
            . 'FROM product_movements GROUP BY product_id) mc '
            . 'ON mc.product_id = p.id '
            . 'WHERE p.id = :id LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * SERVIDOR: Comprueba si existe otro producto con el mismo SKU (case-insensitive).
     */
    public function skuExists(string $sku, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM products WHERE LOWER(sku) = LOWER(:sku)';
        $params = [':sku' => trim($sku)];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * SERVIDOR: Verifica si un producto posee movimientos históricos de inventario.
     */
    public function hasMovements(int $id): bool
    {
        $sql = 'SELECT COUNT(*) FROM product_movements WHERE product_id = :product_id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':product_id' => $id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * SERVIDOR: Inserta un nuevo producto y devuelve su identificador.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO products (sku, name, category, price, stock, min_stock, description, status) '
            . 'VALUES (:sku, :name, :category, :price, :stock, :min_stock, :description, :status) '
            . 'RETURNING id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':sku' => strtoupper(trim((string) $data['sku'])),
            ':name' => trim((string) $data['name']),
            ':category' => (string) $data['category'],
            ':price' => number_format((float) $data['price'], 2, '.', ''),
            ':stock' => (int) $data['stock'],
            ':min_stock' => (int) $data['min_stock'],
            ':description' => $data['description'] !== '' ? (string) $data['description'] : null,
            ':status' => (string) $data['status'],
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * SERVIDOR: Actualiza los datos de un producto existente.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE products '
            . 'SET sku = :sku, name = :name, category = :category, price = :price, '
            . 'stock = :stock, min_stock = :min_stock, description = :description, status = :status '
            . 'WHERE id = :id';

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':sku' => strtoupper(trim((string) $data['sku'])),
            ':name' => trim((string) $data['name']),
            ':category' => (string) $data['category'],
            ':price' => number_format((float) $data['price'], 2, '.', ''),
            ':stock' => (int) $data['stock'],
            ':min_stock' => (int) $data['min_stock'],
            ':description' => $data['description'] !== '' ? (string) $data['description'] : null,
            ':status' => (string) $data['status'],
        ]);
    }

    /**
     * SERVIDOR: Elimina un producto por su identificador.
     */
    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM products WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }
}
