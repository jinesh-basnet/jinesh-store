<?php
require_once 'includes/functions.php';
session_start();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chatbot - Jinesh Groceries</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>
.kb-page { max-width: 960px; margin: 0 auto; padding: 20px; }
.kb-card { background:#fff; border:1px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 20px rgba(0,0,0,0.06); }
.kb-page-header { display:flex; align-items:center; justify-content: space-between; padding: 16px; background:#f8fafc; border-bottom:1px solid #e5e7eb; }
.kb-page-body { display:flex; gap: 16px; padding: 16px; }
.kb-col { flex:1; }
.kb-transcript { height: 480px; overflow-y:auto; padding:10px; background:#fff; border:1px solid #e5e7eb; border-radius:10px; }
.kb-input-row { display:flex; gap:8px; margin-top: 12px; }
.kb-input-row input { flex:1; padding:10px; border:1px solid #e5e7eb; border-radius:8px; }
.kb-input-row button { padding:10px 14px; border:0; border-radius:8px; background:#3b82f6; color:#fff; cursor:pointer; }
.kb-faq { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:10px; }
.kb-faq h3 { margin:0 0 8px 0; font-size: 14px; color:#374151; }
.kb-faq button { margin:4px; padding:6px 10px; border:1px solid #e5e7eb; border-radius:9999px; background:#fff; cursor:pointer; font-size:12px; }
.kb-msg { margin:6px 0; padding:8px 10px; border-radius:10px; font-size:14px; line-height:1.4; max-width:85%; }
.kb-bot { background:#eef2ff; color:#1e293b; }
.kb-user { background:#dcfce7; color:#064e3b; margin-left:auto; }
</style>
</head>
<body style="background:#f3f4f6">
  <div class="kb-page">
    <div class="kb-card">
      <div class="kb-page-header">
        <div><a href="<?php echo url('index.php'); ?>" class="text-blue-600"><i class="fas fa-arrow-left"></i></a> <strong style="margin-left:8px">Chat with us</strong></div>
        <div><i class="fas fa-robot"></i></div>
      </div>
      <div class="kb-page-body">
        <div class="kb-col">
          <div id="kbTranscript" class="kb-transcript"></div>
          <div class="kb-input-row">
            <input id="kbInput" type="text" placeholder="Type your message..." />
            <button id="kbSend">Send</button>
          </div>
        </div>
        <div class="kb-col" style="max-width:320px">
          <div class="kb-faq">
            <h3>Quick questions</h3>
            <div>
              <button data-q="Best demand product">Best sellers</button>
              <button data-q="Price of Jack daniels">Price query</button>
              <button data-q="Is Khukuri available">Availability</button>
              <button data-q="Reviews of Gorkha beer">Reviews</button>
              <button data-q="Delivery">Delivery</button>
              <button data-q="Payments">Payments</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
<script>
(function(){
  const t = document.getElementById('kbTranscript');
  const i = document.getElementById('kbInput');
  const s = document.getElementById('kbSend');
  let lastId = 0;
  function addMsg(text, from='bot', id=null){
    const div = document.createElement('div');
    div.className = 'kb-msg ' + (from==='bot'?'kb-bot':'kb-user');
    div.textContent = text; t.appendChild(div); t.scrollTop = t.scrollHeight;
    if (id) lastId = Math.max(lastId, id);
  }
  async function poll(){
    try{
      const res = await fetch('chat_endpoint.php?action=poll', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({last_id:lastId})});
      const data = await res.json();
      if (data.messages){ data.messages.forEach(m => addMsg(m.message, m.role==='admin'?'bot':'bot', m.id)); }
    }catch(e){}
    setTimeout(poll, 2000);
  }
  async function send(text){
    if (!text) return; addMsg(text,'user');
    try{
      const res = await fetch('chat_endpoint.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({message:text})});
      const data = await res.json();
      if (data.reply) addMsg(data.reply,'bot');
    }catch(e){ addMsg('Network error.'); }
  }
  s.addEventListener('click',()=>{ const v=i.value.trim(); if(!v)return; i.value=''; send(v); });
  i.addEventListener('keydown',(e)=>{ if(e.key==='Enter'){ const v=i.value.trim(); if(!v)return; i.value=''; send(v);} });
  document.querySelectorAll('[data-q]').forEach(btn=> btn.addEventListener('click',()=> send(btn.getAttribute('data-q'))));
  poll();
})();
</script>
</body>
</html>
