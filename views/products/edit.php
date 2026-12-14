<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<!-- CLIENTE: Formulario de edición de producto existente -->
<div class="page-header">
    <h2>Editar Producto</h2>
    <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">Volver a Productos</a>
</div>

<div class="form-container">
    <form method="POST"
          action="/index.php?controller=product&amp;action=update&amp;id=<?php echo htmlspecialchars((string) $product['id'], ENT_QUOTES, 'UTF-8'); ?>"
          class="form"
          novalidate>
        <div class="form-row">
            <div class="form-group">
                <label for="sku">Código SKU *</label>
                <input
                    type="text"
                    id="sku"
                    name="sku"
                    value="<?php echo htmlspecialchars((string) ($old['sku'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                    required
                    maxlength="40"
                >
                <?php if (!empty($errors['sku'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['sku'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="name">Nombre del Producto *</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?php echo htmlspecialchars((string) ($old['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                    required
                    maxlength="100"
                >
                <?php if (!empty($errors['name'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category">Categoría *</label>
                <select id="category" name="category" required>
                    <option value="">Seleccione una categoría...</option>
                    <?php foreach (Product::CATEGORIES as $catKey => $catLabel): ?>
                        <option value="<?php echo htmlspecialchars($catKey, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($old['category'] ?? '') === $catKey): ?>selected<?php endif; ?>>
                            <?php echo htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['category'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['category'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="status">Estado *</label>
                <select id="status" name="status" required>
                    <?php foreach (Product::STATUSES as $stKey => $stLabel): ?>
                        <option value="<?php echo htmlspecialchars($stKey, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($old['status'] ?? 'available') === $stKey): ?>selected<?php endif; ?>>
                            <?php echo htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['status'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price">Precio Unitario ($) *</label>
                <input
                    type="number"
                    id="price"
                    name="price"
                    step="0.01"
                    min="0"
                    max="10000"
                    value="<?php echo htmlspecialchars((string) ($old['price'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                    required
                >
                <?php if (!empty($errors['price'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['price'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="stock">Stock Actual *</label>
                <input
                    type="number"
                    id="stock"
                    name="stock"
                    min="0"
                    step="1"
                    value="<?php echo htmlspecialchars((string) ($old['stock'] ?? '0'), ENT_QUOTES, 'UTF-8'); ?>"
                    required
                >
                <?php if (!empty($errors['stock'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['stock'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="min_stock">Stock Mínimo *</label>
                <input
                    type="number"
                    id="min_stock"
                    name="min_stock"
                    min="0"
                    step="1"
                    value="<?php echo htmlspecialchars((string) ($old['min_stock'] ?? '0'), ENT_QUOTES, 'UTF-8'); ?>"
                    required
                >
                <?php if (!empty($errors['min_stock'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['min_stock'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="description">Descripción</label>
            <textarea id="description" name="description" rows="3" maxlength="500"><?php echo htmlspecialchars((string) ($old['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            <?php if (!empty($errors['description'])): ?>
                <span class="error-message"><?php echo htmlspecialchars((string) $errors['description'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Actualizar Producto</button>
            <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
