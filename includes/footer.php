<!-- Footer -->
<footer class="bg-gradient-to-b from-blue-900 to-blue-800 text-white mt-16">
  <div class="max-w-6xl mx-auto px-6 py-16">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-12">

      <!-- About Section -->
      <div class="text-center md:text-left">
        <h3 class="text-2xl font-semibold mb-4 uppercase tracking-wide">About Jinesh Groceries</h3>
        <p class="text-blue-200 text-sm leading-relaxed">
         Your One-Stop Shop for Quality Groceries & Essentials
We deliver fresh groceries and household essentials right to your doorstep. Enjoy a wide selection of products, from daily staples to specialty items, all at affordable prices. Convenience, quality, and customer satisfaction are at the heart of what we do. Shop with us for a hassle-free, reliable, and enjoyable shopping experience.
        </p>
      </div>

      <!-- Quick Links -->
      <div class="text-center">
        <h3 class="text-2xl font-semibold mb-4 uppercase tracking-wide">Quick Links</h3>
        <ul class="space-y-3">
          <li>
            <a href="<?php echo url('index.php'); ?>"
               class="block text-sm text-blue-200 hover:text-white hover:underline focus:outline-none focus:ring-2 focus:ring-blue-500 rounded transition">
              Home
            </a>
          </li>
          <li>
            <a href="<?php echo url('index.php?category=1'); ?>"
               class="block text-sm text-blue-200 hover:text-white hover:underline focus:outline-none focus:ring-2 focus:ring-blue-500 rounded transition">
              Products
            </a>
          </li>
          <li>
            <a href="<?php echo url('cart.php'); ?>"
               class="block text-sm text-blue-200 hover:text-white hover:underline focus:outline-none focus:ring-2 focus:ring-blue-500 rounded transition">
              Cart
            </a>
          </li>
          <li>
            <a href="<?php echo url('orders.php'); ?>"
               class="block text-sm text-blue-200 hover:text-white hover:underline focus:outline-none focus:ring-2 focus:ring-blue-500 rounded transition">
              My Orders
            </a>
          </li>
        </ul>
      </div>

      <!-- Contact Info -->
      <div class="text-center md:text-right">
        <h3 class="text-2xl font-semibold mb-4 uppercase tracking-wide">Contact Us</h3>
        <ul class="space-y-4 text-sm">
          <li class="flex items-center justify-center md:justify-end">
            <span class="p-2 bg-blue-700 rounded-full mr-3">
              <i class="fas fa-phone-alt"></i>
            </span>
            <a href="tel:+9771234567890" class="text-blue-200 hover:text-white focus:outline-none focus:underline transition">
              +977 9840143342
            </a>
          </li>
          <li class="flex items-center justify-center md:justify-end">
            <span class="p-2 bg-blue-700 rounded-full mr-3">
              <i class="fas fa-envelope"></i>
            </span>
            <a href="mailto:info@gmail.com" class="text-blue-200 hover:text-white focus:outline-none focus:underline transition">
              jinesh2@gmail.com
            </a>
          </li>
          <li class="flex items-center justify-center md:justify-end">
            <span class="p-2 bg-blue-700 rounded-full mr-3">
              <i class="fas fa-map-marker-alt"></i>
            </span>
            <span class="text-blue-200">Lalitpur, Nepal</span>
          </li>
        </ul>
      </div>

    </div>

    <!-- Divider -->
    <div class="border-t border-blue-700 my-12"></div>

    <!-- Social & Copyright -->
    <div class="flex flex-col md:flex-row items-center justify-between space-y-4 md:space-y-0">
      <!-- Social Icons -->
      <div class="flex space-x-6">
        <a href="#" class="p-2 bg-blue-700 rounded-full hover:bg-blue-600 transform hover:scale-110 transition">
          <i class="fab fa-facebook-f"></i>
        </a>
        <a href="#" class="p-2 bg-blue-700 rounded-full hover:bg-blue-600 transform hover:scale-110 transition">
          <i class="fab fa-instagram"></i>
        </a>
        <a href="#" class="p-2 bg-blue-700 rounded-full hover:bg-blue-600 transform hover:scale-110 transition">
          <i class="fab fa-twitter"></i>
        </a>
      </div>
      <!-- Copyright -->
      <p class="text-blue-200 text-xs">
        &copy; 2025 <strong>Jinesh Groceries</strong>. All rights reserved.
      </p>
    </div>
  </div>
</footer>
<script src="assets/js/chatbot.js"></script>
