<?php
require_once '../core/auth.php';
requireLogin();

$user = getCurrentUser();

// fetch all products
require_once '../core/dbConfig.php';
$stmt = $pdo->query("SELECT * FROM products ORDER BY product_name ASC");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sugarpop Diner POS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="icon" href="../assets/img/cupcake.png" type="image/png" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <style>
    body {
      font-family: 'Fredoka', cursive;
      background-color: #cce6f6;
      background-image: 
        repeating-linear-gradient(0deg, transparent 0, transparent 50px, rgba(0,0,0,0.05) 50px, rgba(0,0,0,0.05) 100px),
        repeating-linear-gradient(90deg, #cce6f6 0, #cce6f6 100px, #a8d8f0 100px, #a8d8f0 200px);
      background-size: 200px 100px;
    }

    .font-header {
      font-weight: 700;
      color: #d44482;
    }

    .bubble-box {
      background-color: #fddde6;
      border: 3px dashed #d44482;
      border-radius: 20px;
      padding: 20px;
    }
  </style>
</head>
<body class="p-6" x-data="pos()">
  <!-- header -->
  <div class="max-w-7xl mx-auto mb-6 flex justify-between items-center">
    <div>
      <h1 class="text-3xl font-header">🧁 Sugarpop Diner POS</h1>
      <p class="text-pink-600">Welcome, <strong><?= htmlspecialchars($user['full_name']) ?></strong></p>
    </div>
    <div class="flex gap-3">
      <?php if (hasRole('superadmin')): ?>
        <a href="../superadmin/dashboard.php" class="bg-pink-500 hover:bg-pink-600 text-white py-2 px-4 rounded-full transition">
          Admin Panel
        </a>
      <?php endif; ?>
      <a href="order_history.php" class="bg-pink-500 hover:bg-pink-600 text-white py-2 px-4 rounded-full transition">
        Order History
      </a>
      <a href="../products/view_products.php" class="bg-pink-500 hover:bg-pink-600 text-white py-2 px-4 rounded-full transition">
        Manage Products
      </a>
      <a href="../users/logout.php" class="bg-pink-300 hover:bg-pink-400 text-pink-800 py-2 px-4 rounded-full transition">
        Logout
      </a>
    </div>
  </div>

  <div class="flex max-w-7xl mx-auto gap-6">
    <!-- MENU ITEMS -->
    <div class="w-3/4 grid grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($products as $product): ?>
      <div class="bubble-box bg-white rounded-3xl shadow-xl p-6 text-center border-2 border-pink-200">
        <img src="../assets/<?= htmlspecialchars($product['image_path']) ?>" 
             alt="<?= htmlspecialchars($product['product_name']) ?>" 
             class="w-20 h-20 mx-auto mb-2 rounded-full border-4 border-pink-300 shadow"
             onerror="this.src='../assets/img/default.png'">
        <h3 class="text-xl font-header"><?= htmlspecialchars($product['product_name']) ?></h3>
        <p class="text-pink-500 font-semibold mb-2">₱<?= number_format($product['price'], 2) ?></p>
        <div class="flex justify-center items-center gap-2 mb-2">
          <label class="text-sm">Qty:</label>
          <input type="number" min="1" value="1" class="qty w-16 text-center rounded border border-gray-300" id="qty-<?= $product['product_id'] ?>">
        </div>
        <button @click="addToOrder(<?= htmlspecialchars(json_encode($product)) ?>)" class="bg-pink-500 hover:bg-pink-600 text-white py-1 px-4 rounded-full add-to-order transition">
          Add to Order
        </button>
      </div>
      <?php endforeach; ?>

      <?php if (empty($products)): ?>
        <div class="col-span-3 text-center py-10">
          <p class="text-pink-600 text-xl">No products available. Please add products first.</p>
        </div>
      <?php endif; ?>
    </div>

    <!-- ORDER SUMMARY -->
    <div class="w-1/4 bubble-box shadow-lg sticky top-6 h-fit">
      <h2 class="text-xl font-header mb-4">Ordered Items</h2>
      <ul id="order-list" class="text-sm mb-4 text-pink-800 max-h-64 overflow-y-auto">
        <template x-for="item in Object.values(order)" :key="item.product_id">
          <li class="flex justify-between items-center mb-2 pb-2 border-b border-pink-200">
            <div class="flex-1">
              <div class="font-semibold" x-text="item.product_name"></div>
              <div class="text-xs" x-text="`₱${item.price.toFixed(2)} × ${item.qty}`"></div>
            </div>
            <div class="font-semibold" x-text="`₱${(item.price * item.qty).toFixed(2)}`"></div>
            <button @click="removeItem(item.product_id)" class="ml-2 text-pink-600 hover:text-pink-800">✕</button>
          </li>
        </template>
      </ul>
      <p class="font-semibold mb-2">Total: ₱<span id="total" x-text="total.toFixed(2)">0.00</span></p>
      <div class="mb-2">
        <label for="cash" class="text-sm font-semibold">Cash:</label>
        <input type="number" id="cash" step="0.01" class="w-full p-2 border border-gray-300 rounded mt-1 text-center" x-model.number="cash">
      </div>
      <button @click="handlePayment()" class="w-full mt-2 bg-pink-500 hover:bg-pink-600 text-white py-2 rounded-full font-header transition">
        Pay
      </button>
      <button @click="clearOrder()" class="w-full mt-2 bg-pink-200 hover:bg-pink-300 text-pink-700 py-2 rounded-full transition">
        Clear Order
      </button>
    </div>
  </div>

  <script>
    function pos() {
      return {
        order: {},
        total: 0,
        cash: 0,
        
        addToOrder(product) {
          const qty = parseInt(document.getElementById(`qty-${product.product_id}`).value);
          if (qty <= 0) {
            Swal.fire('Invalid Quantity', 'Quantity must be at least 1.', 'warning');
            return;
          }

          if (!this.order[product.product_id]) {
            this.order[product.product_id] = { ...product, qty: 0 };
          }
          this.order[product.product_id].qty += qty;
          
          document.getElementById(`qty-${product.product_id}`).value = 1;
          this.calculateTotal();
        },

        removeItem(productId) {
          delete this.order[productId];
          this.calculateTotal();
        },

        clearOrder() {
          this.order = {};
          this.cash = 0;
          this.calculateTotal();
        },

        calculateTotal() {
          this.total = Object.values(this.order).reduce((sum, item) => sum + (item.price * item.qty), 0);
        },

        async handlePayment() {
          if (Object.keys(this.order).length === 0) {
            Swal.fire('Empty Order', 'Please add items to your order.', 'warning');
            return;
          }

          if (isNaN(this.cash) || this.cash <= 0) {
            Swal.fire('Invalid Cash', 'Please enter a valid cash amount.', 'error');
            return;
          }

          if (this.cash < this.total) {
            Swal.fire('Insufficient Payment', `Total: ₱${this.total.toFixed(2)}\nCash: ₱${this.cash.toFixed(2)}\nShort: ₱${(this.total - this.cash).toFixed(2)}`, 'error');
            return;
          }

          const items = Object.values(this.order).map(item => ({
            product_id: item.product_id,
            name: item.product_name,
            price: item.price,
            qty: item.qty
          }));

          try {
            const response = await fetch('../core/api.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                action: 'process_order',
                items: items,
                total: this.total,
                cash: this.cash
              })
            });

            const result = await response.json();

            if (result.success) {
              const change = result.change;
              Swal.fire({
                icon: 'success',
                title: 'Order Complete!',
                html: `
                  <p class="text-lg">Total: <strong>₱${this.total.toFixed(2)}</strong></p>
                  <p class="text-lg">Cash: <strong>₱${this.cash.toFixed(2)}</strong></p>
                  <p class="text-xl text-green-600 font-bold mt-2">Change: ₱${change.toFixed(2)}</p>
                `,
                confirmButtonText: 'New Order'
              }).then(() => {
                this.clearOrder();
              });
            } else {
              Swal.fire('Error', result.message, 'error');
            }
          } catch (error) {
            Swal.fire('Error', 'Failed to process order. Please try again.', 'error');
          }
        }
      }
    }
  </script>
</body>
</html>