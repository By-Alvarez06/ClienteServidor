<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<!-- CLIENTE: Ficha de detalle del producto, registro de movimiento e historial -->
<?php
$stockVal = (int) $product['stock'];
$minStockVal = (int) $product['min_stock'];
$stockLevel = Product::getStockLevel($stockVal, $minStockVal);
?>

<div class="page-header">
    <h2><?php echo htmlspecialchars((string) $product['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="actions-inline">
        <a href="/index.php?controller=product&amp;action=edit&amp;id=<?php echo htmlspecialchars((string) $product['id'], ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-secondary">Editar Producto</a>
        <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">Volver a Productos</a>
    </div>
</div>

<div class="product-detail-grid">
    <div>
        <span class="summary-label">Código SKU</span>
        <strong><code><?php echo htmlspecialchars((string) $product['sku'], ENT_QUOTES, 'UTF-8'); ?></code></strong>
    </div>
    <div>
        <span class="summary-label">Categoría</span>
        <strong><?php echo htmlspecialchars((string) $product['category'], ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
    <div>
        <span class="summary-label">Precio Unitario</span>
        <strong>$<?php echo htmlspecialchars(number_format((float) $product['price'], 2), ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
    <div>
        <span class="summary-label">Stock Actual / Mínimo</span>
        <strong>
            <?php echo htmlspecialchars((string) $stockVal, ENT_QUOTES, 'UTF-8'); ?> /
            <?php echo htmlspecialchars((string) $minStockVal, ENT_QUOTES, 'UTF-8'); ?>
        </strong>
        <?php if ($stockLevel === 'Sin stock'): ?>
            <span class="badge badge-danger">Sin stock</span>
        <?php elseif ($stockLevel === 'Stock bajo'): ?>
            <span class="badge badge-warning">Stock bajo</span>
        <?php else: ?>
            <span class="badge badge-success">En stock</span>
        <?php endif; ?>
    </div>
    <div>
        <span class="summary-label">Estado</span>
        <?php if (($product['status'] ?? '') === 'available'): ?>
            <span class="badge badge-info">Disponible</span>
        <?php else: ?>
            <span class="badge badge-secondary">Inactivo</span>
        <?php endif; ?>
    </div>
    <div>
        <span class="summary-label">Descripción</span>
        <span><?php echo htmlspecialchars((string) ($product['description'] ?: 'Sin descripción'), ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
</div>

<div class="form-container" style="margin-bottom: 1.5rem;">
    <h3>Registrar Movimiento de Inventario</h3>

    <?php if (!empty($movementErrorBanner)): ?>
        <div class="alert alert-error" style="margin-top: 0.75rem;">
            <?php echo htmlspecialchars((string) $movementErrorBanner, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="POST"
          action="/index.php?controller=product&amp;action=storeMovement&amp;id=<?php echo htmlspecialchars((string) $product['id'], ENT_QUOTES, 'UTF-8'); ?>"
          class="form"
          novalidate>
        <div class="form-row">
            <div class="form-group">
                <label for="movement_type">Tipo de Movimiento *</label>
                <select id="movement_type" name="movement_type" required>
                    <?php foreach (ProductMovement::TYPES as $typeKey => $typeLabel): ?>
                        <option value="<?php echo htmlspecialchars($typeKey, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($movementOld['movement_type'] ?? 'in') === $typeKey): ?>selected<?php endif; ?>>
                            <?php echo htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($movementErrors['movement_type'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $movementErrors['movement_type'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="quantity">Cantidad * (para Ajuste permite + o -)</label>
                <input
                    type="number"
                    id="quantity"
                    name="quantity"
                    step="1"
                    value="<?php echo htmlspecialchars((string) ($movementOld['quantity'] ?? '1'), ENT_QUOTES, 'UTF-8'); ?>"
                    required
                >
                <?php if (!empty($movementErrors['quantity'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $movementErrors['quantity'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="member_id">Miembro Asociado (opcional)</label>
                <select id="member_id" name="member_id">
                    <option value="">Ninguno / Movimiento interno</option>
                    <?php foreach ($members as $member): ?>
                        <option value="<?php echo htmlspecialchars((string) $member['id'], ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if ((string) ($movementOld['member_id'] ?? '') === (string) $member['id']): ?>selected<?php endif; ?>>
                            <?php echo htmlspecialchars((string) $member['name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($movementErrors['member_id'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $movementErrors['member_id'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="notes">Notas o Motivo (obligatorio para Ajuste)</label>
            <input
                type="text"
                id="notes"
                name="notes"
                maxlength="300"
                value="<?php echo htmlspecialchars((string) ($movementOld['notes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="Ej: Compra en recepción o ajuste por conteo físico"
            >
            <?php if (!empty($movementErrors['notes'])): ?>
                <span class="error-message"><?php echo htmlspecialchars((string) $movementErrors['notes'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Registrar Movimiento</button>
        </div>
    </form>
</div>

<h3>Historial Cronológico de Movimientos</h3>
<?php if (empty($movements)): ?>
    <div class="empty-state">
        <p>Este producto aún no tiene movimientos de inventario registrados.</p>
    </div>
<?php else: ?>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Fecha y Hora</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Stock Resultante</th>
                    <th>Miembro</th>
                    <th>Notas / Motivo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $mov): ?>
                    <?php
                    $qtyNum = (int) $mov['quantity'];
                    $qtyDisplay = ($qtyNum > 0 ? '+' : '') . $qtyNum;
                    $movType = (string) $mov['movement_type'];
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) date('d/m/Y H:i', strtotime((string) $mov['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if ($movType === 'in'): ?>
                                <span class="badge badge-success">Entrada</span>
                            <?php elseif ($movType === 'out'): ?>
                                <span class="badge badge-danger">Salida</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Ajuste</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($qtyDisplay, ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?php echo htmlspecialchars((string) $mov['resulting_stock'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) ($mov['member_name'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) ($mov['notes'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
