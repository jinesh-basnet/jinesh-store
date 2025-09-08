<?php
require_once '../includes/db.php';
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chat Inbox - Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
  <div class="min-h-screen p-4 container mx-auto">
    <div class="bg-white rounded-lg shadow p-4 mb-4 flex items-center justify-between">
      <h1 class="text-xl font-semibold">Chat Inbox</h1>
      <a href="dashboard.php" class="text-blue-600"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
    <div class="bg-white rounded-lg shadow p-4">
      <table class="min-w-full table">
        <thead>
          <tr>
            <th class="px-3 py-2 text-left">Session</th>
            <th class="px-3 py-2 text-left">Last activity</th>
            <th class="px-3 py-2 text-left">Pending</th>
            <th class="px-3 py-2 text-right">Action</th>
          </tr>
        </thead>
        <tbody id="rows"></tbody>
      </table>
      <div id="empty" class="text-center text-gray-500 py-6 hidden">No conversations yet.</div>
    </div>
  </div>
<script>
async function loadInbox(){
  try{
    const res = await fetch('../chat_endpoint.php?action=admin_list');
    const data = await res.json();
    const tbody = document.getElementById('rows');
    const empty = document.getElementById('empty');
    tbody.innerHTML='';
    if (data.sessions && data.sessions.length){
      empty.classList.add('hidden');
      data.sessions.forEach(s => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td class="px-3 py-2 font-mono text-sm">${s.session_id}</td>
          <td class="px-3 py-2">${s.last_time}</td>
          <td class="px-3 py-2">${s.pending||0}</td>
          <td class="px-3 py-2 text-right">
            <a href="chat_reply.php?sid=${encodeURIComponent(s.session_id)}" class="text-blue-600">Open</a>
          </td>`;
        tbody.appendChild(tr);
      });
    } else {
      empty.classList.remove('hidden');
    }
  }catch(e){ console.error(e); }
}
loadInbox();
setInterval(loadInbox, 5000);
</script>
</body>
</html>
