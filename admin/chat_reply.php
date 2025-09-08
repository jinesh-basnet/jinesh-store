<?php
require_once '../includes/db.php';
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}
$sid = isset($_GET['sid']) ? $_GET['sid'] : '';
if ($sid === '') { header('Location: chat_inbox.php'); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chat Reply - Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
.kb-transcript { height: 520px; overflow-y:auto; padding:10px; background:#fff; border:1px solid #e5e7eb; border-radius:10px; }
.kb-msg { margin:6px 0; padding:8px 10px; border-radius:10px; font-size:14px; line-height:1.4; max-width:85%; }
.kb-bot { background:#eef2ff; color:#1e293b; }
.kb-user { background:#dcfce7; color:#064e3b; margin-left:auto; }
.kb-admin { background:#dbeafe; color:#1e3a8a; margin-left:auto; }
</style>
</head>
<body class="bg-gray-100">
  <div class="min-h-screen p-4 container mx-auto">
    <div class="bg-white rounded-lg shadow p-4 mb-4 flex items-center justify-between">
      <h1 class="text-xl font-semibold">Conversation</h1>
      <div>
        <code class="text-sm text-gray-600">Session: <?php echo htmlspecialchars($sid); ?></code>
        <a href="chat_inbox.php" class="text-blue-600 ml-3"><i class="fas fa-arrow-left"></i> Back</a>
      </div>
    </div>
    <div class="bg-white rounded-lg shadow p-4">
      <div id="t" class="kb-transcript"></div>
      <div class="mt-3 flex gap-2">
        <input id="m" class="form-control" placeholder="Type reply..." />
        <button id="send" class="btn btn-primary">Send</button>
      </div>
    </div>
  </div>
<script>
const sid = <?php echo json_encode($sid); ?>;
const t = document.getElementById('t');
const m = document.getElementById('m');
const sendBtn = document.getElementById('send');
let lastLen = 0;

function add(role, text){
  const div = document.createElement('div');
  div.className = 'kb-msg ' + (role==='user'?'kb-user':(role==='admin'?'kb-admin':'kb-bot'));
  div.textContent = text; t.appendChild(div); t.scrollTop = t.scrollHeight;
}

async function load(){
  try{
    const res = await fetch('../chat_endpoint.php?action=admin_get&sid='+encodeURIComponent(sid));
    const data = await res.json();
    if (data.messages){
      if (data.messages.length !== lastLen){
        t.innerHTML='';
        data.messages.forEach(msg => add(msg.role, msg.message));
        lastLen = data.messages.length;
      }
    }
  }catch(e){ console.error(e); }
  setTimeout(load, 2000);
}

async function send(){
  const text = m.value.trim(); if (!text) return;
  try{
    const res = await fetch('../chat_endpoint.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'admin_send', sid:sid, message:text }) });
    const data = await res.json();
    if (!data.error){ m.value=''; }
  }catch(e){ console.error(e); }
}

sendBtn.addEventListener('click', send);
m.addEventListener('keydown', (e)=>{ if (e.key==='Enter') send(); });
load();
</script>
</body>
</html>
