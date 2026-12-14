"use strict";
const form=document.getElementById("signin-form"),error=document.getElementById("form-error"),button=form.querySelector('button[type="submit"]');
const endpoint="../../../backend/api/auth.php";
let csrf="";
async function loadCsrf(){const r=await fetch(endpoint+"?action=csrf",{credentials:"same-origin",headers:{"Accept":"application/json"}});const d=await r.json();if(!r.ok||!d.ok||typeof d.csrf_token!=="string")throw Error("Login service unavailable");csrf=d.csrf_token;}
form.addEventListener("submit",async e=>{
 e.preventDefault();if(!form.checkValidity()){form.reportValidity();return}
 button.disabled=true;error.textContent="Signing in...";
 try{
  if(!csrf)await loadCsrf();
  const r=await fetch(endpoint+"?action=login",{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","Accept":"application/json"},body:JSON.stringify({email:document.getElementById("email").value.trim(),password:document.getElementById("password").value,csrf_token:csrf})});
  const d=await r.json();if(!r.ok||!d.ok)throw Error(d.message||"Sign-in failed");
  window.location.assign("../../index.html");
 }catch(err){error.textContent=err.message||"Cannot connect to login service";if(error.textContent.includes("CSRF"))csrf="";}
 finally{button.disabled=false}
});
form.addEventListener("input",()=>error.textContent="");
loadCsrf().catch(()=>{error.textContent="Login backend unavailable. Start PHP/MySQL server.";});
