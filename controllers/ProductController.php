<?php
// SERVIDOR: Controlador ProductController - Gestiona catálogo e inventario de productos

require_once __DIR__ . '/../models/Member.php';

class ProductController
{
    private Product $productModel;
    private ProductMovement $movementModel;
    private Member $memberModel;

    public function __construct()
    {
        $this->productModel = new Product();
        $this->movementModel = new ProductMovement();
        $this->memberModel = new Member();
    }

    /**
     * SERVIDOR: Calcula la longitud de una cadena sin depender de ext-mbstring.
     */
    private function stringLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    /**
     * SERVIDOR: Lista el catálogo de productos con filtros combinados y resumen global.
     */
    public function index(): void
    {
        $rawCategory = trim((string) ($_GET['category'] ?? ''));
        $rawStatus = trim((string) ($_GET['status'] ?? ''));
        $rawAlert = trim((string) ($_GET['stock_alert'] ?? 'all'));

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'category' => array_key_exists($rawCategory, Product::CATEGORIES) ? $rawCategory : '',
            'status' => array_key_exists($rawStatus, Product::STATUSES) ? $rawStatus : '',
            'stock_alert' => array_key_exists($rawAlert, Product::STOCK_ALERTS) ? $rawAlert : 'all',
        ];

        $hasActiveFilters = $filters['search'] !== ''
            || $filters['category'] !== ''
            || $filters['status'] !== ''
            || $filters['stock_alert'] !== 'all';

        $products = $this->productModel->getAll($filters);
        $summary = $this->productModel->getSummary();

        require_once __DIR__ . '/../views/products/index.php';
    }

    /**
     * SERVIDOR: Muestra el formulario de alta de producto al CLIENTE.
     */
    public function create(): void
    {
        $errors = [];
        $old = [
            'sku' => '',
            'name' => '',
            'category' => '',
            'price' => '',
            'stock' => '0',
            'min_stock' => '5',
            'description' => '',
            'status' => 'available',
        ];

        require_once __DIR__ . '/../views/products/create.php';
    }

    /**
     * SERVIDOR: Valida y almacena un nuevo producto en PostgreSQL.
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /index.php?controller=product&action=create');
            exit;
        }

        $input = $this->extractProductInput();
        $errors = $this->validateProductInput($input, null);

        if (!empty($errors)) {
            $old = $input;
            require_once __DIR__ . '/../views/products/create.php';
            return;
        }

        $this->productModel->create($input);

        header('Location: /index.php?controller=product&action=index&success=created');
        exit;
    }

    /**
     * SERVIDOR: Muestra el detalle de un producto, formulario de movimiento e historial.
     */
    public function show(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $product = $this->productModel->getById($id);

        if ($product === null) {
            header('Location: /index.php?controller=product&action=index&error=not_found');
            exit;
        }

        $movements = $this->movementModel->getByProductId($id);
        $members = $this->memberModel->getAll();
        $movementErrors = [];
        $movementErrorBanner = '';
        $movementOld = [
            'movement_type' => 'in',
            'quantity' => '1',
            'member_id' => '',
            'notes' => '',
        ];

        require_once __DIR__ . '/../views/products/show.php';
    }

    /**
     * SERVIDOR: Muestra el formulario de edición de un producto existente.
     */
    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $product = $this->productModel->getById($id);

        if ($product === null) {
            header('Location: /index.php?controller=product&action=index&error=not_found');
            exit;
        }

        $errors = [];
        $old = [
            'sku' => (string) $product['sku'],
            'name' => (string) $product['name'],
            'category' => (string) $product['category'],
            'price' => (string) $product['price'],
            'stock' => (string) $product['stock'],
            'min_stock' => (string) $product['min_stock'],
            'description' => (string) ($product['description'] ?? ''),
            'status' => (string) $product['status'],
        ];

        require_once __DIR__ . '/../views/products/edit.php';
    }

    /**
     * SERVIDOR: Valida y actualiza un producto existente.
     */
    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /index.php?controller=product&action=index');
            exit;
        }

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $product = $this->productModel->getById($id);

        if ($product === null) {
            header('Location: /index.php?controller=product&action=index&error=not_found');
            exit;
        }

        $input = $this->extractProductInput();
        $errors = $this->validateProductInput($input, $id);

        if (!empty($errors)) {
            $old = $input;
            require_once __DIR__ . '/../views/products/edit.php';
            return;
        }

        $this->productModel->update($id, $input);

        header('Location: /index.php?controller=product&action=index&success=updated');
        exit;
    }

    /**
     * SERVIDOR: Elimina un producto si no posee historial de movimientos.
     */
    public function delete(): void
    {
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $product = $this->productModel->getById($id);

        if ($product === null) {
            header('Location: /index.php?controller=product&action=index&error=not_found');
            exit;
        }

        if ($this->productModel->hasMovements($id)) {
            header('Location: /index.php?controller=product&action=index&error=product_has_movements');
            exit;
        }

        if ($this->productModel->delete($id)) {
            header('Location: /index.php?controller=product&action=index&success=deleted');
        } else {
            header('Location: /index.php?controller=product&action=index&error=delete_failed');
        }
        exit;
    }

    /**
     * SERVIDOR: Valida y ejecuta un movimiento atómico de inventario sobre el producto.
     */
    public function storeMovement(): void
    {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /index.php?controller=product&action=show&id=' . $id);
            exit;
        }

        $product = $this->productModel->getById($id);
        if ($product === null) {
            header('Location: /index.php?controller=product&action=index&error=not_found');
            exit;
        }

        $movementOld = [
            'movement_type' => trim((string) ($_POST['movement_type'] ?? 'in')),
            'quantity' => trim((string) ($_POST['quantity'] ?? '')),
            'member_id' => trim((string) ($_POST['member_id'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];

        $movementErrors = [];
        $movementErrorBanner = '';

        $type = $movementOld['movement_type'];
        if (!array_key_exists($type, ProductMovement::TYPES)) {
            $movementErrors['movement_type'] = 'Seleccione un tipo de movimiento válido';
        }

        $signedQuantity = 0;
        $qtyRaw = $movementOld['quantity'];
        if ($type === 'in' || $type === 'out') {
            if (!preg_match('/^\d+$/', $qtyRaw) || (int) $qtyRaw <= 0) {
                $movementErrors['quantity'] = 'Ingrese una cantidad entera mayor a 0';
            } else {
                $signedQuantity = $type === 'in' ? (int) $qtyRaw : -(int) $qtyRaw;
            }
        } elseif ($type === 'adjustment') {
            if (!preg_match('/^[+-]?\d+$/', $qtyRaw) || (int) $qtyRaw === 0) {
                $movementErrors['quantity'] = 'Para ajustes ingrese una variación entera distinta de cero';
            } else {
                $signedQuantity = (int) $qtyRaw;
            }
        }

        $memberId = null;
        if ($movementOld['member_id'] !== '') {
            if (!preg_match('/^\d+$/', $movementOld['member_id'])) {
                $movementErrors['member_id'] = 'El miembro seleccionado no es válido';
            } else {
                $candidateMemberId = (int) $movementOld['member_id'];
                if ($this->memberModel->getById($candidateMemberId) === false) {
                    $movementErrors['member_id'] = 'El miembro seleccionado no existe';
                } else {
                    $memberId = $candidateMemberId;
                }
            }
        }

        $notesLen = $this->stringLength($movementOld['notes']);
        if ($type === 'adjustment') {
            if ($movementOld['notes'] === '') {
                $movementErrors['notes'] = 'El motivo es obligatorio para movimientos de ajuste';
            } elseif ($notesLen < 3 || $notesLen > 300) {
                $movementErrors['notes'] = 'El motivo debe tener entre 3 y 300 caracteres';
            }
        } elseif ($notesLen > 300) {
            $movementErrors['notes'] = 'Las notas no pueden superar los 300 caracteres';
        }

        if (empty($movementErrors)) {
            $result = $this->movementModel->recordMovement(
                $id,
                $type,
                $signedQuantity,
                $memberId,
                $movementOld['notes']
            );

            if ($result['ok']) {
                header('Location: /index.php?controller=product&action=show&id=' . $id . '&success=movement_recorded');
                exit;
            }

            if ($result['error'] === 'product_inactive') {
                $movementErrorBanner = 'No se permiten salidas sobre un producto marcado como Inactivo.';
            } elseif ($result['error'] === 'insufficient_stock') {
                $movementErrorBanner = 'El stock disponible es insuficiente para ejecutar este movimiento.';
            } else {
                $movementErrorBanner = 'No fue posible registrar el movimiento de inventario.';
            }
        }

        $movements = $this->movementModel->getByProductId($id);
        $members = $this->memberModel->getAll();

        require_once __DIR__ . '/../views/products/show.php';
    }

    /**
     * SERVIDOR: Extrae los campos enviados en formularios de producto del CLIENTE.
     *
     * @return array<string, string>
     */
    private function extractProductInput(): array
    {
        return [
            'sku' => trim((string) ($_POST['sku'] ?? '')),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'category' => trim((string) ($_POST['category'] ?? '')),
            'price' => trim((string) ($_POST['price'] ?? '')),
            'stock' => trim((string) ($_POST['stock'] ?? '0')),
            'min_stock' => trim((string) ($_POST['min_stock'] ?? '0')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? 'available')),
        ];
    }

    /**
     * SERVIDOR: Valida los campos y restricciones del modelo Product.
     *
     * @param array<string, string> $input
     * @return array<string, string>
     */
    private function validateProductInput(array $input, ?int $excludeId): array
    {
        $errors = [];

        $skuLen = $this->stringLength($input['sku']);
        if ($input['sku'] === '') {
            $errors['sku'] = 'El código SKU es obligatorio';
        } elseif ($skuLen < 2 || $skuLen > 40) {
            $errors['sku'] = 'El código SKU debe tener entre 2 y 40 caracteres';
        } elseif ($this->productModel->skuExists($input['sku'], $excludeId)) {
            $errors['sku'] = 'Ya existe otro producto registrado con este código SKU';
        }

        $nameLen = $this->stringLength($input['name']);
        if ($input['name'] === '') {
            $errors['name'] = 'El nombre del producto es obligatorio';
        } elseif ($nameLen < 2 || $nameLen > 100) {
            $errors['name'] = 'El nombre debe tener entre 2 y 100 caracteres';
        }

        if (!array_key_exists($input['category'], Product::CATEGORIES)) {
            $errors['category'] = 'Seleccione una categoría válida';
        }

        if ($input['price'] === '' || !is_numeric($input['price'])) {
            $errors['price'] = 'Ingrese un precio unitario numérico válido';
        } else {
            $priceVal = (float) $input['price'];
            if ($priceVal < 0 || $priceVal > 10000) {
                $errors['price'] = 'El precio debe estar entre 0 y 10,000';
            }
        }

        if ($input['stock'] === '' || !preg_match('/^\d+$/', $input['stock'])) {
            $errors['stock'] = 'El stock actual debe ser un número entero no negativo';
        }

        if ($input['min_stock'] === '' || !preg_match('/^\d+$/', $input['min_stock'])) {
            $errors['min_stock'] = 'El stock mínimo debe ser un número entero no negativo';
        }

        if ($this->stringLength($input['description']) > 500) {
            $errors['description'] = 'La descripción no puede superar los 500 caracteres';
        }

        if (!array_key_exists($input['status'], Product::STATUSES)) {
            $errors['status'] = 'Seleccione un estado válido';
        }

        return $errors;
    }
}
