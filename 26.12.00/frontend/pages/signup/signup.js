"use strict";
const form=document.querySelector("form"),error=document.getElementById("form-error"),button=form.querySelector('button[type="submit"]');
const endpoint="../../../backend/api/register.php";
let csrfToken="";
async function prepareToken(){
  try{
    const response=await fetch(endpoint,{method:"GET",credentials:"same-origin",headers:{"Accept":"application/json"}});
    const data=await response.json();
    if(!response.ok||!data.ok||typeof data.csrf_token!=="string")throw new Error("Registration service unavailable");
    csrfToken=data.csrf_token;
    error.textContent="";
    button.disabled=false;
  }catch(e){
    csrfToken="";
    button.disabled=true;
    error.textContent="Registration backend unavailable. Run MyChatX through a configured PHP/MySQL server.";
  }
}
form.addEventListener("submit",async e=>{
  e.preventDefault();
  error.textContent="";if(!form.checkValidity()){form.reportValidity();return}
  const password=document.getElementById("password").value,confirm=document.getElementById("confirm").value;const name=document.getElementById("name").value.trim(),email=document.getElementById("email").value.trim();if(name.length<2){error.textContent="Name must have at least 2 characters.";return}
  if(password!==confirm){error.textContent="Passwords do not match.";return}
  if(!/[A-Za-z]/.test(password)||!/[0-9]/.test(password)){error.textContent="Password needs letters and numbers.";return}
  if(!csrfToken){error.textContent="Registration session unavailable. Reload the page.";return}
  button.disabled=true;error.textContent="Submitting registration...";
  try{
    const response=await fetch(endpoint,{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","Accept":"application/json"},body:JSON.stringify({name,email,password,csrf_token:csrfToken})});
    const data=await response.json();
    error.textContent=data.message||"Registration request failed.";
    if(response.ok&&data.ok){form.reset();csrfToken="";if(data.verification_email_sent){window.location.assign("../otp/index.html?email="+encodeURIComponent(email));return;}await prepareToken()}
    else if(response.status===403){csrfToken="";await prepareToken();error.textContent=data.message||"Session expired. Try again."}
  }catch(e){error.textContent="Cannot connect to registration API. Check PHP server and database configuration."}
  finally{if(csrfToken)button.disabled=false}
});
form.addEventListener("input",()=>{if(error.textContent!=="Submitting registration..."&&csrfToken)error.textContent=""});button.disabled=true;prepareToken();
