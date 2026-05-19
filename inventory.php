<?php
require_once 'includes/db.php';

$msg = ''; $err = '';

// Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $name     = sanitize($conn, $_POST['name']);
    $category = sanitize($conn, $_POST['category']);
    $brand    = sanitize($conn, $_POST['brand']);
    $sku      = sanitize($conn, $_POST['sku']);
    $price    = (float)$_POST['price'];
    $cost     = (float)$_POST['cost'];
    $stock    = (int)$_POST['stock'];
    $desc     = sanitize($conn, $_POST['description']);

    if ($_POST['action'] === 'add') {
        $sql = "INSERT INTO products (name,category,brand,sku,price,cost,stock,description) VALUES ('$name','$category','$brand','$sku',$price,$cost,$stock,'$desc')";
        if ($conn->query($sql)) $msg = 'Product added!';
        else $err = $conn->error;
    } elseif ($_POST['action'] === 'edit') {
        $id = (int)$_POST['id'];
        $sql = "UPDATE products SET name='$name',category='$category',brand='$brand',sku='$sku',price=$price,cost=$cost,stock=$stock,description='$desc' WHERE id=$id";
        if ($conn->query($sql)) $msg = 'Product updated!';
        else $err = $conn->error;
    }
}

// Delete
if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM products WHERE id=".(int)$_GET['delete']);
    header('Location: inventory.php?msg=Product+deleted');
    exit;
}

$filter = isset($_GET['cat']) ? sanitize($conn, $_GET['cat']) : '';
$where  = $filter ? "WHERE category='$filter'" : '';
$products = $conn->query("SELECT * FROM products $where ORDER BY category,name");

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Inventory</h1>
        <p class="page-sub">Frames, lenses, accessories & stock management</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal" onclick="setAddMode()">
        <i class="bi bi-plus-circle-fill me-1"></i> Add Product
    </button>
</div>

<?php if ($msg): ?><div class="alert alert-success alert-auto"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success alert-auto"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>

<!-- Category Filter -->
<div class="d-flex gap-2 flex-wrap mb-3">
    <a href="inventory.php" class="btn btn-sm <?= !$filter?'btn-primary':'btn-outline-primary' ?>">All</a>
    <?php foreach(['Frame','Lens','Contact Lens','Accessory','Solution'] as $cat): ?>
    <a href="inventory.php?cat=<?= urlencode($cat) ?>" class="btn btn-sm <?= $filter===$cat?'btn-primary':'btn-outline-primary' ?>"><?= $cat ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between gap-3">
        <span><i class="bi bi-box-seam-fill me-2"></i>Products<?= $filter ? " — $filter" : '' ?></span>
        <div class="search-bar" style="min-width:240px">
            <i class="bi bi-search search-icon"></i>
            <input type="text" class="form-control form-control-sm" placeholder="Search products..." data-table-search="productTable">
        </div>
    </div>
    <div class="table-wrapper">
        <table class="table" id="productTable">
            <thead>
                <tr><th>#</th><th>Product</th><th>Category</th><th>Brand</th><th>SKU</th><th>Price</th><th>Cost</th><th>Stock</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($products->num_rows === 0): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No products found.</td></tr>
            <?php else: ?>
            <?php while($p = $products->fetch_assoc()): ?>
            <tr>
                <td class="text-muted small"><?= $p['id'] ?></td>
                <td>
                    <div class="fw-100"><?= htmlspecialchars($p['name']) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars(substr($p['description']??'',0,40)) ?></div>
                </td>
                <td>
                    <?php $catColors=['Frame'=>'primary','Lens'=>'success','Contact Lens'=>'info','Accessory'=>'warning','Solution'=>'secondary']; ?>
                    <span class="badge bg-<?= $catColors[$p['category']] ?? 'secondary' ?>"><?= $p['category'] ?></span>
                </td>
                <td><?= htmlspecialchars($p['brand'] ?? '-') ?></td>
                <td class="small text-muted"><?= htmlspecialchars($p['sku'] ?? '-') ?></td>
                <td class="fw-100">₹<?= number_format($p['price'],2) ?></td>
                <td class="text-muted">₹<?= number_format($p['cost'],2) ?></td>
                <td>
                    <span class="badge bg-<?= $p['stock']==0?'danger':($p['stock']<5?'warning':'success') ?>">
                        <?= $p['stock'] ?> units
                    </span>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary" onclick="editProduct(<?= htmlspecialchars(json_encode($p)) ?>)">
                            <i class="bi bi-pencil-fill"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete('inventory.php?delete=<?= $p['id'] ?>','<?= addslashes($p['name']) ?>')">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" id="pAction" value="add">
                <input type="hidden" name="id" id="pId">
                <div class="modal-header">
                    <h5 class="modal-title" id="pModalTitle"><i class="bi bi-plus-circle-fill me-2"></i>Add Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Product Name *</label>
                            <input type="text" name="name" id="pName" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Category *</label>
                            <select name="category" id="pCategory" class="form-select" required>
                                <option value="">Select</option>
                                <?php foreach(['Frame','Lens','Contact Lens','Accessory','Solution'] as $cat): ?>
                                <option value="<?= $cat ?>"><?= $cat ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Brand</label>
                            <input type="text" name="brand" id="pBrand" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">SKU</label>
                            <input type="text" name="sku" id="pSku" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Stock Qty *</label>
                            <input type="number" name="stock" id="pStock" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Selling Price (₹) *</label>
                            <input type="number" name="price" id="pPrice" class="form-control" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cost Price (₹)</label>
                            <input type="number" name="cost" id="pCost" class="form-control" step="0.01" min="0">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="pDesc" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function setAddMode() {
    document.getElementById('pAction').value = 'add';
    document.getElementById('pModalTitle').innerHTML = '<i class="bi bi-plus-circle-fill me-2"></i>Add Product';
    ['pName','pBrand','pSku','pDesc'].forEach(id => document.getElementById(id).value = '');
    ['pStock','pPrice','pCost'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('pCategory').value = '';
    document.getElementById('pId').value = '';
}
function editProduct(p) {
    document.getElementById('pAction').value = 'edit';
    document.getElementById('pModalTitle').innerHTML = '<i class="bi bi-pencil-fill me-2"></i>Edit Product';
    document.getElementById('pId').value = p.id;
    document.getElementById('pName').value = p.name || '';
    document.getElementById('pBrand').value = p.brand || '';
    document.getElementById('pSku').value = p.sku || '';
    document.getElementById('pCategory').value = p.category || '';
    document.getElementById('pStock').value = p.stock || 0;
    document.getElementById('pPrice').value = p.price || '';
    document.getElementById('pCost').value = p.cost || '';
    document.getElementById('pDesc').value = p.description || '';
    new bootstrap.Modal(document.getElementById('productModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
