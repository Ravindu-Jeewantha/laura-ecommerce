<?php
/**
 * admin/product-form.php — Add / Edit Product
 * ---------------------------------------------------------------
 * One form handles both create and update: if ?id=N is present
 * and matches an existing product we're editing, otherwise we're
 * creating a new one. Handles optional image file uploads (saved
 * into /assets/images/products/) alongside the standard fields.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pdo = getDBConnection();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

// On GET requests the id comes from the query string; on POST it comes
// from a hidden field, since the form always posts back to this same file.
$productId = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (int)($_POST['product_id'] ?? 0)
    : (int)($_GET['id'] ?? 0);
$product = null;
$isEdit = false;

if ($productId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();
    $isEdit = (bool)$product;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $name        = cleanInput($_POST['name'] ?? '');
    $description = cleanInput($_POST['description'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $salePrice   = trim($_POST['sale_price'] ?? '') !== '' ? (float)$_POST['sale_price'] : null;
    $categoryIdInput = (int)($_POST['category_id'] ?? 0);
    $stock       = (int)($_POST['stock'] ?? 0);
    $sizes       = cleanInput($_POST['sizes'] ?? '');
    $colors      = cleanInput($_POST['colors'] ?? '');
    $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
    $existingImages = cleanInput($_POST['existing_images'] ?? ''); // hidden field tracking current CSV

    if ($name === '') $errors[] = 'Product name is required.';
    if ($price <= 0) $errors[] = 'Price must be greater than 0.';
    if ($categoryIdInput <= 0) $errors[] = 'Please select a category.';
    if ($stock < 0) $errors[] = 'Stock cannot be negative.';

    // ----- Handle image uploads (optional, appended to existing images) -----
    $uploadedFilenames = [];
    if (!empty($_FILES['images']['name'][0])) {
        $uploadDir = __DIR__ . '/../assets/images/products/';
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

        foreach ($_FILES['images']['name'] as $i => $fileName) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                $errors[] = "File \"$fileName\" has an unsupported format.";
                continue;
            }
            if ($_FILES['images']['size'][$i] > 5 * 1024 * 1024) {
                $errors[] = "File \"$fileName\" exceeds the 5MB limit.";
                continue;
            }
            $tmpName = $_FILES['images']['tmp_name'][$i];
            if (!is_uploaded_file($tmpName)) {
                $errors[] = "\"$fileName\" was not a valid upload.";
                continue;
            }

            $safeName = 'products/' . uniqid('prod_', true) . '.' . $ext;
            $destination = __DIR__ . '/../assets/images/' . $safeName;

            // Resize + compress before saving so large phone-camera photos
            // don't bloat the shop's page load times (max ~900x1125px,
            // ~82% quality — plenty sharp for product cards/galleries).
            if (resizeAndSaveImage($tmpName, $destination, $ext)) {
                $uploadedFilenames[] = $safeName;
            } else {
                $errors[] = "Failed to process \"$fileName\".";
            }
        }
    }

    if (empty($errors)) {
        $allImages = array_filter(array_merge(splitCsv($existingImages), $uploadedFilenames));
        $imagesCsv = implode(',', $allImages);
        $slug = slugify($name);

        if ($isEdit) {
            $stmt = $pdo->prepare(
                'UPDATE products SET name=:name, slug=:slug, description=:desc, price=:price, sale_price=:sale,
                 category_id=:cat, images=:images, stock=:stock, sizes=:sizes, colors=:colors, is_featured=:feat
                 WHERE id=:id'
            );
            $stmt->execute([
                ':name' => $name, ':slug' => $slug, ':desc' => $description, ':price' => $price, ':sale' => $salePrice,
                ':cat' => $categoryIdInput, ':images' => $imagesCsv, ':stock' => $stock, ':sizes' => $sizes,
                ':colors' => $colors, ':feat' => $isFeatured, ':id' => $productId,
            ]);
            setFlash('success', 'Product updated successfully.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO products (name, slug, description, price, sale_price, category_id, images, stock, sizes, colors, is_featured)
                 VALUES (:name, :slug, :desc, :price, :sale, :cat, :images, :stock, :sizes, :colors, :feat)'
            );
            $stmt->execute([
                ':name' => $name, ':slug' => $slug, ':desc' => $description, ':price' => $price, ':sale' => $salePrice,
                ':cat' => $categoryIdInput, ':images' => $imagesCsv, ':stock' => $stock, ':sizes' => $sizes,
                ':colors' => $colors, ':feat' => $isFeatured,
            ]);
            setFlash('success', 'Product created successfully.');
        }
        redirect('products.php');
    }
}

$adminPageTitle = $isEdit ? 'Edit Product' : 'Add Product';
require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="form-errors"><?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
<?php endif; ?>

<div class="admin-panel">
  <form method="post" enctype="multipart/form-data" class="admin-product-form">
    <?= csrfField() ?>
    <input type="hidden" name="product_id" value="<?= (int)$productId ?>">
    <input type="hidden" name="existing_images" value="<?= e($product['images'] ?? $_POST['existing_images'] ?? '') ?>">

    <div class="form-grid-2">
      <div class="form-row">
        <label for="name">Product Name</label>
        <input type="text" id="name" name="name" value="<?= e($product['name'] ?? $_POST['name'] ?? '') ?>" required>
      </div>
      <div class="form-row">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
          <option value="">Select category</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>" <?= (($product['category_id'] ?? $_POST['category_id'] ?? null) == $cat['id']) ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="4"><?= e($product['description'] ?? $_POST['description'] ?? '') ?></textarea>
    </div>

    <div class="form-grid-3">
      <div class="form-row">
        <label for="price">Price</label>
        <input type="number" id="price" name="price" step="0.01" min="0" value="<?= e((string)($product['price'] ?? $_POST['price'] ?? '')) ?>" required>
      </div>
      <div class="form-row">
        <label for="sale_price">Sale Price (optional)</label>
        <input type="number" id="sale_price" name="sale_price" step="0.01" min="0" value="<?= e((string)($product['sale_price'] ?? $_POST['sale_price'] ?? '')) ?>">
      </div>
      <div class="form-row">
        <label for="stock">Stock Quantity</label>
        <input type="number" id="stock" name="stock" min="0" value="<?= e((string)($product['stock'] ?? $_POST['stock'] ?? 0)) ?>" required>
      </div>
    </div>

    <div class="form-grid-2">
      <div class="form-row">
        <label for="sizes">Sizes (comma-separated)</label>
        <input type="text" id="sizes" name="sizes" placeholder="XS,S,M,L,XL" value="<?= e($product['sizes'] ?? $_POST['sizes'] ?? '') ?>">
      </div>
      <div class="form-row">
        <label for="colors">Colors (comma-separated)</label>
        <input type="text" id="colors" name="colors" placeholder="Black,White,Pink" value="<?= e($product['colors'] ?? $_POST['colors'] ?? '') ?>">
      </div>
    </div>

    <div class="form-row">
      <label class="filter-checkbox">
        <input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?>> Feature on homepage
      </label>
    </div>

    <div class="form-row">
      <label for="images">Product Images</label>
      <div class="image-dropzone" id="imageDropzone">
        <input type="file" id="images" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp,.svg" class="image-dropzone-input">
        <div class="image-dropzone-content">
          <span class="image-dropzone-icon">🖼️</span>
          <p><strong>Drag &amp; drop</strong> product photos here, or <span class="image-dropzone-browse">click to browse</span></p>
          <small class="field-hint">JPG, PNG, WEBP or SVG. Max 5MB each. Images are automatically resized &amp; compressed. New images are added to existing ones.</small>
        </div>
      </div>
      <?php if (!empty($product['images'])): ?>
        <p class="section-note" style="margin-top:14px;">Current images (click × to remove):</p>
        <div class="current-images-preview" id="existingImagesPreview">
          <?php foreach (splitCsv($product['images']) as $imgFile): ?>
            <div class="existing-image-thumb" data-filename="<?= e($imgFile) ?>">
              <img src="<?= e(asset('images/' . $imgFile)) ?>" alt="">
              <button type="button" class="existing-image-remove" data-remove-existing-image title="Remove this image">&times;</button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary btn-lg"><?= $isEdit ? 'Update Product' : 'Create Product' ?></button>
      <a href="products.php" class="btn btn-outline btn-lg">Cancel</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>