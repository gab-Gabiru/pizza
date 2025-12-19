<?php
session_start();
// Security check: redirect to login if session is not set
if(!isset($_SESSION['user_id'])){
    header("Location:index.php");
    exit;
}

// User data mapped from session
$user = [
    'id'=>$_SESSION['user_id'],
    'email'=>$_SESSION['email'] ?? '',
    'first_name'=>$_SESSION['first_name'] ?? '',
    'last_name'=>$_SESSION['last_name'] ?? '',
    'phone'=>$_SESSION['phone'] ?? '',
    'address'=>$_SESSION['address'] ?? ''
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hour Pizza - Home</title>

<link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
<link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-straight/css/uicons-solid-straight.css">
<link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-bold-rounded/css/uicons-bold-rounded.css">

<style>
/* ===== CSS STYLES ===== */
body{margin:0;font-family:Inter,Arial,sans-serif;background:#fff;color:#222}
.navbar{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-bottom:1px solid #eee;position:sticky;top:0;background:#fff;z-index:100}
.logo{display:flex;align-items:center;gap:12px}
.logo img{width:46px;height:46px;border-radius:10px}
.logo h1{margin:0;font-size:20px;color:#8200da}
nav{display:flex;gap:16px}
nav button{background:none;border:none;font-size:20px;color:#8200da;cursor:pointer;position:relative}
.dropdown{position:absolute;top:56px;right:0;background:#fff;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.14);padding:12px;min-width:220px;z-index:200;display:none}
.dropdown .label{font-size:12px;color:#777;margin:0}
.dropdown .email{font-weight:700;margin:4px 0 10px}
.dropdown button{width:100%;background:none;border:none;padding:12px;border-radius:10px;text-align:left;font-weight:600;cursor:pointer}
.dropdown button:hover{background:#f3e8ff;color:#6f1ab3}
.menu-panel{position:fixed;top:0;right:0;width:280px;height:100%;background:#fff;box-shadow:-6px 0 30px rgba(0,0,0,.15);padding:24px;z-index:500;transform:translateX(100%);transition:transform .3s ease}
.menu-panel button{width:100%;background:none;border:none;padding:12px;border-radius:10px;font-weight:600;text-align:left;cursor:pointer}
.menu-panel button:hover{background:#f3e8ff}
.menu-panel .logout{background:#e50076;color:#fff;text-align:center;margin-top:20px}
.hero{max-width:1100px;margin:28px auto;background:linear-gradient(160deg,#59168b,#8200da,#e50076);color:#fff;padding:40px;border-radius:14px;text-align:center}
.search-bar{display:flex;justify-content:center;margin:18px 0}
.search-bar input{width:70%;max-width:720px;padding:12px 16px;border-radius:999px;border:1px solid #ddd;font-size:15px;outline:none;transition: border-color 0.2s;}
.search-bar input:focus{border-color: #8200da;}
.products{display:flex;flex-wrap:wrap;gap:22px;justify-content:center;padding:24px;max-width:1200px;margin:auto}
.card{width:320px;background:#fff;border-radius:14px;box-shadow:0 6px 20px rgba(0,0,0,.06);overflow:hidden;display:flex;flex-direction:column;transition: transform 0.2s;}
.card:hover{transform: translateY(-5px);}
.card .image{height:200px;background-size:cover;background-position:center}
.tag{position:absolute;right:14px;top:14px;background:#8200da;color:#fff;padding:6px 12px;border-radius:20px;font-weight:700;font-size:13px}
.card-content{padding:16px}
.bottom{display:flex;justify-content:space-between;align-items:center;padding:0 16px 16px}
.add-btn{background:linear-gradient(90deg,#ac46ff,#f6329a);border:none;color:#fff;padding:10px 14px;border-radius:10px;cursor:pointer}
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:1000;padding:20px}
.modal-overlay.show{display:flex}
.custom-modal{background:#fff;border-radius:18px;max-width:880px;width:100%;display:flex;gap:20px;padding:20px;max-height:90vh;overflow:hidden}
.custom-left{flex:0 0 32%;min-width:240px;text-align:center}
.custom-right{flex:1;overflow-y:auto;padding-right:6px}
.promo img{width:120px;height:120px;border-radius:12px;object-fit:cover;margin-bottom:10px}
.section-title{font-size:16px;font-weight:700;margin:14px 0 8px}
.sizes,.toppings{display:flex;flex-direction:column;gap:10px}
.size-option,.topping-option{background:#faf7ff;border:1px solid #eee;padding:12px;border-radius:12px;font-size:14px}
.total-row{margin-top:14px;padding:14px;border-radius:12px;background:#f6f0ff;display:flex;justify-content:space-between;align-items:center}
.controls{display:flex;gap:12px;margin-top:14px}
.btn-addcart{flex:1;background:linear-gradient(90deg,#ac46ff,#f6329a);color:#fff;border:none;padding:12px;border-radius:10px;font-weight:700;cursor:pointer}
.btn-cancel{background:#eee;border:none;padding:12px;border-radius:10px;font-weight:700;cursor:pointer}
</style>
</head>
<body>

<header class="navbar">
  <div class="logo">
    <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRNhCZhxY_K0CUa6tZZOInH-FJuVklhurd0lA&s">
    <h1>Hour Pizza</h1>
  </div>
  <nav>
    <button id="cartBtn"><i class="fi fi-ss-cart-shopping-fast"></i><span id="navCount">0</span></button>
    <button id="profileBtn"><i class="fi fi-ss-user"></i></button>
    <button id="menuBtn"><i class="fi fi-br-menu-burger"></i></button>
  </nav>

  <div id="profileDropdown" class="dropdown">
    <p class="label">Logged in as</p>
    <p class="email"><?php echo htmlspecialchars($user['email']); ?></p>
    <button onclick="goOrders()">My Orders</button>
    <button onclick="goProfile()">Profile Settings</button>
    <button class="logout" onclick="logout()" style="color:#e50076">Logout</button>
  </div>
</header>

<div id="menuOverlay" style="position:fixed;inset:0;background:rgba(0,0,0,0.3);display:none;z-index:400;"></div>

<aside id="menuPanel" class="menu-panel">
  <h2 style="color:#8200da;margin-top:0">Menu</h2>
  <button onclick="goProfile()">Profile</button>
  <button onclick="goOrders()">My Orders</button>
  <button class="logout" onclick="logout()">Logout</button>
</aside>

<section class="hero">
  <h2>Your Hour. Your Pizza. Ready Now.</h2>
  <p>Delivered hot in 30 minutes — guaranteed.</p>
</section>

<div class="search-bar">
  <input type="text" id="pizzaSearch" placeholder="Search pizzas..." onkeyup="filterPizzas()">
</div>

<section class="products" id="pizzaContainer">
  <article class="card">
    <div class="image" style="background-image:url('https://images.pexels.com/photos/2619967/pexels-photo-2619967.jpeg')"></div>
    <div style="position:relative;padding:0 16px"><span class="tag">Classic</span></div>
    <div class="card-content">
      <h3>Pepperoni Classic</h3>
      <p>Traditional pepperoni with mozzarella cheese</p>
    </div>
    <div class="bottom">
      <strong class="price"></strong>
      <button class="add-btn" data-id="1" data-name="Pepperoni Classic" data-desc="Traditional pepperoni pizza" data-img="https://images.pexels.com/photos/2619967/pexels-photo-2619967.jpeg" data-base="499">Add</button>
    </div>
  </article>

  <article class="card">
    <div class="image" style="background-image:url('https://images.pexels.com/photos/825661/pexels-photo-825661.jpeg')"></div>
    <div style="position:relative;padding:0 16px"><span class="tag">Best Seller</span></div>
    <div class="card-content">
      <h3>Cheese Lovers</h3>
      <p>A blend of mozzarella, cheddar, and parmesan</p>
    </div>
    <div class="bottom">
      <strong class="price"></strong>
      <button class="add-btn" data-id="2" data-name="Cheese Lovers" data-desc="Cheesy delight with three types of cheese" data-img="https://images.pexels.com/photos/825661/pexels-photo-825661.jpeg" data-base="449">Add</button>
    </div>
  </article>
</section>

<div class="modal-overlay" id="orderSummary">
  <div class="custom-modal" onclick="event.stopPropagation()">
    <div class="custom-left">
      <h3>Your Order</h3>
      <div id="orderItems"></div>
      <div style="margin-top:12px;font-size:14px">
        <div style="display:flex;justify-content:space-between"><span>Subtotal</span><strong id="osSubtotal">₱0</strong></div>
        <div style="display:flex;justify-content:space-between"><span>Delivery</span><strong id="deliveryFee">₱49</strong></div>
        <div class="total-row"><strong>Total</strong><strong id="osTotal">₱0</strong></div>
      </div>
    </div>
    <div class="custom-right">
      <h3>Customer Info</h3>
      <input id="osName" placeholder="Full Name" style="width:100%;padding:12px;margin-bottom:10px;border-radius:10px;border:1px solid #eee" value="<?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?>">
      <input id="osEmail" placeholder="Email Address" style="width:100%;padding:12px;margin-bottom:10px;border-radius:10px;border:1px solid #eee" value="<?php echo htmlspecialchars($user['email']); ?>">
      <input id="osPhone" placeholder="Phone Number" style="width:100%;padding:12px;margin-bottom:10px;border-radius:10px;border:1px solid #eee" value="<?php echo htmlspecialchars($user['phone']); ?>">
      <textarea id="osAddress" placeholder="Delivery Address" style="width:100%;padding:12px;margin-bottom:10px;border-radius:10px;border:1px solid #eee"><?php echo htmlspecialchars($user['address']); ?></textarea>
      <select id="paymentMethod" style="width:100%;padding:12px;margin-bottom:14px;border-radius:10px;border:1px solid #eee">
        <option>Select payment method</option>
        <option>Cash on Delivery</option>
        <option>Card</option>
      </select>
      <div class="controls">
        <button class="btn-addcart" id="placeOrderBtn">Place Order</button>
        <button class="btn-cancel" onclick="document.getElementById('orderSummary').classList.remove('show')">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal">
  <div class="custom-modal" onclick="event.stopPropagation()">
    <div class="custom-left promo">
      <img id="modalImg">
      <h3 id="modalName"></h3>
      <p id="modalDesc"></p>
    </div>
    <div class="custom-right">
      <div class="section-title">Select Size</div>
      <div class="sizes">
        <div class="size-option"><label><input type="radio" name="size" data-id="1" data-name="Small" data-price="499" checked> Small ₱499</label></div>
        <div class="size-option"><label><input type="radio" name="size" data-id="2" data-name="Medium" data-price="699"> Medium ₱699</label></div>
        <div class="size-option"><label><input type="radio" name="size" data-id="3" data-name="Large" data-price="899"> Large ₱899</label></div>
      </div>
      <div class="section-title">Add Toppings</div>
      <div class="toppings">
        <div class="topping-option"><label><input type="checkbox" data-id="1" data-name="Extra Cheese" data-price="30"> Extra Cheese +₱30</label></div>
        <div class="topping-option"><label><input type="checkbox" data-id="2" data-name="Bacon" data-price="40"> Bacon +₱40</label></div>
        <div class="topping-option"><label><input type="checkbox" data-id="3" data-name="Mushrooms" data-price="20"> Mushrooms +₱20</label></div>
        <div class="topping-option"><label><input type="checkbox" data-id="4" data-name="Onions" data-price="10"> Onions +₱10</label></div>
      </div>
      <div class="section-title">Quantity</div>
      <div style="display:flex;align-items:center;gap:12px">
        <button id="qtyMinus" style="padding:5px 10px;cursor:pointer">−</button>
        <strong id="qtyValue">1</strong>
        <button id="qtyPlus" style="padding:5px 10px;cursor:pointer">+</button>
      </div>
      <div class="total-row"><strong>Total</strong><strong id="modalTotal">₱499</strong></div>
      <div class="controls">
        <button class="btn-addcart" id="addToCartBtn">Add to Cart</button>
        <button class="btn-cancel" onclick="document.getElementById('modal').classList.remove('show')">Cancel</button>
      </div>
    </div>
  </div>
</div>

<script>
/* --- CORE JAVASCRIPT --- */
const currentUser = <?php echo json_encode($user); ?>;
let cart = JSON.parse(localStorage.getItem('hp_cart')||'[]');
document.getElementById('navCount').textContent = cart.length;

// SEARCH LOGIC
function filterPizzas() {
    const filter = document.getElementById('pizzaSearch').value.toLowerCase();
    const cards = document.querySelectorAll('.card');
    
    cards.forEach(card => {
        const title = card.querySelector('h3').textContent.toLowerCase();
        const desc = card.querySelector('p').textContent.toLowerCase();
        
        // Show if name or description matches search
        if (title.includes(filter) || desc.includes(filter)) {
            card.style.display = "flex";
        } else {
            card.style.display = "none";
        }
    });
}

// NAVIGATION
function logout(){ 
    if(confirm("Are you sure you want to logout?")) {
        localStorage.removeItem('hp_cart'); // Optional: clear cart on logout
        window.location.href='logout.php'; 
    }
}
function goProfile(){ window.location.href='profile.php'; }
function goOrders(){ window.location.href='orders.php'; }

// UI ELEMENTS
const profileBtn = document.getElementById('profileBtn');
const profileDropdown = document.getElementById('profileDropdown');
profileBtn.onclick = e=>{
  e.stopPropagation();
  profileDropdown.style.display = profileDropdown.style.display==='block'?'none':'block';
};
document.addEventListener('click', ()=>profileDropdown.style.display='none');

const menuBtn=document.getElementById('menuBtn');
const menuPanel=document.getElementById('menuPanel');
const menuOverlay=document.getElementById('menuOverlay');
menuBtn.onclick=()=>{
  menuPanel.style.transform='translateX(0)';
  menuOverlay.style.display='block';
};
menuOverlay.onclick=()=>{
  menuPanel.style.transform='translateX(100%)';
  menuOverlay.style.display='none';
};

// ORDERING LOGIC
let currentProduct=null;
let quantity=1;
const modal=document.getElementById('modal');

document.querySelectorAll('.add-btn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    currentProduct={id:btn.dataset.id,name:btn.dataset.name,desc:btn.dataset.desc,img:btn.dataset.img,base:btn.dataset.base};
    document.getElementById('modalImg').src=currentProduct.img;
    document.getElementById('modalName').textContent=currentProduct.name;
    document.getElementById('modalDesc').textContent=currentProduct.desc;
    quantity=1;document.getElementById('qtyValue').textContent='1';
    document.querySelectorAll('.toppings input').forEach(cb=>cb.checked=false);
    document.querySelector('input[name="size"]').checked=true;
    calculateModalTotal();
    modal.classList.add('show');
  });
});

document.getElementById('qtyPlus').onclick=()=>{
  quantity++; document.getElementById('qtyValue').textContent=quantity; calculateModalTotal();
};
document.getElementById('qtyMinus').onclick=()=>{
  if(quantity>1){quantity--;document.getElementById('qtyValue').textContent=quantity;calculateModalTotal();}
};

function calculateModalTotal(){
  let basePrice=0;
  document.querySelectorAll('input[name="size"]').forEach(radio=>{if(radio.checked) basePrice=Number(radio.dataset.price);});
  let toppingsPrice=0;
  document.querySelectorAll('.toppings input:checked').forEach(cb=>toppingsPrice+=Number(cb.dataset.price));
  const total=(basePrice+toppingsPrice)*quantity;
  document.getElementById('modalTotal').textContent='₱'+total.toLocaleString('en-PH');
}
document.querySelectorAll('input[name="size"],.toppings input').forEach(el=>el.addEventListener('change',calculateModalTotal));

document.getElementById('addToCartBtn').onclick=()=>{
  let selectedSize={};
  document.querySelectorAll('input[name="size"]').forEach(r=>{if(r.checked) selectedSize={id:r.dataset.id,name:r.dataset.name,price:Number(r.dataset.price)};});
  let toppings=[]; document.querySelectorAll('.toppings input:checked').forEach(cb=>toppings.push({id:cb.dataset.id,name:cb.dataset.name,price:Number(cb.dataset.price)}));
  const totalPrice=(selectedSize.price+toppings.reduce((a,b)=>a+b.price,0))*quantity;
  const item={product_id:currentProduct.id,product_name:currentProduct.name,size:selectedSize,toppings:toppings,quantity:quantity,unit_price:selectedSize.price,total_price:totalPrice};
  cart.push(item); localStorage.setItem('hp_cart',JSON.stringify(cart)); document.getElementById('navCount').textContent=cart.length;
  modal.classList.remove('show'); 
};

// CHECKOUT SUMMARY
const orderSummary = document.getElementById('orderSummary');
const orderItemsEl = document.getElementById('orderItems');
const osSubtotalEl = document.getElementById('osSubtotal');
const osTotalEl = document.getElementById('osTotal');
const DELIVERY_FEE = 49;

document.getElementById('cartBtn').onclick = () => {
  renderOrderSummary();
  orderSummary.classList.add('show');
};

function renderOrderSummary() {
  orderItemsEl.innerHTML = '';
  if(cart.length===0){ orderItemsEl.innerHTML = '<p style="color:#777">Your cart is empty</p>'; }
  let subtotal = 0;
  cart.forEach((item, index)=>{
    subtotal += item.total_price;
    const div = document.createElement('div');
    div.style.cssText = 'background:#faf7ff;border-radius:12px;padding:12px;margin-bottom:10px;position:relative;';
    div.innerHTML = `
        <strong>${item.product_name} (${item.size.name}) × ${item.quantity}</strong>
        <div style="font-size:13px;color:#555">${item.toppings.length?item.toppings.map(t=>t.name).join(', '):'No extra toppings'}</div>
        <div style="margin-top:6px;font-weight:700">₱${item.total_price.toLocaleString('en-PH')}</div>
        <button onclick="removeFromCart(${index})" style="position:absolute;top:10px;right:10px;background:none;border:none;color:red;cursor:pointer;">×</button>
    `;
    orderItemsEl.appendChild(div);
  });
  osSubtotalEl.textContent = '₱'+subtotal.toLocaleString('en-PH');
  osTotalEl.textContent = '₱'+(subtotal+DELIVERY_FEE).toLocaleString('en-PH');
}

function removeFromCart(index) {
    cart.splice(index, 1);
    localStorage.setItem('hp_cart', JSON.stringify(cart));
    document.getElementById('navCount').textContent = cart.length;
    renderOrderSummary();
}

document.getElementById('placeOrderBtn').onclick = async () => {
    if (cart.length === 0) { alert('Cart is empty'); return; }
    const paymentMethod = document.getElementById('paymentMethod').value;
    if (paymentMethod === 'Select payment method') { alert('Please select a payment method'); return; }
    
    const orderData = {
        customer_name: document.getElementById('osName').value.trim(),
        email: document.getElementById('osEmail').value.trim(),
        phone: document.getElementById('osPhone').value.trim(),
        address: document.getElementById('osAddress').value.trim(),
        items: cart,
        subtotal: parseFloat(osSubtotalEl.textContent.replace(/[₱,]/g, '')),
        delivery_fee: DELIVERY_FEE,
        total: parseFloat(osTotalEl.textContent.replace(/[₱,]/g, '')),
        payment_method: paymentMethod
    };

    try {
        const response = await fetch('save_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(orderData)
        });
        const result = await response.json();
        if (result.success) {
            localStorage.removeItem('hp_cart');
            window.location.href = 'orders.php';
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) { alert('Could not connect to server.'); }
};

// INITIALIZE PRICES
document.querySelectorAll('.card').forEach(card=>{
  const btn=card.querySelector('.add-btn');
  const priceEl=card.querySelector('.price');
  if(btn&&priceEl) priceEl.textContent='₱'+Number(btn.dataset.base).toLocaleString('en-PH');
});
</script>
</body>
</html>