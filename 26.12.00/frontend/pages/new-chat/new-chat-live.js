"use strict";
(async()=>{
 const $=id=>document.getElementById(id),list=$("contact-list"),search=$("search"),start=$("start-chat");let users=[],selected=null,csrf="";
 function message(s){$("preview").textContent=s}
 async function req(path,opts={}){const r=await fetch("../../../backend/api/"+path,{credentials:"same-origin",headers:{"Accept":"application/json",...(opts.body?{"Content-Type":"application/json"}:{})},...opts});const d=await r.json();if(!r.ok||!d.ok)throw Error(d.message||"Request failed");return d}
 function draw(){list.replaceChildren();$("count").textContent=users.length+" users";if(!users.length){const p=document.createElement("p");p.textContent="No matching active users";list.append(p)}
 for(const u of users){const b=document.createElement("button");b.className="contact"+(selected===Number(u.id)?" active":"");b.textContent=u.full_name;b.addEventListener("click",()=>{selected=Number(u.id);$("detail-name").textContent=u.full_name;$("detail-avatar").textContent=u.full_name.slice(0,2).toUpperCase();$("detail-bio").textContent="Registered MyChatX user";$("detail-phone").textContent="Not shared";$("detail-status").textContent="Not available";$("detail-tag").textContent="ACTIVE USER";start.disabled=false;message("Ready to start a server conversation with "+u.full_name);draw()});list.append(b)}}
 async function load(){try{const d=await req("users.php?q="+encodeURIComponent(search.value.trim()));users=d.users;draw()}catch(e){message(e.message)}}
 let delay;search.addEventListener("input",()=>{clearTimeout(delay);delay=setTimeout(load,300)});$("focus-search").addEventListener("click",()=>search.focus());
 document.querySelectorAll(".tab").forEach(b=>b.addEventListener("click",()=>{document.querySelectorAll(".tab").forEach(x=>x.classList.toggle("active",x===b));if(b.dataset.filter!=="all")message("Favorites and Recent filters are not yet available on the server");}));
 $("favorite").disabled=true;
 start.addEventListener("click",async()=>{if(!selected)return;start.disabled=true;try{const d=await req("conversations.php",{method:"POST",body:JSON.stringify({type:"direct",member_ids:[selected],csrf_token:csrf})});location.assign("../chats/index.html?conversation_id="+encodeURIComponent(d.conversation_id))}catch(e){message(e.message);start.disabled=false}});
 try{await req("auth.php?action=me");const d=await req("auth.php?action=csrf");csrf=d.csrf_token;await load()}catch(e){message("Sign in to start chats. "+e.message);list.replaceChildren();const a=document.createElement("a");a.href="../signin/index.html";a.textContent="Sign in";list.append(a)}
})();
