"use strict";
const inputs=[...document.querySelectorAll("[data-digit]")],error=document.getElementById("form-error"),form=document.querySelector("form"),verify=form.querySelector('button[type="submit"]'),resend=document.getElementById("resend");
const emailInput=document.createElement("input");emailInput.type="email";emailInput.id="verify-email";emailInput.autocomplete="email";emailInput.placeholder="Your registered email";emailInput.required=true;emailInput.style.cssText="width:100%;padding:12px;margin:14px 0;border:1px solid #cdd5e6;border-radius:10px;font:inherit";
const label=document.createElement("label");label.textContent="Email address";label.style.display="block";label.appendChild(emailInput);form.insertBefore(label,form.firstChild);
const params=new URLSearchParams(location.search);emailInput.value=params.get("email")||"";
inputs.forEach((input,i)=>{
 input.addEventListener("input",()=>{input.value=input.value.replace(/\D/g,"").slice(0,1);if(input.value&&i<5)inputs[i+1].focus()});
 input.addEventListener("keydown",e=>{if(e.key==="Backspace"&&!input.value&&i>0)inputs[i-1].focus()});
 input.addEventListener("paste",e=>{e.preventDefault();const digits=(e.clipboardData.getData("text")||"").replace(/\D/g,"").slice(0,6);digits.split("").forEach((digit,j)=>inputs[j].value=digit);inputs[Math.min(Math.max(digits.length-1,0),5)].focus()});
});
async function csrf(){const r=await fetch("../../../backend/api/auth.php?action=csrf",{credentials:"same-origin"});const d=await r.json();if(!r.ok||!d.ok)throw Error("Verification session unavailable");return d.csrf_token;}
async function post(file,data){const token=await csrf();const r=await fetch("../../../backend/api/"+file,{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","Accept":"application/json"},body:JSON.stringify({...data,csrf_token:token})});const d=await r.json();if(!r.ok||!d.ok)throw Error(d.message||"Request failed");return d;}
form.addEventListener("submit",async e=>{
 e.preventDefault();const code=inputs.map(i=>i.value).join("");if(!emailInput.checkValidity()){emailInput.reportValidity();return}if(!/^\d{6}$/.test(code)){error.textContent="Enter all six digits";return}
 verify.disabled=true;error.textContent="Verifying...";
 try{const d=await post("verify-email.php",{email:emailInput.value.trim(),code});error.textContent=d.message+" Redirecting to sign in...";setTimeout(()=>location.assign("../signin/index.html"),1200)}
 catch(err){error.textContent=err.message}finally{verify.disabled=false}
});
resend.addEventListener("click",async()=>{if(!emailInput.checkValidity()){emailInput.reportValidity();return}resend.disabled=true;error.textContent="Requesting code...";try{const d=await post("resend-verification.php",{email:emailInput.value.trim()});error.textContent=d.message}catch(err){error.textContent=err.message}finally{resend.disabled=false}});
