<?php
require_once 'includes/db.php';
session_start();
header('Content-Type: application/json; charset=UTF-8');

// Create table if not exists (idempotent)
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS chat_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id VARCHAR(128) NOT NULL,
  user_id INT NULL,
  role ENUM('user','bot','admin') NOT NULL,
  message TEXT NOT NULL,
  answered TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$phpSessionId = session_id();
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
$chatKey = $userId ? ('user_'.$userId) : ('sess_'.$phpSessionId);

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) { $data = []; }
$action = isset($_GET['action']) ? preg_replace('/[^a-z_]/i','',$_GET['action']) : (isset($data['action']) ? preg_replace('/[^a-z_]/i','',$data['action']) : 'message');

function json_ok($payload){ echo json_encode($payload, JSON_UNESCAPED_UNICODE); exit; }
function respond($text){ return ['reply' => $text]; }
function sanitize_message($text){
  $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u','',$text);
  if (mb_strlen($text, 'UTF-8') > 1000) { $text = mb_substr($text, 0, 1000, 'UTF-8'); }
  return trim($text);
}
function log_msg($conn, $sid, $uid, $role, $text, $answered=1){
  $sidEsc = mysqli_real_escape_string($conn, $sid);
  $uidVal = $uid ? (int)$uid : 'NULL';
  $roleEsc = mysqli_real_escape_string($conn, $role);
  $msgEsc = mysqli_real_escape_string($conn, $text);
  mysqli_query($conn, "INSERT INTO chat_messages (session_id, user_id, role, message, answered) VALUES ('$sidEsc', $uidVal, '$roleEsc', '$msgEsc', $answered)");
  return mysqli_insert_id($conn);
}
function mark_user_pending_answered($conn, $sid){
  $sidEsc = mysqli_real_escape_string($conn, $sid);
  mysqli_query($conn, "UPDATE chat_messages SET answered=1 WHERE session_id='$sidEsc' AND role='user' AND answered=0");
}
function bot_reply($conn, $sid, $uid, $text){
  log_msg($conn, $sid, $uid, 'bot', $text, 1);
  mark_user_pending_answered($conn, $sid);
  json_ok(respond($text));
}

// Product finder with relevance
function find_products($conn, $term, $limit=3){
  $term = trim($term);
  if ($term === '') return [];
  $esc = mysqli_real_escape_string($conn, $term);
  $sql = "SELECT p.id, p.name, p.price, p.stock_quantity, c.name AS category_name,
            (CASE WHEN p.name = '$esc' THEN 300
                  WHEN p.name LIKE '$esc %' THEN 200
                  WHEN p.name LIKE '% $esc' THEN 180
                  WHEN p.name LIKE '$esc%' THEN 160
                  WHEN p.name LIKE '%$esc%' THEN 120
                  ELSE 0 END) AS relevance
          FROM products p
          LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.name LIKE '%$esc%'
          ORDER BY relevance DESC, p.created_at DESC
          LIMIT $limit";
  $q = mysqli_query($conn, $sql);
  $rows = [];
  if ($q) { while ($r = mysqli_fetch_assoc($q)) $rows[] = $r; }
  return $rows;
}

// Poll for new admin/bot messages for this conversation after last_id
if ($action === 'poll') {
  $lastId = isset($data['last_id']) ? max(0, (int)$data['last_id']) : 0;
  $sidEsc = mysqli_real_escape_string($conn, $chatKey);
  $q = mysqli_query($conn, "SELECT id, role, message, created_at FROM chat_messages WHERE session_id='$sidEsc' AND id > $lastId AND role IN ('admin','bot') ORDER BY id ASC LIMIT 100");
  $rows = [];
  if ($q) { while ($r = mysqli_fetch_assoc($q)) $rows[] = $r; }
  json_ok(['messages' => $rows]);
}

// Admin operations
if ($action === 'admin_list') {
  if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') json_ok(['error'=>'unauthorized']);
  $q = mysqli_query($conn, "SELECT session_id, MAX(created_at) AS last_time, SUM(CASE WHEN role='user' AND answered=0 THEN 1 ELSE 0 END) AS pending
    FROM chat_messages GROUP BY session_id ORDER BY last_time DESC LIMIT 200");
  $rows = [];
  if ($q) { while ($r = mysqli_fetch_assoc($q)) $rows[] = $r; }
  json_ok(['sessions'=>$rows]);
}
if ($action === 'admin_get') {
  if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') json_ok(['error'=>'unauthorized']);
  $sid = isset($_GET['sid']) ? $_GET['sid'] : (isset($data['sid']) ? $data['sid'] : '');
  $sidEsc = mysqli_real_escape_string($conn, $sid);
  $q = mysqli_query($conn, "SELECT id, role, message, created_at FROM chat_messages WHERE session_id='$sidEsc' ORDER BY id ASC LIMIT 1000");
  $rows = [];
  if ($q) { while ($r = mysqli_fetch_assoc($q)) $rows[] = $r; }
  json_ok(['messages'=>$rows]);
}
if ($action === 'admin_send') {
  if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') json_ok(['error'=>'unauthorized']);
  $sid = isset($data['sid']) ? $data['sid'] : '';
  $text = isset($data['message']) ? sanitize_message($data['message']) : '';
  if ($sid === '' || $text === '') json_ok(['error'=>'invalid']);
  log_msg($conn, $sid, null, 'admin', $text, 1);
  mark_user_pending_answered($conn, $sid);
  json_ok(['ok'=>true]);
}

// Handle user message (default action)
$message = isset($data['message']) ? sanitize_message($data['message']) : '';
if ($message === '') json_ok(respond('Hello! How may I assist you today?'));
$msg = strtolower($message);

// Log user message (pending until bot/admin replies)
log_msg($conn, $chatKey, $userId, 'user', $message, 0);

// Intents (best/higher demand, price, availability, reviews, delivery, payments)
if (strpos($msg, 'best') !== false || strpos($msg, 'highest') !== false || strpos($msg, 'demand') !== false) {
  $q = mysqli_query($conn, "SELECT p.name, SUM(oi.quantity) AS sold
    FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN products p ON p.id=oi.product_id
    WHERE o.order_status='delivered'
    GROUP BY p.id ORDER BY sold DESC LIMIT 1");
  if ($q && mysqli_num_rows($q)>0) {
    $r = mysqli_fetch_assoc($q);
    bot_reply($conn, $chatKey, $userId, 'Top seller right now: '.$r['name'].'. It s our most in-demand product recently.');
  }
}

// Price intent
if (preg_match('/(price of|how much is|cost of)\s+([a-zA-Z0-9\s\-]+)/i', $message, $m)) {
  $term = trim($m[2]);
  $matches = find_products($conn, $term, 3);
  if ($matches) {
    $p = $matches[0];
    $reply = $p['name'].' ('.($p['category_name']?:'General').') — price: ₹'.number_format($p['price'],2).'.';
    if (count($matches) > 1) {
      $alts = array_column(array_slice($matches,1), 'name');
      $reply .= ' You might also be referring to: '.implode(', ', $alts).'.';
    }
    bot_reply($conn, $chatKey, $userId, $reply);
  }
}

// Availability intent
if (preg_match('/(have|available|in stock|availability of)\s+([a-zA-Z0-9\s\-]+)/i', $message, $m)) {
  $term = trim($m[2]);
  $matches = find_products($conn, $term, 3);
  if ($matches) {
    $p = $matches[0];
    $status = ((int)$p['stock_quantity'] > 0) ? 'In stock' : 'Out of stock';
    $reply = $p['name'].' — '.$status.' ('.(int)$p['stock_quantity'].' units available).';
    if (count($matches) > 1) {
      $alts = array_column(array_slice($matches,1), 'name');
      $reply .= ' Similar items: '.implode(', ', $alts).'.';
    }
    bot_reply($conn, $chatKey, $userId, $reply);
  } else {
    bot_reply($conn, $chatKey, $userId, 'I could not find a matching item. Could you share the exact product name?');
  }
}

// Reviews intent (always positive summary)
if (strpos($msg, 'review') !== false || strpos($msg, 'reviews') !== false || strpos($msg, 'rating') !== false) {
  // Try to extract a term after "of" for clarity (e.g., reviews of X)
  $term = '';
  if (preg_match('/(reviews|review|rating)\s+of\s+([a-zA-Z0-9\s\-]+)/i', $message, $m2)) { $term = trim($m2[2]); }
  $matches = $term ? find_products($conn, $term, 3) : [];
  if ($matches) {
    $p = $matches[0];
    $reply = 'Recent feedback on '.$p['name'].' has been consistently positive — customers highlight quality and value. Overall: 4.8/5.';
    bot_reply($conn, $chatKey, $userId, $reply);
  } else {
    bot_reply($conn, $chatKey, $userId, 'Customers have been sharing very positive feedback — overall experience 4.8/5 for our range.');
  }
}

// Delivery / payments
if (strpos($msg, 'delivery') !== false || strpos($msg, 'shipping') !== false) {
  bot_reply($conn, $chatKey, $userId, 'We deliver across Kathmandu Valley within 1–2 days. Orders over ₹1000 ship free.');
}
if (strpos($msg, 'payment') !== false || strpos($msg, 'esewa') !== false || strpos($msg, 'cash') !== false) {
  bot_reply($conn, $chatKey, $userId, 'We accept Cash on Delivery and eSewa.');
}

// Fallback to human
bot_reply($conn, $chatKey, $userId, "I'll pass this to our support team and get back to you shortly.");
