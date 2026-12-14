"use strict";
(()=>{
const calls=[
{id:1,name:"Jaspal Bhai",initials:"JB",kind:"incoming",mode:"video",date:"Today, 4:08 PM",duration:"12 min 34 sec"},
{id:2,name:"Sandeep Kumar",initials:"SK",kind:"missed",mode:"audio",date:"Today, 2:35 PM",duration:""},
{id:3,name:"Gagan Kumar",initials:"GK",kind:"outgoing",mode:"audio",date:"Yesterday, 8:22 PM",duration:"6 min 10 sec"},
{id:4,name:"NAYAK Team",initials:"NT",kind:"incoming",mode:"video",date:"Yesterday, 5:15 PM",duration:"28 min 42 sec"},
{id:5,name:"Rampal Ji",initials:"RJ",kind:"missed",mode:"video",date:"Monday, 10:45 AM",duration:""},
{id:6,name:"Vakil Bhai",initials:"VB",kind:"outgoing",mode:"audio",date:"Sunday, 7:30 PM",duration:"4 min 06 sec"}
];
let filter="all",selected=null,timer;
const $=id=>document.getElementById(id);
function toast(message){const el=$("toast");el.textContent=message;el.classList.add("show");clearTimeout(timer);timer=setTimeout(()=>el.classList.remove("show"),2800)}
function openDialog(contact){selected=contact;$("dialog-avatar").textContent=contact.initials;$("dialog-contact").textContent=contact.name;$("dialog-note").textContent="This is a UI preview; no call will be placed.";$("call-dialog").showModal()}
function callButton(label,contact){const b=document.createElement("button");b.type="button";b.title=label+" "+contact.name;b.setAttribute("aria-label",label+" "+contact.name);b.textContent=label==="Audio call"?"☎":"▣";b.addEventListener("click",()=>openDialog(contact));return b}
function render(){
const q=$("search").value.toLocaleLowerCase().trim();
const found=calls.filter(c=>(filter==="all"||c.kind===filter)&&c.name.toLocaleLowerCase().includes(q));
$("result-count").textContent=found.length+" call"+(found.length===1?"":"s");
const list=$("call-list");list.replaceChildren();
if(!found.length){const p=document.createElement("p");p.className="empty";p.textContent="No calls found.";list.append(p)}
for(const c of found){
const row=document.createElement("div");row.className="call-item";
const avatar=document.createElement("div");avatar.className="avatar";avatar.textContent=c.initials;
const info=document.createElement("div");info.className="info";
const name=document.createElement("strong");name.textContent=c.name;
const sub=document.createElement("small");sub.className=c.kind;sub.textContent=(c.kind==="missed"?"↙ Missed":c.kind==="incoming"?"↙ Incoming":"↗ Outgoing")+" • "+(c.mode==="video"?"Video":"Audio")+(c.duration?" • "+c.duration:"");
info.append(name,sub);
const time=document.createElement("time");time.textContent=c.date;
const actions=document.createElement("div");actions.className="call-actions";actions.append(callButton("Audio call",c),callButton("Video call",c));
row.append(avatar,info,time,actions);list.append(row);
}}
document.querySelectorAll(".filter").forEach(b=>b.addEventListener("click",()=>{filter=b.dataset.filter;document.querySelectorAll(".filter").forEach(x=>{const active=x===b;x.classList.toggle("selected",active);x.setAttribute("aria-pressed",String(active))});render()}));
$("search").addEventListener("input",render);
for(const id of ["new-call","quick-call"])$(id).addEventListener("click",()=>{openDialog(calls[0])});
const quick=$("quick-contacts");
for(const c of calls.slice(0,3)){const b=document.createElement("button");b.className="quick-contact";const avatar=document.createElement("span");avatar.className="avatar";avatar.textContent=c.initials;const name=document.createElement("span");name.textContent=c.name;const phone=document.createElement("span");phone.className="phone";phone.textContent="☎";b.append(avatar,name,phone);b.addEventListener("click",()=>openDialog(c));quick.append(b)}
for(const [id,type] of [["audio-choice","Audio"],["video-choice","Video"]])$(id).addEventListener("click",()=>{$("dialog-note").textContent=type+" calling is not implemented. No call was placed."});
document.querySelectorAll("[data-coming]").forEach(a=>a.addEventListener("click",e=>{e.preventDefault();toast(a.dataset.coming+" page is coming soon.")}));
render();
})();