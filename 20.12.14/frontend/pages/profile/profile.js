"use strict";
(()=>{
  const $=id=>document.getElementById(id);
  const storageKey="mychatx-profile-demo-v1";
  const defaults={name:"Aditya Nayak",username:"adityanayak",bio:"Building ideas, connecting people, and creating something amazing. 🚀",email:"demo@example.com",phone:"",presence:"Available",visibility:"Everyone",showOnline:true,readReceipts:true};
  const fields={name:"full-name",username:"username",bio:"bio",email:"email",phone:"phone",presence:"presence",visibility:"visibility",showOnline:"show-online",readReceipts:"read-receipts"};
  const safeText=(v,n)=>String(v??"").slice(0,n);
  let state={...defaults};
  try{const saved=JSON.parse(localStorage.getItem(storageKey)||"null");if(saved&&typeof saved==="object"&&!Array.isArray(saved)){state={...defaults,...saved}}}catch(_error){}
  function initials(name){return safeText(name,60).trim().split(/\s+/).slice(0,2).map(s=>s.charAt(0).toUpperCase()).join("")||"MC"}
  function fill(){
    for(const [key,id] of Object.entries(fields)){const el=$(id);if(el.type==="checkbox")el.checked=Boolean(state[key]);else el.value=state[key]??""}
    render();
  }
  function render(){
    $("display-name").textContent=safeText(state.name,60);
    $("display-handle").textContent="@"+safeText(state.username,25);
    $("display-bio").textContent=safeText(state.bio,180)||"No bio yet";
    $("bio-count").textContent=$("bio").value.length+" / 180 characters";
    $("avatar").textContent=initials(state.name);
    document.querySelector(".status").lastChild.textContent=" "+safeText(state.presence,20);
    const dot=document.querySelector(".status-dot");
    dot.style.background=state.presence==="Available"?"#1bbd80":state.presence==="Busy"?"#f28c4b":"#9aa5bd";
    try{const data=localStorage.getItem(storageKey+"-avatar");if(data&&data.startsWith("data:image/")){$("avatar").style.backgroundImage="url("+JSON.stringify(data)+")";$("avatar").textContent=""}}catch(_error){}
  }
  function feedback(message,isError=false){$("feedback").textContent=message;$("feedback").classList.toggle("error",isError)}
  $("bio").addEventListener("input",()=>$("bio-count").textContent=$("bio").value.length+" / 180 characters");
  $("profile-form").addEventListener("submit",e=>{
    e.preventDefault();
    const form=$("profile-form");
    if(!form.checkValidity()){form.reportValidity();return}
    const username=$("username").value.trim();
    if(!/^[a-zA-Z0-9_]{3,25}$/.test(username)){feedback("Username must be 3–25 letters, numbers or underscores.",true);return}
    const next={};
    for(const [key,id] of Object.entries(fields)){const el=$(id);next[key]=el.type==="checkbox"?el.checked:el.value.trim()}
    try{localStorage.setItem(storageKey,JSON.stringify(next));state=next;render();feedback("Saved locally in this browser (demo only).")}catch(_error){feedback("Could not save. Browser storage may be unavailable.",true)}
  });
  $("reset").addEventListener("click",()=>{state={...defaults};try{localStorage.removeItem(storageKey);localStorage.removeItem(storageKey+"-avatar")}catch(_error){}$("avatar").style.backgroundImage="";fill();feedback("Profile demo reset to defaults.")});
  $("copy-profile").addEventListener("click",async()=>{try{await navigator.clipboard.writeText("@"+state.username);feedback("Profile handle copied.")}catch(_error){feedback("Copy unavailable. Handle: @"+state.username,true)}});
  $("avatar-button").addEventListener("click",()=>$("avatar-file").click());
  $("avatar-file").addEventListener("change",e=>{
    const file=e.target.files?.[0];if(!file)return;
    if(!["image/png","image/jpeg","image/webp"].includes(file.type)||file.size>1024*1024){feedback("Choose a PNG, JPG or WebP image under 1 MB.",true);return}
    const reader=new FileReader();
    reader.onload=()=>{try{const data=String(reader.result);localStorage.setItem(storageKey+"-avatar",data);render();feedback("Profile picture saved on this device.")}catch(_error){feedback("Image could not be saved locally.",true)}};
    reader.readAsDataURL(file);
  });
  document.querySelectorAll("[data-unavailable]").forEach(a=>a.addEventListener("click",e=>{e.preventDefault();feedback(a.dataset.unavailable+" page is not built yet.",true)}));
  fill();
})();