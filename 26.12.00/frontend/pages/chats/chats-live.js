"use strict";
(async()=>{
 const $=id=>document.getElementById(id),app=document.querySelector(".app"),list=$("chat-list"),messages=$("messages"),form=$("message-form"),input=$("message-input"),toast=$("toast");
 const base="../../../backend/api/",state={user:null,csrf:"",conversations:[],selected:null,filter:"all",busy:false,poll:null,syncing:false,loading:false,oldest:null,newest:null,hasOlder:false,rendered:new Set(),statusMembers:[],lastDeliveredAck:0,lastTypingAt:0,lastHeartbeatAt:0,pendingSend:null,replyTo:null};
 function status(msg){toast.textContent=msg;toast.classList.add("show");clearTimeout(status.t);status.t=setTimeout(()=>toast.classList.remove("show"),4500)}
 async function request(path,options={}){const r=await fetch(base+path,{credentials:"same-origin",headers:{"Accept":"application/json",...(options.body?{"Content-Type":"application/json"}:{})},...options});let d;try{d=await r.json()}catch(_){throw Error("API returned invalid JSON. Check PHP server.")}if(!r.ok||!d.ok)throw Error(d.message||"Request failed");return d}
 function initials(name){return name.trim().split(/\s+/).slice(0,2).map(s=>s[0]||"").join("").toUpperCase()}
 const appearanceThemes=["blue","green","purple","slate"],appearanceWallpapers=["dots","plain","grid","warm"];
 function applyChatAppearance(theme,wallpaper){
  const colors={blue:["#118aff","#174be9"],green:["#13a886","#08775f"],purple:["#8d61e9","#6338bb"],slate:["#62748b","#334155"]};
  const pair=colors[theme]||colors.blue;
  messages.style.setProperty("--chat-bubble-start",pair[0]);messages.style.setProperty("--chat-bubble-end",pair[1]);
  messages.dataset.wallpaper=appearanceWallpapers.includes(wallpaper)?wallpaper:"dots";
 }
 async function loadChatAppearance(id){
  applyChatAppearance("blue","dots");
  try{const d=await request("chat-appearance.php?conversation_id="+encodeURIComponent(id));if(state.selected===id)applyChatAppearance(d.theme,d.wallpaper)}
  catch(e){if(state.selected===id)status("Chat appearance unavailable: "+e.message)}
 }
 async function openChatAppearance(){
  const id=state.selected;if(!id){status("Select a chat first");return}
  let current;try{current=await request("chat-appearance.php?conversation_id="+encodeURIComponent(id))}catch(e){status(e.message);return}
  if(id!==state.selected)return;
  const old=document.getElementById("chat-appearance-dialog");if(old)old.remove();
  const dialog=document.createElement("dialog");dialog.id="chat-appearance-dialog";dialog.className="chat-appearance-dialog";
  const heading=document.createElement("h2");heading.textContent="Chat theme & wallpaper";
  const themeLabel=document.createElement("label");themeLabel.textContent="Theme";const theme=document.createElement("select");
  for(const value of appearanceThemes){const option=document.createElement("option");option.value=value;option.textContent=value[0].toUpperCase()+value.slice(1);theme.append(option)}theme.value=current.theme;
  const wallpaperLabel=document.createElement("label");wallpaperLabel.textContent="Wallpaper";const wallpaper=document.createElement("select");
  for(const value of appearanceWallpapers){const option=document.createElement("option");option.value=value;option.textContent=value[0].toUpperCase()+value.slice(1);wallpaper.append(option)}wallpaper.value=current.wallpaper;
  themeLabel.append(theme);wallpaperLabel.append(wallpaper);
  const actions=document.createElement("div");const cancel=document.createElement("button");cancel.type="button";cancel.textContent="Cancel";
  const save=document.createElement("button");save.type="button";save.textContent="Save";
  cancel.addEventListener("click",()=>dialog.close());
  save.addEventListener("click",async()=>{save.disabled=true;try{await request("chat-appearance.php",{method:"POST",body:JSON.stringify({conversation_id:id,theme:theme.value,wallpaper:wallpaper.value,csrf_token:state.csrf})});if(state.selected===id)applyChatAppearance(theme.value,wallpaper.value);status("Chat appearance saved");dialog.close()}catch(e){status(e.message)}finally{save.disabled=false}});
  dialog.addEventListener("close",()=>dialog.remove());actions.append(cancel,save);dialog.append(heading,themeLabel,wallpaperLabel,actions);document.body.append(dialog);dialog.showModal();
 }
 async function configureDisappearing(){
  const id=state.selected;if(!id){status("Select a chat first");return}
  try{
   const d=await request("disappearing-settings.php?conversation_id="+encodeURIComponent(id));
   if(id!==state.selected)return;
   const options={"0":"Off","86400":"24 hours","604800":"7 days","7776000":"90 days"};
   const dialog=document.createElement("dialog");dialog.className="chat-appearance-dialog";
   const heading=document.createElement("h2");heading.textContent="Disappearing messages";
   const description=document.createElement("p");description.textContent="New messages will expire after the selected time. Existing messages are unaffected.";
   const select=document.createElement("select");select.setAttribute("aria-label","Message expiration");
   for(const [value,label] of Object.entries(options)){const opt=document.createElement("option");opt.value=value;opt.textContent=label;select.append(opt)}
   select.value=String(d.duration_seconds);
   const save=document.createElement("button");save.textContent="Save";const cancel=document.createElement("button");cancel.textContent="Cancel";
   cancel.addEventListener("click",()=>dialog.close());
   save.addEventListener("click",async()=>{save.disabled=true;try{await request("disappearing-settings.php",{method:"POST",body:JSON.stringify({conversation_id:id,duration_seconds:Number(select.value),csrf_token:state.csrf})});status("Disappearing messages updated");dialog.close()}catch(e){status(e.message)}finally{save.disabled=false}});
   const actions=document.createElement("div");actions.append(cancel,save);dialog.append(heading,description,select,actions);dialog.addEventListener("close",()=>dialog.remove());document.body.append(dialog);dialog.showModal();
  }catch(e){status(e.message)}
 }
 function setConversation(c){if(state.selected&&state.selected!==c.id)sendTyping(false,state.selected);state.selected=c.id;loadChatAppearance(c.id);const oldPins=document.getElementById("mychatx-pinned-messages");if(oldPins)oldPins.remove();const oldFiles=document.getElementById("shared-files-panel");if(oldFiles)oldFiles.remove();state.loading=false;state.replyTo=null;renderReplyBar();$("head-name").textContent=c.title;$("detail-name").textContent=c.title;$("head-avatar").textContent=initials(c.title);$("detail-avatar").textContent=initials(c.title);app.classList.add("chat-open");state.oldest=null;state.newest=null;state.hasOlder=false;state.rendered=new Set();state.statusMembers=[];state.lastDeliveredAck=0;messages.replaceChildren();closeReactionPicker();const searchPanel=$("message-search-results");if(searchPanel)searchPanel.remove();drawList();loadMessages("initial")}
 const archivedFilter=document.createElement("button");archivedFilter.type="button";archivedFilter.className="filter";archivedFilter.dataset.filter="archived";archivedFilter.textContent="Archived";archivedFilter.setAttribute("aria-pressed","false");const existingFilter=document.querySelector(".filter");if(existingFilter&&existingFilter.parentNode)existingFilter.parentNode.append(archivedFilter);
 function drawList(){list.replaceChildren();const q=$("search").value.toLowerCase();const arr=state.conversations.filter(c=>(c.title+" "+(c.last_message||"")).toLowerCase().includes(q)&&(state.filter==="all"&&!Number(c.is_archived)||state.filter==="groups"&&!Number(c.is_archived)&&c.type==="group"||state.filter==="unread"&&!Number(c.is_archived)&&(Number(c.unread_count)>0||Number(c.is_marked_unread)>0)||state.filter==="archived"&&Number(c.is_archived)>0)).sort((a,b)=>Number(b.is_pinned)-Number(a.is_pinned));if(!arr.length){const p=document.createElement("p");p.textContent="No conversations found. Start a new chat from New Chat.";list.append(p)}
 for(const c of arr){const b=document.createElement("button");b.className="chat"+(c.id===state.selected?" active":"");b.setAttribute("aria-pressed",String(c.id===state.selected));const a=document.createElement("div");a.className="avatar";a.textContent=initials(c.title);const copy=document.createElement("div");copy.className="chat-copy";const title=document.createElement("strong");title.textContent=c.title;if(Number(c.is_pinned)){const pinBadge=document.createElement("span");pinBadge.textContent=" 📌";pinBadge.title="Pinned chat";title.append(pinBadge)}const prev=document.createElement("small");prev.textContent=c.last_message||"No messages yet";if(Number(c.is_muted)){const muted=document.createElement("span");muted.textContent=" 🔕";muted.title=c.muted_until?"Muted until "+c.muted_until+" UTC":"Muted until turned off";title.append(muted)}copy.append(title,prev);const side=document.createElement("div");side.className="chat-side";const time=document.createElement("time");time.textContent=c.last_message_at?c.last_message_at.slice(0,16):"";side.append(time);if(Number(c.unread_count)>0||Number(c.is_marked_unread)>0){const badge=document.createElement("span");badge.className="count";badge.textContent=Number(c.unread_count)>0?String(Math.min(99,Number(c.unread_count)))+(Number(c.unread_count)>99?"+":""):"●";side.append(badge)}const archive=document.createElement("button");archive.type="button";archive.textContent=Number(c.is_archived)?"↩":"📥";archive.title=Number(c.is_archived)?"Unarchive chat":"Archive chat";archive.setAttribute("aria-label",archive.title);archive.style.cssText="border:0;background:transparent;cursor:pointer;padding:5px";archive.addEventListener("click",e=>{e.stopPropagation();toggleArchive(c)});b.append(a,copy,side);b.addEventListener("click",()=>setConversation(c));const wrapper=document.createElement("div");wrapper.style.cssText="display:flex;align-items:center";b.style.flex="1";const mute=document.createElement("button");mute.type="button";mute.textContent=Number(c.is_muted)?"🔕":"🔔";mute.title=Number(c.is_muted)?"Change mute / unmute":"Mute notifications";mute.setAttribute("aria-label",mute.title);mute.style.cssText="border:0;background:transparent;cursor:pointer;padding:5px";mute.addEventListener("click",()=>toggleMute(c));const pin=document.createElement("button");pin.type="button";pin.textContent=Number(c.is_pinned)?"📌":"📍";pin.title=Number(c.is_pinned)?"Unpin chat":"Pin chat";pin.setAttribute("aria-label",pin.title);pin.style.cssText="border:0;background:transparent;cursor:pointer;padding:5px";pin.addEventListener("click",()=>toggleChatPin(c));const unread=document.createElement("button");unread.type="button";unread.textContent=Number(c.is_marked_unread)||Number(c.unread_count)?"✉":"✉";unread.title=Number(c.is_marked_unread)||Number(c.unread_count)?"Mark as read":"Mark as unread";unread.setAttribute("aria-label",unread.title);unread.style.cssText="border:0;background:transparent;cursor:pointer;padding:5px";unread.addEventListener("click",()=>toggleUnread(c));wrapper.append(b,unread,pin,mute,archive);list.append(wrapper)}}
 async function toggleUnread(c){
  const isUnread=Number(c.is_marked_unread)>0||Number(c.unread_count)>0;
  try{
   await request("chat-unread.php",{method:"POST",body:JSON.stringify({conversation_id:c.id,action:isUnread?"read":"unread",csrf_token:state.csrf})});
   await loadConversations();status(isUnread?"Chat marked as read":"Chat marked as unread");
  }catch(e){status("Read status failed: "+e.message)}
 }
 async function toggleChatPin(c){
  const pinned=Number(c.is_pinned)>0;
  try{
   await request("chat-pin.php",{method:"POST",body:JSON.stringify({conversation_id:c.id,action:pinned?"unpin":"pin",csrf_token:state.csrf})});
   c.is_pinned=pinned?0:1;drawList();status(pinned?"Chat unpinned":"Chat pinned");
  }catch(e){status("Pin failed: "+e.message)}
 }
 async function toggleMute(c){
  const options=["8h","1w","always","off"];
  const choice=window.prompt("Mute notifications: 8h, 1w, always, off",Number(c.is_muted)?"off":"8h");
  if(choice===null)return;
  const duration=choice.trim().toLowerCase();
  if(!options.includes(duration)){status("Choose 8h, 1w, always or off");return}
  try{
   await request("chat-mute.php",{method:"POST",body:JSON.stringify({conversation_id:c.id,duration,csrf_token:state.csrf})});
   await loadConversations();status(duration==="off"?"Chat unmuted":"Chat muted");
  }catch(e){status("Mute failed: "+e.message)}
 }
 async function toggleArchive(c){
  const archived=Number(c.is_archived)>0;
  try{
   await request("chat-archive.php",{method:"POST",body:JSON.stringify({conversation_id:c.id,action:archived?"unarchive":"archive",csrf_token:state.csrf})});
   c.is_archived=archived?0:1;drawList();status(archived?"Chat unarchived":"Chat archived");
  }catch(e){status("Archive failed: "+e.message)}
 }
 async function loadConversations(){const d=await request("conversations.php");state.conversations=d.conversations.map(c=>({...c,id:Number(c.id),title:c.title||"Conversation"}));drawList();if(state.selected&&!state.conversations.some(c=>c.id===state.selected)){state.selected=null;messages.replaceChildren()}}
 function receiptLabel(mid){const others=state.statusMembers.filter(x=>Number(x.user_id)!==state.user);if(!others.length)return "✓ Sent";if(others.every(x=>Number(x.last_read_message_id)>=mid))return "✓✓ Read";if(others.every(x=>Number(x.last_delivered_message_id)>=mid))return "✓✓ Delivered";return "✓ Sent"}
 function updateReceiptLabels(){messages.querySelectorAll("[data-sent-id]").forEach(t=>{const id=Number(t.dataset.sentId);t.textContent=receiptLabel(id);t.style.color=t.textContent.includes("Read")?"#1685f8":""})}
 async function refreshReceipts(){if(!state.selected)return;const id=state.selected;try{const d=await request("message-status.php?conversation_id="+encodeURIComponent(id));if(id!==state.selected)return;state.statusMembers=d.members;updateReceiptLabels()}catch(_e){}}
 async function acknowledgeDelivery(id,mid){if(!mid||!state.csrf||mid<=state.lastDeliveredAck)return;try{await request("delivery-receipts.php?conversation_id="+encodeURIComponent(id),{method:"POST",body:JSON.stringify({message_id:mid,csrf_token:state.csrf})});if(id===state.selected)state.lastDeliveredAck=Math.max(state.lastDeliveredAck,mid)}catch(_e){}}
 function renderReplyBar(){
  let bar=$("reply-preview");
  if(!state.replyTo){if(bar)bar.remove();return}
  if(!bar){bar=document.createElement("div");bar.id="reply-preview";bar.style.cssText="padding:8px 14px;background:#eef5ff;color:#234;border-left:3px solid #1685f8;display:flex;align-items:center;gap:12px";form.parentNode.insertBefore(bar,form)}
  bar.replaceChildren();const label=document.createElement("span");label.style.flex="1";label.textContent="Reply to #"+state.replyTo.id+": "+state.replyTo.body.slice(0,100);
  const cancel=document.createElement("button");cancel.type="button";cancel.textContent="✕";cancel.setAttribute("aria-label","Cancel reply");cancel.addEventListener("click",()=>{state.replyTo=null;renderReplyBar()});bar.append(label,cancel);
 }
 function closeReactionPicker(){
  const open=document.getElementById("mychatx-reaction-picker");if(open)open.remove();
 }
 function openReactionPicker(bubbleNode,messageId,trigger){
  const existing=document.getElementById("mychatx-reaction-picker");
  if(existing){const same=existing.dataset.messageId===String(messageId);existing.remove();if(same)return}
  const panel=document.createElement("div");panel.id="mychatx-reaction-picker";panel.dataset.messageId=String(messageId);
  panel.setAttribute("role","group");panel.setAttribute("aria-label","Choose a message reaction");
  panel.style.cssText="display:flex;gap:5px;align-items:center;flex-wrap:wrap;padding:7px;border:1px solid #cddbf0;border-radius:18px;background:#fff;box-shadow:0 5px 18px rgba(0,0,0,.15);margin:6px 0;max-width:260px";
  for(const emoji of ["👍","❤️","😂","😮","😢","🙏"]){
   const option=document.createElement("button");option.type="button";option.textContent=emoji;option.title="React "+emoji;option.setAttribute("aria-label","React "+emoji);
   option.style.cssText="font-size:20px;border:0;background:transparent;cursor:pointer;padding:4px";
   option.addEventListener("click",()=>{closeReactionPicker();setReaction(messageId,emoji)});panel.append(option)
  }
  const remove=document.createElement("button");remove.type="button";remove.textContent="Remove";remove.title="Remove my reaction";
  remove.style.cssText="border:0;background:#edf3fc;border-radius:12px;padding:5px 8px;cursor:pointer";
  remove.addEventListener("click",()=>{closeReactionPicker();setReaction(messageId,"")});panel.append(remove);
  bubbleNode.insertBefore(panel,trigger.nextSibling);
  const first=panel.querySelector("button");if(first)first.focus();
 }
 document.addEventListener("pointerdown",e=>{const panel=document.getElementById("mychatx-reaction-picker");if(panel&&!panel.contains(e.target)&&!e.target.closest('[aria-label="React to message"]'))closeReactionPicker()});
 document.addEventListener("keydown",e=>{if(e.key==="Escape")closeReactionPicker()});
 async function refreshReactions(conversationId){
  if(!conversationId||conversationId!==state.selected)return;
  const ids=[...messages.querySelectorAll("[data-message-id]")].slice(-100).map(n=>Number(n.dataset.messageId)).filter(n=>Number.isSafeInteger(n)&&n>0);
  if(!ids.length)return;
  try{
   const data=await request("message-reactions.php?conversation_id="+encodeURIComponent(conversationId)+"&ids="+encodeURIComponent(ids.join(",")));
   if(conversationId!==state.selected)return;
   const groups=new Map();
   for(const reaction of data.reactions){const id=Number(reaction.message_id);if(!groups.has(id))groups.set(id,[]);groups.get(id).push(reaction)}
   for(const id of ids){
    const node=messages.querySelector('[data-message-id="'+id+'"]');if(!node)continue;
    let bar=node.querySelector(".reaction-summary");if(!bar){bar=document.createElement("div");bar.className="reaction-summary";bar.style.cssText="display:flex;gap:4px;flex-wrap:wrap;margin-top:5px";node.append(bar)}
    const signature=JSON.stringify(groups.get(id)||[]);if(bar.dataset.signature===signature)continue;bar.dataset.signature=signature;bar.replaceChildren();
    for(const item of groups.get(id)||[]){
     const chip=document.createElement("button");chip.type="button";chip.textContent=item.emoji+" "+item.total;chip.title=Number(item.mine)?"Remove your reaction":"React with "+item.emoji;
     chip.style.cssText="border-radius:14px;padding:2px 7px;cursor:pointer;"+(Number(item.mine)?"background:#cce5ff;":"");
     chip.addEventListener("click",()=>setReaction(id,Number(item.mine)?"":item.emoji));bar.append(chip)
    }
   }
  }catch(_e){/* Reaction API may not be migrated yet. */}
 }
 async function setReaction(messageId,emoji){
  try{
   await request("message-reactions.php",{method:"POST",body:JSON.stringify({message_id:messageId,emoji,csrf_token:state.csrf})});
   await refreshReactions(state.selected);
  }catch(e){status("Reaction failed: "+e.message)}
 }
 async function refreshPinnedMessages(conversationId){
  if(!conversationId||conversationId!==state.selected)return;
  try{
   const data=await request("pinned-messages.php?conversation_id="+encodeURIComponent(conversationId));
   if(conversationId!==state.selected)return;
   let panel=document.getElementById("mychatx-pinned-messages");
   if(!data.pins.length){if(panel)panel.remove();return}
   if(!panel){panel=document.createElement("section");panel.id="mychatx-pinned-messages";panel.setAttribute("aria-label","Pinned messages");panel.style.cssText="padding:8px 12px;background:#eaf3ff;border-bottom:1px solid #b6d3f8;display:flex;flex-wrap:wrap;gap:8px";messages.parentNode.insertBefore(panel,messages)}
   panel.replaceChildren();
   for(const pin of data.pins){
    const button=document.createElement("button");button.type="button";button.textContent="📌 "+String(pin.body).slice(0,75);button.title="Jump to pinned message #"+pin.message_id;
    button.style.cssText="border:1px solid #b6d3f8;border-radius:9px;padding:5px 8px;background:#fff;cursor:pointer;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap";
    button.addEventListener("click",()=>jumpToMessage(conversationId,Number(pin.message_id)));panel.append(button)
   }
  }catch(_e){/* Pins unavailable until migration 013 is applied. */}
 }
 function bubble(m){const div=document.createElement("div");div.className="bubble "+(Number(m.sender_id)===state.user?"out":"in");div.textContent=m.deleted_for_everyone_at?"This message was deleted":m.body;div.dataset.messageId=String(m.id);if(!m.deleted_for_everyone_at&&m.reply_to_message_id){const quote=document.createElement("small");quote.style.cssText="display:block;opacity:.7;border-left:2px solid currentColor;padding-left:6px";quote.textContent="↪ Reply to #"+m.reply_to_message_id;div.prepend(quote)}if(!m.deleted_for_everyone_at){const actionButtons=[];const replyButton=document.createElement("button");replyButton.type="button";replyButton.textContent="↩";replyButton.title="Reply to message";replyButton.setAttribute("aria-label","Reply to message");replyButton.style.cssText="margin-left:8px;cursor:pointer";replyButton.addEventListener("click",()=>{state.replyTo={id:Number(m.id),body:m.body};renderReplyBar();input.focus()});div.append(replyButton);actionButtons.push(replyButton);const react=document.createElement("button");react.type="button";react.textContent="☺";react.title="React to message";react.setAttribute("aria-label","React to message");react.addEventListener("click",()=>openReactionPicker(div,Number(m.id),react));div.append(react);actionButtons.push(react);
 if(Number(m.sender_id)===state.user){
  const edit=document.createElement("button");edit.type="button";edit.textContent="✎";edit.title="Edit message (15 minutes)";edit.setAttribute("aria-label","Edit message");edit.addEventListener("click",async()=>{
   const body=window.prompt("Edit your message:",m.body);if(body===null||body.trim()===m.body)return;
   try{await request("message-actions.php",{method:"POST",body:JSON.stringify({action:"edit",message_id:Number(m.id),body,csrf_token:state.csrf})});m.body=body.trim();const first=div.firstChild;if(first&&first.nodeType===Node.TEXT_NODE)first.textContent=m.body;else {const textNode=[...div.childNodes].find(x=>x.nodeType===Node.TEXT_NODE);if(textNode)textNode.textContent=m.body}status("Message edited")}catch(e){status(e.message)}
  });div.append(edit);actionButtons.push(edit);
 }
 const star=document.createElement("button");star.type="button";star.textContent=Number(m.is_starred)?"★":"☆";star.title="Toggle star";star.setAttribute("aria-label","Toggle star");star.addEventListener("click",async()=>{const next=!Number(m.is_starred);star.disabled=true;try{await request("message-actions.php",{method:"POST",body:JSON.stringify({action:next?"star":"unstar",message_id:Number(m.id),csrf_token:state.csrf})});m.is_starred=next?1:0;star.textContent=next?"★":"☆";status(next?"Message starred":"Message unstarred")}catch(e){status(e.message)}finally{star.disabled=false}});div.append(star);actionButtons.push(star);
 const pin=document.createElement("button");pin.type="button";pin.textContent="📌";pin.title="Pin or unpin message";pin.setAttribute("aria-label","Pin or unpin message");
 pin.addEventListener("click",async()=>{
  const conversationId=state.selected;
  try{
   const data=await request("pinned-messages.php?conversation_id="+encodeURIComponent(conversationId));
   const isPinned=data.pins.some(p=>Number(p.message_id)===Number(m.id));
   await request("pinned-messages.php",{method:"POST",body:JSON.stringify({action:isPinned?"unpin":"pin",message_id:Number(m.id),csrf_token:state.csrf})});
   status(isPinned?"Message unpinned":"Message pinned");await refreshPinnedMessages(conversationId);
  }catch(e){status("Pin failed: "+e.message)}
 });div.append(pin);actionButtons.push(pin);
 const permalink=document.createElement("button");permalink.type="button";permalink.textContent="🔗";permalink.title="Copy link to message";permalink.setAttribute("aria-label","Copy message link");permalink.addEventListener("click",async()=>{const url=new URL(location.href);url.searchParams.set("conversation_id",String(state.selected));url.searchParams.set("message_id",String(m.id));try{await navigator.clipboard.writeText(url.toString());status("Message link copied")}catch(_){status("Clipboard unavailable")}});div.append(permalink);actionButtons.push(permalink);
 const forward=document.createElement("button");forward.type="button";forward.textContent="➦";forward.title="Forward message";forward.setAttribute("aria-label","Forward message");forward.addEventListener("click",async()=>{
  const choices=state.conversations.filter(c=>c.id!==state.selected);
  if(!choices.length){status("No other conversation available");return}
  const answer=window.prompt("Forward to conversation ID:\n"+choices.slice(0,20).map(c=>c.id+" — "+c.title).join("\n"));
  if(answer===null)return;
  const target=Number(answer.trim());if(!Number.isSafeInteger(target)||!choices.some(c=>c.id===target)){status("Select a valid conversation ID");return}
  if(!window.crypto||typeof crypto.randomUUID!=="function"){status("HTTPS or localhost required");return}
  const key=crypto.randomUUID();
  try{await request("forward-message.php",{method:"POST",body:JSON.stringify({message_id:Number(m.id),target_conversation_id:target,client_message_id:key,csrf_token:state.csrf})});status("Message forwarded");await loadConversations()}catch(e){status("Forward failed: "+e.message)}
 });div.append(forward);actionButtons.push(forward);
 const remove=document.createElement("button");remove.type="button";remove.textContent="🗑";remove.title="Delete message";remove.setAttribute("aria-label","Delete message");remove.addEventListener("click",async()=>{const everyone=Number(m.sender_id)===state.user&&window.confirm("OK: Delete for everyone (within 60 minutes). Cancel: Delete for me.");const scope=everyone?"everyone":"me";if(!window.confirm("Confirm delete "+scope+"?"))return;try{await request("delete-message.php",{method:"POST",body:JSON.stringify({message_id:Number(m.id),scope,csrf_token:state.csrf})});if(scope==="me"){div.remove();state.rendered.delete(String(m.id))}else{m.deleted_for_everyone_at=new Date().toISOString();div.replaceChildren();div.textContent="This message was deleted"}status("Message deleted")}catch(e){status(e.message)}});div.append(remove);actionButtons.push(remove);
 }
 if(actionButtons.length){
  const menu=document.createElement("div");menu.className="message-action-menu";menu.hidden=true;
  menu.style.cssText="display:none;flex-wrap:wrap;gap:5px;padding:6px;margin:5px 0;border:1px solid #d8e3f3;border-radius:10px;background:#f7faff";
  for(const button of actionButtons){button.style.cssText="padding:5px 8px;border:1px solid #d8e3f3;border-radius:7px;background:#fff;cursor:pointer";menu.append(button)}
  const toggle=document.createElement("button");toggle.type="button";toggle.textContent="⋯";toggle.title="Message actions";toggle.setAttribute("aria-label","Message actions");toggle.setAttribute("aria-expanded","false");
  toggle.addEventListener("click",()=>{const open=menu.hidden;messages.querySelectorAll(".message-action-menu").forEach(other=>{other.hidden=true;other.style.display="none";const t=other.parentElement.querySelector('[aria-label="Message actions"]');if(t)t.setAttribute("aria-expanded","false")});menu.hidden=!open;menu.style.display=open?"flex":"none";toggle.setAttribute("aria-expanded",String(open))});
  menu.addEventListener("click",e=>{if(e.target.closest("button")){menu.hidden=true;menu.style.display="none";toggle.setAttribute("aria-expanded","false")}});
  div.append(toggle,menu);
 }
 const t=document.createElement("time");t.textContent=(m.created_at||"")+(m.edited_at?" · edited":"");div.append(t);if(Number(m.sender_id)===state.user){const receipt=document.createElement("small");receipt.dataset.sentId=String(m.id);receipt.textContent=receiptLabel(Number(m.id));receipt.style.marginLeft="8px";div.append(receipt)}return div}
 async function syncVisibleMessages(){
  if(!state.selected||state.loading||document.hidden)return;
  const conversationId=state.selected;
  const nodes=[...messages.querySelectorAll("[data-message-id]")].slice(-100);
  const ids=nodes.map(n=>Number(n.dataset.messageId)).filter(n=>Number.isSafeInteger(n)&&n>0);
  if(!ids.length)return;
  try{
   const data=await request("message-sync.php?conversation_id="+encodeURIComponent(conversationId)+"&ids="+encodeURIComponent(ids.join(",")));
   if(conversationId!==state.selected||state.loading)return;
   const current=new Map(data.messages.map(m=>[Number(m.id),m]));
   for(const node of nodes){
    if(!node.isConnected)continue;
    const id=Number(node.dataset.messageId),fresh=current.get(id);
    if(!fresh){node.remove();state.rendered.delete(String(id));continue}
    const old=node.dataset.syncSignature;
    const signature=JSON.stringify([fresh.body,fresh.edited_at,fresh.deleted_for_everyone_at,Number(fresh.is_starred)]);
    if(old!==signature){const replacement=bubble(fresh);replacement.dataset.syncSignature=signature;node.replaceWith(replacement)}
   }
   hydrateVoiceBubbles(conversationId);hydrateVideoBubbles(conversationId);refreshReactions(conversationId);refreshPinnedMessages(conversationId);
  }catch(_error){/* Polling fallback: retain rendered messages if sync unavailable. */}
 }
 async function loadMessages(mode="new"){
  if(!state.selected||state.loading)return;state.loading=true;
  const id=state.selected;let path="messages.php?conversation_id="+encodeURIComponent(id);
  if(mode==="older"&&state.oldest!==null)path+="&before_id="+encodeURIComponent(state.oldest);
  if(mode==="new"&&state.newest!==null)path+="&after_id="+encodeURIComponent(state.newest);
  const previousHeight=messages.scrollHeight,previousTop=messages.scrollTop,atBottom=previousHeight-previousTop-messages.clientHeight<120;
  try{
   const d=await request(path);if(id!==state.selected)return;
   if(mode==="initial")messages.replaceChildren();
   const fragment=document.createDocumentFragment();let inserted=0;
   for(const m of d.messages){const key=String(m.id);if(state.rendered.has(key))continue;state.rendered.add(key);{const node=bubble(m);node.dataset.syncSignature=JSON.stringify([m.body,m.edited_at,m.deleted_for_everyone_at,Number(m.is_starred)]);fragment.append(node)}inserted++;const mid=Number(m.id);state.oldest=state.oldest===null?mid:Math.min(state.oldest,mid);state.newest=state.newest===null?mid:Math.max(state.newest,mid)}
   if(mode==="older"){messages.prepend(fragment);messages.scrollTop=previousTop+(messages.scrollHeight-previousHeight);state.hasOlder=d.has_more}
   else {messages.append(fragment);if(mode==="initial"){state.hasOlder=d.has_more;messages.scrollTop=messages.scrollHeight}else if(atBottom&&inserted)messages.scrollTop=messages.scrollHeight}
   if(mode==="initial"&&!d.messages.length){const p=document.createElement("p");p.className="empty-chat";p.textContent="No messages yet. Send the first message.";messages.append(p)}
   if(inserted){const empty=messages.querySelector(".empty-chat");if(empty)empty.remove()}
   if(d.messages.length&&document.visibilityState==="visible"){const last=Number(d.messages[d.messages.length-1].id);acknowledgeDelivery(id,last);if(mode!=="older"&&app.classList.contains("chat-open"))markRead(id,last)}if(mode==="initial"||inserted){refreshReceipts();hydrateVoiceBubbles(id);hydrateVideoBubbles(id);refreshReactions(id);refreshPinnedMessages(id)}
  }catch(e){status(e.message)}finally{state.loading=false}
 }
 messages.addEventListener("scroll",()=>{if(messages.scrollTop<60&&state.hasOlder&&!state.loading)loadMessages("older")});
 async function send(e){
  e.preventDefault();if(state.busy||!state.selected){status("Select a conversation first");return}
  const body=input.value.trim();if(!body)return;
  if(!window.crypto||typeof crypto.randomUUID!=="function"){status("Secure browser context required to send messages");return}
  const conversationId=state.selected;
  const replyId=state.replyTo?state.replyTo.id:null;
  const pending=state.pendingSend&&state.pendingSend.conversationId===conversationId&&state.pendingSend.body===body&&state.pendingSend.replyId===replyId
   ?state.pendingSend:{conversationId,body,replyId,key:crypto.randomUUID()};
  state.pendingSend=pending;state.busy=true;form.querySelector('[type="submit"]').disabled=true;
  try{
   await request("messages.php?conversation_id="+encodeURIComponent(conversationId),{method:"POST",body:JSON.stringify({body,reply_to_message_id:pending.replyId,client_message_id:pending.key,csrf_token:state.csrf})});
   if(state.pendingSend===pending)state.pendingSend=null;
   if(state.selected===conversationId&&state.replyTo&&state.replyTo.id===replyId){state.replyTo=null;renderReplyBar()}
   if(state.selected===conversationId&&input.value.trim()===body)input.value="";
   sendTyping(false,conversationId);await Promise.all([loadMessages("new"),loadConversations()]);
  }catch(e){status(e.message+" — Retry the same message to avoid duplicates")}
  finally{state.busy=false;form.querySelector('[type="submit"]').disabled=false}
 }
 async function markRead(id,messageId){if(!state.csrf||!id||!messageId)return;try{await request("read-receipts.php?conversation_id="+encodeURIComponent(id),{method:"POST",body:JSON.stringify({message_id:messageId,csrf_token:state.csrf})});const c=state.conversations.find(x=>x.id===id);if(c){c.unread_count=0;drawList()}}catch(_e){}}
 async function sendTyping(typing,id=state.selected){if(!id||!state.csrf)return;try{await request("typing.php?conversation_id="+encodeURIComponent(id),{method:"POST",body:JSON.stringify({typing,csrf_token:state.csrf})})}catch(_e){}}
 async function updateActivity(){
  if(document.hidden||!state.csrf)return;
  const now=Date.now();
  if(now-state.lastHeartbeatAt>25000){state.lastHeartbeatAt=now;try{await request("presence.php",{method:"POST",body:JSON.stringify({csrf_token:state.csrf})})}catch(_e){}}
  if(!state.selected)return;
  const id=state.selected;
  try{
   const [p,t]=await Promise.all([request("presence.php?conversation_id="+encodeURIComponent(id)),request("typing.php?conversation_id="+encodeURIComponent(id))]);
   if(id!==state.selected)return;
   const label=document.getElementById("contact-activity");if(!label)return;
   const names=t.typing_users||[];
   if(names.length)label.textContent=names.slice(0,2).join(", ")+" typing…";
   else{const online=p.participants.filter(u=>Number(u.is_online)===1).length;label.textContent=online?online+" participant(s) online":"Offline / last seen unavailable";}
  }catch(_e){const label=document.getElementById("contact-activity");if(label)label.textContent="Presence unavailable"}
 }
 input.addEventListener("input",()=>{if(!state.selected||!input.value.trim())return;const now=Date.now();if(now-state.lastTypingAt>3500){state.lastTypingAt=now;sendTyping(true)}});
 input.addEventListener("blur",()=>sendTyping(false));
 document.addEventListener("visibilitychange",()=>{if(document.hidden)sendTyping(false);else {updateActivity();if(state.selected&&state.newest){acknowledgeDelivery(state.selected,state.newest);markRead(state.selected,state.newest)}}});
 async function startRealtime(){
  const endpoint=window.MYCHATX_WS_URL;
  if(typeof endpoint!=="string")return;
  let url;
  try{url=new URL(endpoint);if(url.pathname!=="/ws"||url.search||url.hash)return;
   const local=["localhost","127.0.0.1"].includes(location.hostname);
   if(url.protocol!=="wss:"&&!(local&&url.protocol==="ws:"&&["localhost","127.0.0.1"].includes(url.hostname)))return;
  }catch(_){return}
  let socket=null,retry=null,stopped=false,attempt=0,connecting=false;
  function schedule(){if(stopped||retry!==null||document.hidden)return;const delay=Math.min(30000,1000*Math.pow(2,Math.min(attempt++,5)));retry=setTimeout(()=>{retry=null;connect()},delay)}
  async function connect(){
   if(stopped||document.hidden||connecting||socket&&socket.readyState<2)return;
   connecting=true;
   try{
    const d=await request("ws-ticket.php",{method:"POST",body:JSON.stringify({csrf_token:state.csrf})});
    if(stopped||document.hidden)return;
    const target=new URL(url.toString());target.searchParams.set("ticket",d.ticket);
    const ws=new WebSocket(target.toString());socket=ws;
    ws.addEventListener("open",()=>{attempt=0});
    ws.addEventListener("message",async e=>{
     let event;try{event=JSON.parse(e.data)}catch(_){return}
     if(event.type!=="conversations_changed"||!Array.isArray(event.conversation_ids))return;
     try{await loadConversations();if(state.selected&&event.conversation_ids.includes(state.selected)){await loadMessages("new");await syncVisibleMessages();await refreshReactions(state.selected);await refreshPinnedMessages(state.selected);await refreshReceipts()}}catch(_){}
    });
    ws.addEventListener("close",()=>{if(socket===ws)socket=null;schedule()});
    ws.addEventListener("error",()=>ws.close());
   }catch(_){schedule()}finally{connecting=false}
  }
  document.addEventListener("visibilitychange",()=>{if(document.hidden){if(retry!==null){clearTimeout(retry);retry=null}if(socket)socket.close()}else connect()});
  window.addEventListener("pagehide",()=>{stopped=true;if(retry!==null)clearTimeout(retry);if(socket)socket.close()},{once:true});
  connect();
 }
 async function searchInChat(){
  if(!state.selected){status("Open a conversation first");return}
  const id=state.selected;
  const query=window.prompt("Search text in this conversation (2–120 characters):");
  if(query===null)return;
  if(query.trim().length<2||new TextEncoder().encode(query.trim()).length>120){status("Enter 2–120 bytes of search text");return}
  try{
   const d=await request("search-messages.php?conversation_id="+encodeURIComponent(id)+"&q="+encodeURIComponent(query.trim()));
   if(id!==state.selected)return;
   let panel=$("message-search-results");
   if(!panel){panel=document.createElement("section");panel.id="message-search-results";panel.setAttribute("aria-label","Message search results");panel.style.cssText="position:absolute;z-index:30;inset:70px 12px auto 12px;max-height:65vh;overflow:auto;background:var(--surface,#fff);color:var(--text,#222);border:1px solid #d5dce8;border-radius:12px;padding:14px;box-shadow:0 10px 40px #0002";$("conversation").append(panel)}
   panel.replaceChildren();
   const head=document.createElement("div");head.style.cssText="display:flex;justify-content:space-between;align-items:center;gap:10px";
   const title=document.createElement("strong");title.textContent=d.results.length+" result(s) for “"+query.trim()+"”";
   const close=document.createElement("button");close.textContent="Close";close.type="button";close.addEventListener("click",()=>panel.remove());head.append(title,close);panel.append(head);
   for(const result of d.results){
    const item=document.createElement("button");item.type="button";item.style.cssText="display:block;width:100%;text-align:left;padding:10px;border:0;border-bottom:1px solid #ddd;background:transparent;color:inherit;cursor:pointer";
    const preview=document.createElement("span");preview.textContent=result.body.length>220?result.body.slice(0,220)+"…":result.body;
    const when=document.createElement("small");when.style.cssText="display:block;opacity:.65;margin-top:4px";when.textContent=result.created_at||"";
    item.append(preview,when);item.addEventListener("click",()=>{panel.remove();const found=messages.querySelector('[data-message-id="'+result.id+'"]');if(found){found.scrollIntoView({block:"center",behavior:"smooth"});found.style.outline="2px solid #1685f8";setTimeout(()=>found.style.outline="",2500)}else jumpToMessage(id,Number(result.id))});panel.append(item);
   }
  }catch(e){status(e.message)}
 }
 async function jumpToMessage(conversationId,messageId){
  if(!Number.isSafeInteger(messageId)||messageId<1)return;
  if(state.selected!==conversationId){status("Open the linked conversation first");return}
  try{
   const data=await request("message-context.php?conversation_id="+encodeURIComponent(conversationId)+"&message_id="+encodeURIComponent(messageId));
   if(state.selected!==conversationId)return;
   const found=data.messages.some(m=>Number(m.id)===messageId);
   if(!found){status("Message not available");return}
   messages.replaceChildren();state.rendered=new Set();state.oldest=null;state.newest=null;
   for(const m of data.messages){state.rendered.add(String(m.id));{const node=bubble(m);node.dataset.syncSignature=JSON.stringify([m.body,m.edited_at,m.deleted_for_everyone_at,Number(m.is_starred)]);messages.append(node)}const id=Number(m.id);state.oldest=state.oldest===null?id:Math.min(state.oldest,id);state.newest=state.newest===null?id:Math.max(state.newest,id)}
   state.hasOlder=state.oldest>1;
   const node=messages.querySelector('[data-message-id="'+messageId+'"]');
   if(node){node.scrollIntoView({block:"center"});node.style.outline="2px solid #1685f8";setTimeout(()=>{if(node.isConnected)node.style.outline=""},2500)}
  }catch(e){status(e.message)}
 }

 async function showSharedFiles(){
  if(!state.selected){status("Select a conversation first");return}
  const conversationId=state.selected;
  let panel=document.getElementById("shared-files-panel");
  if(panel){panel.remove();return}
  try{
   const data=await request("list-attachments.php?conversation_id="+encodeURIComponent(conversationId));
   if(state.selected!==conversationId)return;
   panel=document.createElement("section");panel.id="shared-files-panel";
   panel.style.cssText="padding:12px;background:#eef5ff;max-height:240px;overflow-y:auto";
   const heading=document.createElement("strong");heading.textContent="Shared files";
   const close=document.createElement("button");close.type="button";close.textContent="Close";close.addEventListener("click",()=>panel.remove());
   panel.append(heading,close);
   if(!data.attachments.length){const empty=document.createElement("p");empty.textContent="No files shared yet";panel.append(empty)}
   for(const item of data.attachments){
    const row=document.createElement("p"),link=document.createElement("a");
    link.textContent=item.original_name+" ("+Math.ceil(Number(item.byte_size)/1024)+" KB)";
    link.href=base+"download-attachment.php?attachment_id="+encodeURIComponent(item.attachment_id);
    row.append(link);if(["audio/webm","audio/ogg","application/ogg","audio/mp4","audio/x-m4a"].includes(item.mime_type)||(item.mime_type==="video/webm"&&item.original_name.startsWith("voice-"))){const play=document.createElement("button");play.type="button";play.textContent="Play voice";play.addEventListener("click",async()=>{play.disabled=true;try{const response=await fetch(link.href,{credentials:"same-origin"});if(!response.ok)throw Error("Audio unavailable");const blob=await response.blob();const url=URL.createObjectURL(blob);const audio=document.createElement("audio");audio.controls=true;audio.src=url;audio.onended=()=>{URL.revokeObjectURL(url)};row.append(audio);play.remove()}catch(e){play.disabled=false;status(e.message)}});row.append(play)}if(["image/jpeg","image/png","image/webp"].includes(item.mime_type))renderImagePreview(item,row);panel.append(row);
   }
   messages.parentNode.insertBefore(panel,messages);
  }catch(e){status("Unable to load files: "+e.message)}
 }
 async function renderImagePreview(item,container){
  const url=base+"download-attachment.php?attachment_id="+encodeURIComponent(item.attachment_id);
  const preview=document.createElement("button");preview.type="button";preview.textContent="Preview image";preview.style.cssText="display:block;margin-top:6px;border:0;background:transparent;color:#1768c1;cursor:pointer";
  container.append(preview);
  preview.addEventListener("click",async()=>{
   preview.disabled=true;
   try{
    const response=await fetch(url,{credentials:"same-origin",headers:{"Accept":"image/*"}});
    if(!response.ok)throw Error("Download unavailable");
    const blob=await response.blob();
    if(!["image/jpeg","image/png","image/webp"].includes(blob.type)||blob.size>10485760)throw Error("Unsupported image");
    const objectUrl=URL.createObjectURL(blob);
    const overlay=document.createElement("div");overlay.setAttribute("role","dialog");overlay.setAttribute("aria-label","Image preview");
    overlay.style.cssText="position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.9);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;padding:20px";
    const close=document.createElement("button");close.type="button";close.textContent="Close preview";close.style.cssText="padding:10px;border-radius:8px";
    const image=document.createElement("img");image.src=objectUrl;image.alt=item.original_name;image.style.cssText="max-width:95%;max-height:75vh;object-fit:contain";
    const dismiss=()=>{overlay.remove();URL.revokeObjectURL(objectUrl);preview.disabled=false};
    close.addEventListener("click",dismiss);overlay.addEventListener("click",e=>{if(e.target===overlay)dismiss()});
    overlay.append(close,image);document.body.append(overlay);close.focus();
   }catch(e){preview.disabled=false;status("Preview unavailable: "+e.message)}
  });
 }
 function chooseAttachment(){
  if(!state.selected){status("Select a conversation first");return}
  const picker=document.createElement("input");picker.type="file";
  picker.accept="image/jpeg,image/png,image/webp,application/pdf,text/plain,video/mp4,video/webm";
  picker.addEventListener("change",async()=>{
   const file=picker.files&&picker.files[0];if(!file)return;
   if(file.size<1||file.size>10485760){status("File must be between 1 byte and 10 MB");return}
   const conversationId=state.selected;
   const data=new FormData();data.append("conversation_id",String(conversationId));data.append("csrf_token",state.csrf);data.append("file",file);
   const button=$("attach");button.disabled=true;
   try{
    const response=await fetch(base+"upload-attachment.php",{method:"POST",credentials:"same-origin",body:data,headers:{"Accept":"application/json"}});
    const result=await response.json();if(!response.ok||!result.ok)throw Error(result.message||"Upload failed");
    status("File uploaded: "+file.name);
    if(state.selected===conversationId)await loadMessages("new");
    await loadConversations();
   }catch(e){status("Upload failed: "+e.message)}
   finally{button.disabled=false}
  });picker.click();
 }
 let voiceRecorder=null,voiceStream=null,voiceChunks=[],voiceTimeout=null,voiceConversation=null;
 function stopVoiceTracks(){if(voiceStream){voiceStream.getTracks().forEach(t=>t.stop());voiceStream=null}if(voiceTimeout){clearTimeout(voiceTimeout);voiceTimeout=null}}
 async function recordVoice(){
  if(voiceRecorder&&voiceRecorder.state==="recording"){voiceRecorder.stop();return}
  if(!state.selected){status("Select a conversation first");return}
  if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia||typeof MediaRecorder==="undefined"){status("Voice recording requires HTTPS or localhost and a supported browser");return}
  const supported=["audio/webm;codecs=opus","audio/webm","audio/ogg;codecs=opus","audio/mp4"].find(t=>MediaRecorder.isTypeSupported(t));
  if(!supported){status("Browser voice recording format unsupported");return}
  const button=document.getElementById("voice-record");button.disabled=true;
  try{
   voiceStream=await navigator.mediaDevices.getUserMedia({audio:true});
   voiceChunks=[];voiceConversation=state.selected;
   voiceRecorder=new MediaRecorder(voiceStream,{mimeType:supported});
   voiceRecorder.ondataavailable=e=>{if(e.data.size)voiceChunks.push(e.data)};
   voiceRecorder.onerror=()=>{stopVoiceTracks();button.textContent="🎙";status("Voice recording failed")};
   voiceRecorder.onstop=async()=>{
    stopVoiceTracks();button.textContent="🎙";button.disabled=false;
    const blob=new Blob(voiceChunks,{type:supported.split(";")[0]});voiceChunks=[];
    if(blob.size===0){status("Empty recording");return}
    if(blob.size>5242880){status("Voice note exceeds 5 MB");return}
    if(!window.confirm("Send this voice recording? Cancel to discard.")){status("Voice recording discarded");return}
    const ext=blob.type==="audio/mp4"?"m4a":blob.type.includes("ogg")?"ogg":"webm";
    const formData=new FormData();formData.append("conversation_id",String(voiceConversation));formData.append("csrf_token",state.csrf);formData.append("file",blob,"voice-"+Date.now()+"."+ext);
    button.disabled=true;
    try{
     const response=await fetch(base+"upload-attachment.php",{method:"POST",credentials:"same-origin",body:formData});
     const result=await response.json();if(!response.ok||!result.ok)throw Error(result.message||"Upload failed");
     status("Voice message sent");if(state.selected===voiceConversation)await loadMessages("new");await loadConversations();
    }catch(e){status("Voice upload failed: "+e.message)}finally{button.disabled=false}
   };
   voiceRecorder.start(1000);button.textContent="■";button.title="Stop voice recording";status("Recording voice… tap stop to review");
   voiceTimeout=setTimeout(()=>{if(voiceRecorder&&voiceRecorder.state==="recording")voiceRecorder.stop()},60000);
  }catch(e){stopVoiceTracks();button.disabled=false;status("Microphone unavailable: "+e.message)}
 }
 const voiceMimeTypes=new Set(["audio/webm","audio/ogg","application/ogg","audio/mp4","audio/x-m4a"]);
 async function hydrateVoiceBubbles(conversationId){
  if(!conversationId||conversationId!==state.selected)return;
  try{
   const data=await request("list-attachments.php?conversation_id="+encodeURIComponent(conversationId));
   if(conversationId!==state.selected)return;
   for(const item of data.attachments){
    if(!voiceMimeTypes.has(item.mime_type)&&!(item.mime_type==="video/webm"&&item.original_name.startsWith("voice-")))continue;
    const node=messages.querySelector('[data-message-id="'+Number(item.message_id)+'"]');
    if(!node||node.querySelector(".voice-inline-player")||node.textContent.includes("This message was deleted"))continue;
    const wrapper=document.createElement("div");wrapper.className="voice-inline-player";
    wrapper.style.cssText="margin:8px 0;padding:8px;border-radius:10px;background:rgba(30,120,220,.08)";
    const play=document.createElement("button");play.type="button";play.textContent="▶ Play voice note";play.setAttribute("aria-label","Play voice note");
    const label=document.createElement("small");label.textContent=" Voice message";wrapper.append(play,label);
    play.addEventListener("click",async()=>{
     play.disabled=true;play.textContent="Loading…";
     try{
      const response=await fetch(base+"download-attachment.php?attachment_id="+encodeURIComponent(item.attachment_id),{credentials:"same-origin"});
      if(!response.ok)throw Error("Audio download failed");
      const blob=await response.blob();
      if(!(voiceMimeTypes.has(blob.type)||blob.type==="video/webm")||blob.size>5242880)throw Error("Unsupported voice file");
      const url=URL.createObjectURL(blob),audio=document.createElement("audio");audio.controls=true;audio.preload="metadata";audio.src=url;audio.style.maxWidth="100%";
      const cleanup=()=>URL.revokeObjectURL(url);audio.addEventListener("error",cleanup,{once:true});
      wrapper.replaceChildren(audio);audio.play().catch(()=>{});audio.addEventListener("ended",()=>{audio.pause()},{once:true});
      // Release the object URL when the audio player is removed.
      const observer=new MutationObserver(()=>{if(!audio.isConnected){cleanup();observer.disconnect()}});
      observer.observe(messages,{childList:true,subtree:true});
     }catch(e){play.disabled=false;play.textContent="▶ Play voice note";status(e.message)}
    });
    node.insertBefore(wrapper,node.querySelector("time"));
   }
  }catch(_e){/* Voice player is optional; text messages continue to work. */}
 }
 async function hydrateVideoBubbles(conversationId){
  if(!conversationId||conversationId!==state.selected)return;
  try{
   const data=await request("list-attachments.php?conversation_id="+encodeURIComponent(conversationId));
   if(conversationId!==state.selected)return;
   for(const item of data.attachments){
    if(!["video/mp4","video/webm"].includes(item.mime_type)||(item.mime_type==="video/webm"&&item.original_name.startsWith("voice-")))continue;
    const node=messages.querySelector('[data-message-id="'+Number(item.message_id)+'"]');
    if(!node||node.querySelector(".video-inline-player")||node.textContent.includes("This message was deleted"))continue;
    const wrapper=document.createElement("div");wrapper.className="video-inline-player";wrapper.style.cssText="margin:8px 0";
    const button=document.createElement("button");button.type="button";button.textContent="▶ Load video";wrapper.append(button);
    button.addEventListener("click",async()=>{
     button.disabled=true;
     try{
      const response=await fetch(base+"download-attachment.php?attachment_id="+encodeURIComponent(item.attachment_id),{credentials:"same-origin"});
      if(!response.ok)throw Error("Video unavailable");
      const blob=await response.blob();
      if(!["video/mp4","video/webm"].includes(blob.type)||blob.size>10485760)throw Error("Invalid video");
      const url=URL.createObjectURL(blob),video=document.createElement("video");video.controls=true;video.preload="metadata";video.playsInline=true;video.src=url;video.style.cssText="max-width:100%;max-height:300px;border-radius:10px";
      wrapper.replaceChildren(video);
      const observer=new MutationObserver(()=>{if(!video.isConnected){URL.revokeObjectURL(url);observer.disconnect()}});
      observer.observe(messages,{childList:true,subtree:true});
     }catch(e){button.disabled=false;status(e.message)}
    });
    node.insertBefore(wrapper,node.querySelector("time"));
   }
  }catch(_e){/* Other message features remain available. */}
 }
 function wire(){form.addEventListener("submit",send);$("search").addEventListener("input",drawList);document.querySelectorAll(".filter").forEach(b=>b.addEventListener("click",()=>{state.filter=b.dataset.filter;document.querySelectorAll(".filter").forEach(x=>{x.classList.toggle("selected",x===b);x.setAttribute("aria-pressed",String(x===b))});if(state.filter==="favorites")status("Favorites filter is not yet implemented");drawList()}));
 $("back").addEventListener("click",()=>app.classList.remove("chat-open"));$("compose").addEventListener("click",()=>location.href="../new-chat/index.html");$("floating-compose").addEventListener("click",()=>location.href="../new-chat/index.html");$("ai").addEventListener("click",()=>location.href="../ai-assistant/index.html");$("mobile-search").addEventListener("click",()=>$("search").focus());const appearanceButton=document.createElement("button");appearanceButton.type="button";appearanceButton.textContent="🎨 Theme & wallpaper";appearanceButton.className="detail-row";appearanceButton.addEventListener("click",openChatAppearance);const details=document.getElementById("details");if(details)details.append(appearanceButton);const disappearButton=document.createElement("button");disappearButton.type="button";disappearButton.textContent="⏳ Disappearing messages";disappearButton.className="detail-row";disappearButton.addEventListener("click",configureDisappearing);if(details)details.append(disappearButton);$("details-toggle").addEventListener("click",()=>$("details").classList.toggle("hidden"));$("close-details").addEventListener("click",()=>$("details").classList.add("hidden"));$("emoji").addEventListener("click",()=>{input.value+="😊";input.focus()});$("attach").addEventListener("click",chooseAttachment);const voiceButton=document.createElement("button");voiceButton.type="button";voiceButton.id="voice-record";voiceButton.textContent="🎙";voiceButton.title="Record voice note (up to 60 seconds)";voiceButton.setAttribute("aria-label","Record or stop voice note");form.insertBefore(voiceButton,form.querySelector('[type="submit"]'));voiceButton.addEventListener("click",recordVoice);$("locked").addEventListener("click",()=>status("Chat lock not implemented"));$("clear-chat").addEventListener("click",()=>status("Server-side deletion not implemented"));$("chat-search").addEventListener("click",searchInChat);const detailSearch=$("detail-search");if(detailSearch)detailSearch.addEventListener("click",searchInChat);const filterShortcut=$("filter-shortcut");if(filterShortcut)filterShortcut.addEventListener("click",()=>{const unread=document.querySelector(".filter[data-filter=unread]");if(unread)unread.click()});const mediaLink=document.querySelector(".detail-row[href=\"../media/index.html\"]");if(mediaLink)mediaLink.addEventListener("click",e=>{e.preventDefault();showSharedFiles()});for(const id of ["audio-call","video-call","camera"])$(id).addEventListener("click",()=>status("Calls and camera are not implemented"));document.querySelectorAll("[data-later],[data-attachment]").forEach(b=>b.addEventListener("click",()=>status("This feature is not implemented")));document.addEventListener("keydown",e=>{if(e.key==="Escape")app.classList.remove("chat-open")});}
 wire();const disclaimer=document.querySelector(".disclaimer");if(disclaimer)disclaimer.textContent="Server-backed text and limited file sharing. No E2E encryption or calling. Video limited to 10 MB; voice notes require microphone permission.";
 try{const me=await request("auth.php?action=me");state.user=Number(me.user.id);const csrf=await request("auth.php?action=csrf");state.csrf=csrf.csrf_token;await loadConversations();await updateActivity();const requested=Number(new URLSearchParams(location.search).get("conversation_id"));if(requested){const c=state.conversations.find(c=>c.id===requested);if(c){setConversation(c);const messageId=Number(new URLSearchParams(location.search).get("message_id"));if(Number.isSafeInteger(messageId)&&messageId>0){const wait=async()=>{while(state.loading)await new Promise(resolve=>setTimeout(resolve,100));if(state.selected===requested)await jumpToMessage(requested,messageId)};wait()}}}startRealtime();state.poll=setInterval(async()=>{if(document.hidden||state.syncing)return;state.syncing=true;try{await loadConversations();if(state.selected){await loadMessages("new");await syncVisibleMessages();await refreshReceipts()}await updateActivity()}catch(e){status(e.message)}finally{state.syncing=false}},5000)}
 catch(e){list.replaceChildren();const p=document.createElement("p");p.textContent="Sign in to access server conversations. "+e.message;list.append(p);form.querySelector('[type="submit"]').disabled=true;status("Please sign in first");const a=document.createElement("a");a.href="../signin/index.html";a.textContent="Sign in";list.append(a)}
})();
