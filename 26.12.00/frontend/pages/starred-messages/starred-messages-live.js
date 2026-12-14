"use strict";
(async()=>{
 const $=id=>document.getElementById(id),base="../../../backend/api/";
 let csrf="",rows=[],selected=null;
 function note(message){$("toast").textContent=message;$("toast").style.display="block"}
 async function request(path,options={}){const response=await fetch(base+path,{credentials:"same-origin",headers:{"Accept":"application/json",...(options.body?{"Content-Type":"application/json"}:{})},...options});const data=await response.json();if(!response.ok||!data.ok)throw Error(data.message||"Request failed");return data}
 function render(){
  const q=$("search").value.trim().toLowerCase(),list=$("message-list");list.replaceChildren();
  $("total").textContent=String(rows.length);$("chats").textContent=String(new Set(rows.map(x=>x.conversation_id)).size);
  const shown=rows.filter(x=>x.body.toLowerCase().includes(q));
  if(!shown.length){const empty=document.createElement("p");empty.textContent="No starred messages found.";list.append(empty)}
  for(const m of shown){const button=document.createElement("button");button.type="button";button.className="message-item";button.style.cssText="display:block;width:100%;text-align:left;padding:12px;margin:6px 0;border:1px solid #d9e2ed;border-radius:10px;background:transparent;color:inherit;cursor:pointer";
   button.textContent="★ "+m.body.slice(0,160);button.addEventListener("click",()=>{selected=m;$("contact").textContent="Message #"+m.id;$("chat-name").textContent="Conversation #"+m.conversation_id;$("body").textContent=m.body;$("date").textContent=m.created_at+(m.edited_at?" · edited":"")});list.append(button)}
  if(selected&&!rows.some(x=>x.id===selected.id)){selected=null;$("contact").textContent="Select a message";$("chat-name").textContent="—";$("body").textContent="Choose a starred message to preview.";$("date").textContent="—"}
 }
 async function refresh(){try{const data=await request("starred-messages.php");rows=data.messages.map(x=>({...x,id:Number(x.id),conversation_id:Number(x.conversation_id)}));render()}catch(error){note(error.message)}}
 $("search").addEventListener("input",render);$("refresh").addEventListener("click",refresh);
 $("unstar").addEventListener("click",async()=>{if(!selected){note("Select a message");return}try{await request("message-actions.php",{method:"POST",body:JSON.stringify({action:"unstar",message_id:selected.id,csrf_token:csrf})});rows=rows.filter(x=>x.id!==selected.id);render();note("Message unstarred")}catch(error){note(error.message)}});
 $("copy").addEventListener("click",async()=>{if(!selected){note("Select a message");return}try{await navigator.clipboard.writeText(selected.body);note("Copied")}catch(_){note("Clipboard unavailable")}});
 try{const d=await request("auth.php?action=csrf");csrf=d.csrf_token;await refresh()}catch(error){note("Sign in to view starred messages: "+error.message)}
})();
