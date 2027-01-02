import {useEffect, useState} from "react";
import type {FormEvent} from "react";
import {request, errorMessage} from "./lib/learning-api";

type Props = {token: string};
type CourseRow = {id:number;title:string;status:string;lessons_count:number;enrollments_count:number};
type Member = {id:number;first_name:string;last_name:string;email:string;status:string;roles:{slug:string}[]};

function useRows<T>(token:string,path:string) {
  const [rows,setRows]=useState<T[]>([]);
  const [error,fail]=useState("");
  const [busy,setBusy]=useState(true);
  async function refresh(action?:()=>Promise<unknown>){
    setBusy(true);fail("");
    try {
      if(action) await action();
      setRows(await request<T[]>(path,token));
    } catch(e){ fail(errorMessage(e)); }
    finally {setBusy(false)}
  }
  useEffect(()=>{void refresh()},[token,path]);
  return {rows,busy,refresh,notice:<>{error && <div className="cq-error" role="alert">{error}<button onClick={()=>refresh()}>Reload</button></div>}{busy && <p role="status">Updating…</p>}</>};
}

export function Studio({token,onChange}:Props & {onChange:()=>void}){
  const {rows,busy,refresh,notice}=useRows<CourseRow>(token,"/academy/studio");
  const [editing,edit]=useState<number|null>(null);
  const [creating,create]=useState(false);
  const [lessons,count]=useState(1);
  const [questions,setQuestions]=useState(1);
  function save(e:FormEvent<HTMLFormElement>){
    e.preventDefault();
    const data=new FormData(e.currentTarget);
    const body={minutes:Number(data.get("limit")),price_minor:Math.round(Number(data.get("price"))*100),currency:data.get("currency"),title:data.get("title"),description:data.get("description"),
      lessons:Array.from({length:lessons},(_,i)=>({title:data.get("lesson"+i),body:data.get("body"+i),minutes:Number(data.get("time"+i))})),
      questions:Array.from({length:questions},(_,i)=>({prompt:data.get("prompt"+i),options:[data.get("a"+i),data.get("b"+i)],correct:Number(data.get("key"+i))}))};
    void refresh(async()=>{
      await request("/academy/studio",token,{method:"POST",body});
      create(false);count(1);setQuestions(1);
    });
  }
  return <section className="academy">
    <h1>Instructor studio</h1>
    <p>{rows.length} courses · {rows.reduce((a,c)=>a+c.enrollments_count,0)} enrollments</p>
    {notice}
    {editing!==null && <EditCourse key={editing} token={token} id={editing} close={saved=>{edit(null);if(saved)void refresh()}}/>}
    {!creating && editing===null && <button className="cq-primary" onClick={()=>create(true)}>New course</button>}
    {creating && <form className="cq-form" onSubmit={save}>
      <h2>Build a course</h2>
      <label>Course title<input required name="title" maxLength={160}/></label>
      <label>Description<textarea required name="description" maxLength={2000}/></label>
      <label>Price (0 for free)<input type="number" step="0.01" min="0" max="999999.99" defaultValue="0" name="price" required/></label>
      <label>Currency<select name="currency"><option>INR</option><option>USD</option></select></label>
      {Array.from({length:lessons},(_,i)=><fieldset key={i}><legend>Lesson {i+1}</legend>
        <label>Lesson title<input name={"lesson"+i} required maxLength={160}/></label>
        <label>Reading material<textarea required name={"body"+i} maxLength={40000}/></label>
        <label>Minutes<input type="number" name={"time"+i} min={1} max={600} defaultValue={10} required/></label>
      </fieldset>)}
      <div><button type="button" className="cq-secondary" disabled={lessons>=50} onClick={()=>count(lessons+1)}>Add lesson</button>
      {lessons>1 && <button type="button" onClick={()=>count(lessons-1)}>Remove last lesson</button>}</div>
      <h2>Final quiz</h2><label>Time limit in minutes (0 for untimed)<input name="limit" type="number" defaultValue={0} min={0} max={180} required/></label><p>Learners need 80% to earn a certificate.</p>
      {Array.from({length:questions},(_,i)=><fieldset key={i}><legend>Question {i+1}</legend>
        <label>Question text<input name={"prompt"+i} required maxLength={500}/></label>
        <label>Option A<input name={"a"+i} required maxLength={250}/></label>
        <label>Option B<input name={"b"+i} required maxLength={250}/></label>
        <label>Correct answer<select name={"key"+i}><option value="0">A</option><option value="1">B</option></select></label>
      </fieldset>)}
      <div><button type="button" className="cq-secondary" disabled={questions>=30} onClick={()=>setQuestions(questions+1)}>Add question</button>
      {questions>1 && <button type="button" onClick={()=>setQuestions(questions-1)}>Remove last question</button>}</div>
      <div><button className="cq-primary" disabled={busy}>Save draft</button><button type="button" onClick={()=>{create(false);count(1);setQuestions(1)}}>Cancel</button></div>
    </form>}
    {rows.map(c=><div className="academy-row" key={c.id}><div><strong>{c.title}</strong><p>{c.status} · {c.lessons_count} lessons · {c.enrollments_count} enrollments</p></div>
      {c.status==="draft" && <button className="cq-secondary" disabled={busy||creating} onClick={()=>edit(c.id)}>Edit</button>}
      <button className="cq-secondary" disabled={busy||editing!==null} onClick={()=>refresh(async()=>{
        await request("/courses/"+c.id,token,{method:"PUT",body:{status:c.status==="published"?"draft":"published"}});
        onChange();
      })}>{c.status==="published"?"Unpublish":"Publish"}</button></div>)}
  </section>
}

export function Members({token,self}:Props & {self:number}){
  const {rows,refresh,busy,notice}=useRows<Member>(token,"/tenant/users");
  const [search,filter]=useState("");
  function add(e:FormEvent<HTMLFormElement>){
    e.preventDefault();
    const form=e.currentTarget;
    const values=Object.fromEntries(new FormData(form));
    void refresh(async()=>{
      await request("/tenant/users",token,{method:"POST",body:{...values,roles:[values.role],password_confirmation:values.password}});
      form.reset();
    });
  }
  return <section className="academy"><h1>Academy members</h1>
    <p>{rows.length} accounts · {rows.filter(m=>m.status==="active").length} active</p>
    {notice}
    <details><summary>Add account</summary>
      <form className="cq-form" onSubmit={add}>
        <label>First name<input required name="first_name"/></label>
        <label>Last name<input required name="last_name"/></label>
        <label>Account email<input required type="email" name="email"/></label>
        <label>Account password<input required type="password" autoComplete="new-password" minLength={14} maxLength={72} name="password"/></label>
        <label>Role<select name="role"><option value="student">Student</option><option value="instructor">Instructor</option></select></label>
        <button disabled={busy} className="cq-primary">Create account</button>
      </form>
    </details>
    <input aria-label="Search members" placeholder="Find a member" value={search} onChange={e=>filter(e.target.value)}/>
    {rows.filter(m=>[m.first_name,m.last_name,m.email].join(" ").toLowerCase().includes(search.toLowerCase())).map(m=>
      <div className="academy-row" key={m.id}><div><strong>{m.first_name} {m.last_name}</strong><p>{m.email} · {m.roles.map(r=>r.slug).join(", ")} · {m.status}</p></div>
      {m.id!==self && <button disabled={busy} className="cq-secondary" onClick={()=>refresh(()=>request("/tenant/users/"+m.id+"/status",token,{method:"PATCH",body:{status:m.status==="active"?"suspended":"active"}}))}>{m.status==="active"?"Suspend":"Activate"}</button>}</div>)}
  </section>
}

type FinalData={minutes:number;remaining:number;questions:{prompt:string;options:string[]}[];score:number|null;certificate:null|{id:string;name:string;course:string;issued:string}};
export function FinalQuiz({token,id}:Props & {id:number}){
  const [data,setData]=useState<FinalData|null>(null);
  const [error,fail]=useState("");
  const [busy,setBusy]=useState(false);
  async function load(answers?:number[],start=false){
    fail("");setBusy(true);
    try{setData(await request<FinalData>("/academy/"+id+"/final",token,start?{method:"POST",body:{start:true}}:answers?{method:"POST",body:{answers}}:{}))}
    catch(e){fail(errorMessage(e))}
    finally{setBusy(false)}
  }
  useEffect(()=>{void load()},[id,token]);
  const [left,tick]=useState(0);
  useEffect(()=>{
    tick(data?.remaining??0);
    if(!data?.remaining || data.certificate)return;
    const end=Date.now()+data.remaining*1000;
    const interval=setInterval(()=>tick(Math.max(0,Math.ceil((end-Date.now())/1000))),1000);
    return ()=>clearInterval(interval);
  },[data]);
  const cert=data?.certificate;
  if(data?.minutes && !cert && !left) return <section className="academy"><h2>Timed final</h2>
    <p>{data.minutes} minutes · 80% required. Retakes are allowed.</p>
    {error && <p role="alert">{error}</p>}
    <button className="cq-primary" disabled={busy} onClick={()=>load(undefined,true)}>Start timed quiz</button></section>;
  if(data && !data.questions.length && !cert) return null;
  return <section className="academy">
    {error && <p role="alert">{error} <button onClick={()=>load()}>Retry</button></p>}
    {busy && <p role="status">Checking results…</p>}
    {cert?<><div className="award"><strong>Coursiq LMS</strong><h2>Certificate of completion</h2>
      <h1>{cert.name}</h1><p>Completed {cert.course} with a final score of {data?.score}%.</p>
      <small>{cert.issued.slice(0,10)} · {cert.id}</small></div>
      <button className="cq-primary" onClick={()=>window.print()}>Print certificate</button></>:data && <form onSubmit={e=>{
        e.preventDefault();const fields=new FormData(e.currentTarget);
        void load(data.questions.map((_,i)=>Number(fields.get("q"+i))));
      }}><h2>Final quiz</h2>{left>0 && <strong>Time left {Math.floor(left/60)}:{String(left%60).padStart(2,"0")}</strong>}<p>Score 80% to earn your certificate. You can retry.</p>
      {data.questions.map((q,i)=><fieldset key={i}><legend>{q.prompt}</legend>{q.options.map((option,j)=><label key={j}><input type="radio" name={"q"+i} value={j} required/> {option}</label>)}</fieldset>)}
      {data.score!==null && <p role="status">Score {data.score}%. Review your answers and try again.</p>}
      <button className="cq-primary" disabled={busy}>Submit quiz</button></form>}
  </section>
}

type Draft = {id:number; title:string; description:string; lessons:{id:number; type:string; title:string; duration_minutes:number; content_json:{body?:string}}[]};
function EditCourse({token,id,close}:Props & {id:number;close:(saved:boolean)=>void}){
  const [course,set]=useState<Draft|null>(null);
  const [error,fail]=useState("");
  const [busy,wait]=useState(false);
  useEffect(()=>{request<Draft>("/academy/studio/"+id,token).then(set).catch(e=>fail(errorMessage(e)))},[token,id]);
  const texts=course?.lessons.filter(l=>l.type==="text")??[];
  async function submit(event:FormEvent<HTMLFormElement>){
    event.preventDefault();
    const fields=new FormData(event.currentTarget);
    wait(true);fail("");
    try {
      await request("/academy/studio/"+id,token,{method:"PUT",body:{
        title:fields.get("title"),description:fields.get("description"),
        lessons:texts.map(l=>({id:l.id,title:fields.get("name"+l.id),body:fields.get("body"+l.id),duration_minutes:Number(fields.get("time"+l.id))}))
      }});
      close(true);
    }catch(e){fail(errorMessage(e))}finally{wait(false)}
  }
  return <form className="cq-form" onSubmit={submit}><h2>Edit course</h2>
    {error && <p role="alert">{error}</p>}
    {course && <><label>Course title<input name="title" defaultValue={course.title} required maxLength={160}/></label>
      <label>Description<textarea name="description" defaultValue={course.description} required maxLength={2000}/></label>
      {texts.map(l=><fieldset key={l.id}><legend>Reading lesson</legend>
        <label>Lesson title<input name={"name"+l.id} defaultValue={l.title} required maxLength={160}/></label>
        <label>Reading material<textarea name={"body"+l.id} required defaultValue={l.content_json?.body} maxLength={40000}/></label>
        <label>Minutes<input type="number" name={"time"+l.id} defaultValue={l.duration_minutes} min={1} max={600} required/></label>
      </fieldset>)}
      <button className="cq-primary" disabled={!texts.length||busy}>Save changes</button></>}
    <button type="button" onClick={()=>close(false)} disabled={busy}>Cancel</button></form>
}

export function Checkout({token,id,price}:Props & {id:number;price:string}){
  const [busy,set]=useState(false);
  const [error,fail]=useState("");
  async function buy(){
    set(true);fail("");
    try{
      const {url}=await request<{url:string}>("/academy/"+id+"/checkout",token,{method:"POST"});
      if(new URL(url).origin!=="https://checkout.stripe.com") throw Error("Unexpected checkout host");
      window.location.assign(url);
    }catch{set(false);fail("Checkout is unavailable. Check your enrollments before retrying or contact the academy.")}
  }
  return <><button className="cq-primary" disabled={busy} onClick={buy}>Pay {price} with Stripe</button>{error && <p role="alert">{error}</p>}</>
}
