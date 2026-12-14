<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<!-- CLIENTE: Catálogo de productos del gimnasio con resumen y filtros -->
<div class="page-header">
    <h2>Gestión de Productos</h2>
    <a href="/index.php?controller=product&amp;action=create" class="btn btn-primary">+ Nuevo Producto</a>
</div>

<div class="summary-grid">
    <div class="summary-card">
        <span class="summary-label">Total de Productos</span>
        <span class="summary-value"><?php echo htmlspecialchars((string) ($summary['total'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
    <div class="summary-card summary-card-warning">
        <span class="summary-label">Stock Bajo</span>
        <span class="summary-value"><?php echo htmlspecialchars((string) ($summary['low_stock'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
    <div class="summary-card summary-card-danger">
        <span class="summary-label">Sin Stock</span>
        <span class="summary-value"><?php echo htmlspecialchars((string) ($summary['out_of_stock'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
</div>

<form method="GET" action="/index.php" class="filter-panel">
    <input type="hidden" name="controller" value="product">
    <input type="hidden" name="action" value="index">
    <div class="filter-grid">
        <div class="form-group">
            <label for="search">Buscar por nombre o SKU</label>
            <input
                type="text"
                id="search"
                name="search"
                value="<?php echo htmlspecialchars((string) ($filters['search'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="Ej: Proteína o SUP-001"
            >
        </div>

        <div class="form-group">
            <label for="category">Categoría</label>
            <select id="category" name="category">
                <option value="">Todas las categorías</option>
                <?php foreach (Product::CATEGORIES as $catKey => $catLabel): ?>
                    <option value="<?php echo htmlspecialchars($catKey, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($filters['category'] ?? '') === $catKey): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="status">Disponibilidad</label>
            <select id="status" name="status">
                <option value="">Todos</option>
                <?php foreach (Product::STATUSES as $stKey => $stLabel): ?>
                    <option value="<?php echo htmlspecialchars($stKey, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($filters['status'] ?? '') === $stKey): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="stock_alert">Alerta de Inventario</label>
            <select id="stock_alert" name="stock_alert">
                <?php foreach (Product::STOCK_ALERTS as $alKey => $alLabel): ?>
                    <option value="<?php echo htmlspecialchars($alKey, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($filters['stock_alert'] ?? 'all') === $alKey): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($alLabel, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="display:flex; align-items:flex-end; gap:0.5rem;">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">Limpiar filtros</a>
        </div>
    </div>
</form>

<?php if (empty($products)): ?>
    <div class="empty-state">
        <?php if (!empty($hasActiveFilters)): ?>
            <p>No se encontraron productos para los filtros aplicados.</p>
            <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">Limpiar filtros</a>
        <?php else: ?>
            <p>No hay productos registrados en el catálogo.</p>
            <a href="/index.php?controller=product&amp;action=create" class="btn btn-primary">Registrar primer producto</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>SKU</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Stock (Mín.)</th>
                    <th>Inventario</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $item): ?>
                    <?php
                    $stockVal = (int) $item['stock'];
                    $minStockVal = (int) $item['min_stock'];
                    $stockLevel = Product::getStockLevel($stockVal, $minStockVal);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) $item['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><code><?php echo htmlspecialchars((string) $item['sku'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td>
                            <a href="/index.php?controller=product&amp;action=show&amp;id=<?php echo htmlspecialchars((string) $item['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                <strong><?php echo htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars((string) $item['category'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>$<?php echo htmlspecialchars(number_format((float) $item['price'], 2), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php echo htmlspecialchars((string) $stockVal, ENT_QUOTES, 'UTF-8'); ?>
                            <small>(mín. <?php echo htmlspecialchars((string) $minStockVal, ENT_QUOTES, 'UTF-8'); ?>)</small>
                        </td>
                        <td>
                            <?php if ($stockLevel === 'Sin stock'): ?>
                                <span class="badge badge-danger">Sin stock</span>
                            <?php elseif ($stockLevel === 'Stock bajo'): ?>
                                <span class="badge badge-warning">Stock bajo</span>
                            <?php else: ?>
                                <span class="badge badge-success">En stock</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (($item['status'] ?? '') === 'available'): ?>
                                <span class="badge badge-info">Disponible</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions-inline">
                            <a href="/index.php?controller=product&amp;action=show&amp;id=<?php echo htmlspecialchars((string) $item['id'], ENT_QUOTES, 'UTF-8'); ?>"
                               class="btn btn-sm btn-primary">Movimientos</a>
                            <a href="/index.php?controller=product&amp;action=edit&amp;id=<?php echo htmlspecialchars((string) $item['id'], ENT_QUOTES, 'UTF-8'); ?>"
                               class="btn btn-sm btn-secondary">Editar</a>
                            <a href="/index.php?controller=product&amp;action=delete&amp;id=<?php echo htmlspecialchars((string) $item['id'], ENT_QUOTES, 'UTF-8'); ?>"
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('¿Está seguro de eliminar este producto?');">Eliminar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
