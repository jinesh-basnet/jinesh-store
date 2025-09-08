(function(){
  if (window.__KB_CHAT_INIT__) return; // guard
  window.__KB_CHAT_INIT__ = true;
  document.addEventListener('DOMContentLoaded', function(){
    const createEl = (tag, cls) => { const e = document.createElement(tag); if (cls) e.className = cls; return e; };

    // Config: inline popup enabled
    const DIRECT_OPEN = false;

    const chatBtn = createEl('button', 'kb-chat-btn');
    // Inline fallback styles to ensure visibility even if CSS not loaded
    chatBtn.style.position = 'fixed';
    chatBtn.style.left = chatBtn.style.left || '20px';
    chatBtn.style.top = chatBtn.style.top || '20px';
    chatBtn.style.width = '68px';
    chatBtn.style.height = '68px';
    chatBtn.style.borderRadius = '50%';
    chatBtn.style.border = '0';
    chatBtn.style.cursor = 'pointer';
    chatBtn.style.zIndex = '9999';
    chatBtn.style.display = 'flex';
    chatBtn.style.alignItems = 'center';
    chatBtn.style.justifyContent = 'center';
    chatBtn.style.background = 'linear-gradient(135deg, #6C63FF 0%, #4ECDC4 100%)';
    chatBtn.style.color = '#fff';

    // Inline SVG icon for chatbot (chat bubble)
    chatBtn.innerHTML = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5C20 15.8807 18.8807 17 17.5 17H9.41421L6 20.4142V17H6.5C5.11929 17 4 15.8807 4 14.5V6.5C4 5.11929 5.11929 4 6.5 4H17.5C18.8807 4 20 5.11929 20 6.5V14.5Z" stroke="white" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    chatBtn.setAttribute('aria-label', 'Chat with us');
    chatBtn.title = 'Chat with us';

    document.body.appendChild(chatBtn);

    // If direct open requested, navigate to page
    if (DIRECT_OPEN) {
      chatBtn.addEventListener('click', function(){ window.location.href = 'chatbot.php'; });
      return;
    }

    // Build inline popup UI
    const chatBox = createEl('div', 'kb-chat-box hidden');
    chatBox.style.display = 'none'; // fallback hidden
    const header = createEl('div', 'kb-chat-header');
    header.innerHTML = '<span>Support</span><div><a href="chatbot.php" class="text-blue-600 text-sm" style="margin-right:8px">Open</a><button class="kb-close">×</button></div>';
    const body = createEl('div', 'kb-chat-body');
    const quick = createEl('div', 'kb-quick');
    const qs = ['FAQ','Delivery','Payments','My order','Find apples'];
    qs.forEach(q => { const b = createEl('button','kb-quick-btn'); b.textContent = q; b.addEventListener('click',()=> sendText(q)); quick.appendChild(b); });
    const inputRow = createEl('div', 'kb-chat-input');
    const input = createEl('input'); input.type = 'text'; input.placeholder = 'Type your message...';
    const sendBtn = createEl('button', 'kb-send'); sendBtn.textContent = 'Send';
    inputRow.appendChild(input); inputRow.appendChild(sendBtn);
    chatBox.appendChild(header); chatBox.appendChild(body); chatBox.appendChild(quick); chatBox.appendChild(inputRow);
    document.body.appendChild(chatBox);

    // Helpers for positioning
    function clamp(n, min, max){ return Math.max(min, Math.min(max, n)); }
    function positionChatBox(){
      const btnRect = chatBtn.getBoundingClientRect();
      const boxW = chatBox.offsetWidth || 360;
      const boxH = chatBox.offsetHeight || 360;
      const margin = 12;
      const spaceAbove = btnRect.top;
      let top = (spaceAbove > boxH + margin) ? (btnRect.top - boxH - margin) : (btnRect.top + btnRect.height + margin);
      let left = clamp(btnRect.left + btnRect.width/2 - boxW/2, 10, window.innerWidth - boxW - 10);
      chatBox.style.position = 'fixed';
      chatBox.style.top = Math.round(top) + 'px';
      chatBox.style.left = Math.round(left) + 'px';
      chatBox.style.right = 'auto'; chatBox.style.bottom = 'auto'; chatBox.style.zIndex = '9999';
    }

    // Draggable button with persisted position
    const KEY = 'kb_chat_pos';
    function applyPos(pos){
      if (!pos) return;
      if (pos.left != null) { chatBtn.style.left = pos.left + 'px'; chatBtn.style.right = 'auto'; }
      if (pos.top != null) { chatBtn.style.top = pos.top + 'px'; chatBtn.style.bottom = 'auto'; }
      if (pos.right != null) { chatBtn.style.right = pos.right + 'px'; chatBtn.style.left = 'auto'; }
      if (pos.bottom != null) { chatBtn.style.bottom = pos.bottom + 'px'; chatBtn.style.top = 'auto'; }
    }
    try { const saved = JSON.parse(localStorage.getItem(KEY) || 'null'); applyPos(saved); } catch(e){}

    let dragging=false, moved=false, startX=0, startY=0, startLeft=0, startTop=0, greeted=false;
    chatBtn.addEventListener('mousedown', (e)=>{
      dragging = true; moved=false; startX=e.clientX; startY=e.clientY;
      const rect = chatBtn.getBoundingClientRect(); startLeft=rect.left; startTop=rect.top; document.body.style.userSelect='none';
    });
    document.addEventListener('mousemove', (e)=>{
      if (!dragging) return; const dx=e.clientX-startX, dy=e.clientY-startY; if (Math.abs(dx)>2||Math.abs(dy)>2) moved=true;
      const left = clamp(startLeft+dx, 10, window.innerWidth-10-chatBtn.offsetWidth);
      const top  = clamp(startTop +dy, 10, window.innerHeight-10-chatBtn.offsetHeight);
      chatBtn.style.left = left+'px'; chatBtn.style.top = top+'px'; chatBtn.style.right='auto'; chatBtn.style.bottom='auto';
      if (chatBox.style.display !== 'none') positionChatBox();
    });
    document.addEventListener('mouseup', ()=>{
      if (!dragging) return; dragging=false; document.body.style.userSelect='';
      const rect = chatBtn.getBoundingClientRect(); const pos = { left: Math.round(rect.left), top: Math.round(rect.top) };
      try { localStorage.setItem(KEY, JSON.stringify(pos)); } catch(e){}
    });

    function addMsg(text, from='bot'){
      const bubble = createEl('div', from==='bot'?'kb-msg kb-bot':'kb-msg kb-user'); bubble.textContent = text; body.appendChild(bubble); body.scrollTop = body.scrollHeight;
    }
    function sweeten(text){ const prefix='Sure — '; if (text && !/^sure|hi|hello|thanks/i.test(text)) return prefix+text; return text; }
    async function sendText(text){ if (!text) return; addMsg(text,'user'); try{ const res = await fetch('chat_endpoint.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({message:text})}); const data = await res.json(); addMsg(sweeten(data.reply||'Sorry, I did not understand that.')); }catch(e){ addMsg('Apologies — I ran into a connection issue. Please try again.'); } }
    function sendMessage(){ const text=input.value.trim(); if(!text) return; input.value=''; sendText(text); }
    sendBtn.addEventListener('click', sendMessage); input.addEventListener('keydown',(e)=>{ if(e.key==='Enter') sendMessage(); });

    // Toggle popup on icon click
    function toggleChat(){ if (moved){ moved=false; return; } const opening = chatBox.style.display==='none'; if (opening){ chatBox.style.display='block'; positionChatBox(); chatBtn.classList.add('active'); if(!greeted){ addMsg("Hi! I'm here to help. Ask about delivery, payments, or your orders."); greeted=true; } input.focus(); } else { chatBox.style.display='none'; chatBtn.classList.remove('active'); } }
    chatBtn.addEventListener('click', toggleChat);
    header.querySelector('.kb-close').addEventListener('click', toggleChat);
  });
})();
