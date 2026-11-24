<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quiz Arena | Admin</title>
<style>
:root {
    --navy:#102E49;
    --teal:#159EAE;
    --cyan:#35C7CF;
    --bg:#F4F7FB;
    --white:#fff;
    --muted:#718096;
    --border:#E5EAF0;
}
* {box-sizing:border-box}
body {margin:0;font-family:Arial,sans-serif;background:var(--bg);color:var(--navy)}
button,input,select {font:inherit}
button {cursor:pointer}
.hidden {display:none!important}
.login-wrap {min-height:100vh;display:grid;place-items:center;padding:20px}
.login-card {background:white;padding:38px;border-radius:18px;width:100%;max-width:420px;box-shadow:0 12px 40px #102e4915}
.logo {font-size:25px;font-weight:800;color:var(--navy);margin-bottom:8px}
.logo span {color:var(--teal)}
.subtitle {color:var(--muted);margin-bottom:28px}
.field {margin:16px 0}
label {display:block;font-size:13px;font-weight:700;margin-bottom:8px}
input,select {width:100%;padding:13px;border:1px solid var(--border);border-radius:9px;background:white;color:var(--navy)}
.btn {border:0;border-radius:9px;padding:12px 18px;background:var(--navy);color:white;font-weight:700}
.btn.teal {background:var(--teal)}
.btn.light {background:#E8F5F7;color:var(--navy)}
.btn.danger {background:#B83232}
button:disabled {opacity:.5;cursor:not-allowed}
#loginMessage,#message {font-size:13px;margin-top:14px;color:#B83232}
.layout {display:flex;min-height:100vh}
.sidebar {width:245px;background:var(--navy);color:white;padding:25px 16px;flex-shrink:0}
.brand {font-size:23px;font-weight:800;padding:5px 12px 32px}
.brand span {color:var(--cyan)}
.nav {width:100%;border:0;background:transparent;color:#DCE8F0;text-align:left;padding:14px 13px;border-radius:8px;margin:3px 0}
.nav.active,.nav:hover {background:#ffffff18;color:white}
.sidebar-bottom {margin-top:40px}
.main {flex:1;min-width:0}
.topbar {background:white;padding:19px 30px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border)}
.topbar h2 {margin:0;font-size:19px}
.content {padding:30px;max-width:1250px;margin:auto}
.section {display:none}
.section.active {display:block}
.heading {display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:22px}
.heading h1 {font-size:25px;margin:0}
.muted {color:var(--muted);font-size:13px}
.cards {display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:25px}
.card,.panel {background:white;border:1px solid var(--border);border-radius:13px;padding:22px}
.card small {color:var(--muted)}
.card strong {display:block;font-size:28px;margin-top:12px}
.panel {margin-bottom:20px}
.panel h3 {margin:0 0 18px}
.grid2 {display:grid;grid-template-columns:1fr 1fr;gap:20px}
.table-wrap {overflow:auto}
table {width:100%;border-collapse:collapse;min-width:600px}
th,td {padding:13px;text-align:left;border-bottom:1px solid var(--border);font-size:13px}
th {color:var(--muted);font-weight:700;background:#FAFBFD}
.badge {padding:5px 9px;border-radius:20px;background:#E8F5F7;color:#087F8C;font-size:11px}
.upload-box {border:2px dashed #C8D9E2;border-radius:12px;padding:28px;text-align:center;background:#FAFCFE}
.upload-box input {max-width:330px;margin:16px auto}
.actions {display:flex;gap:10px;flex-wrap:wrap}
@media(max-width:760px) {
 .sidebar {width:70px;padding:15px 7px}
 .brand {font-size:0;padding:10px}
 .brand:first-letter {font-size:23px}
 .nav {font-size:0;text-align:center}
 .nav:first-letter {font-size:19px}
 .content {padding:17px}
 .topbar {padding:15px}
 .grid2 {grid-template-columns:1fr}
}
</style>
</head>
<body>

<div id="loginScreen" class="login-wrap">
 <div class="login-card">
  <div class="logo">QUIZ <span>ARENA</span></div>
  <div class="subtitle">Administrator sign in</div>
  <form id="loginForm">
   <div class="field">
    <label>Phone number</label>
    <input id="phone" required placeholder="Admin phone number">
   </div>
   <div class="field">
    <label>Password</label>
    <input id="password" type="password" required placeholder="Your password">
   </div>
   <button class="btn" style="width:100%">Sign in</button>
   <div id="loginMessage"></div>
  </form>
 </div>
</div>

<div id="app" class="layout hidden">
 <aside class="sidebar">
  <div class="brand">QUIZ <span>ARENA</span></div>
  <button class="nav active" data-page="dashboard">▦ &nbsp; Dashboard</button>
  <button class="nav" data-page="categories">▤ &nbsp; Categories</button>
  <button class="nav" data-page="questions">☷ &nbsp; Questions</button>
  <button class="nav" data-page="competitions">◷ &nbsp; Competitions</button>
  <button class="nav" data-page="payments">◇ &nbsp; Payments</button>
  <button class="nav" data-page="users">♙ &nbsp; Users</button>
  <button class="nav" data-page="winners">★ &nbsp; Winners</button>
  <div class="sidebar-bottom">
   <button class="nav" id="logout">↪ &nbsp; Logout</button>
  </div>
 </aside>

 <main class="main">
  <header class="topbar">
   <h2 id="pageTitle">Dashboard</h2>
   <span id="adminName" class="muted">Administrator</span>
  </header>

  <div class="content">
   <div id="message"></div>

   <section class="section active" id="dashboard">
    <div class="heading"><div><h1>Dashboard</h1><p class="muted">Quiz Arena overview</p></div></div>
    <div class="cards" id="stats">
     <div class="card"><small>Loading overview</small><strong>...</strong></div>
    </div>
    <div class="panel">
     <h3>Quick actions</h3>
     <div class="actions">
      <button class="btn teal" onclick="showPage('questions')">Upload questions</button>
      <button class="btn light" onclick="showPage('categories')">View categories</button>
      <button class="btn light" onclick="showPage('competitions')">View competitions</button>
     </div>
    </div>
   </section>

   <section class="section" id="categories">
    <div class="heading"><div><h1>Categories</h1><p class="muted">Manage your question categories</p></div></div>
    <div class="panel">
     <h3>Create category</h3>
     <form id="categoryForm" class="grid2">
      <div class="field"><label>Category name</label><input id="catName" required></div>
      <div class="field"><label>Slug</label><input id="catSlug" required placeholder="national-exam"></div>
      <div class="field"><label>Description</label><input id="catDescription"></div>
      <div style="display:flex;align-items:end;padding-bottom:16px"><button class="btn teal">Create category</button></div>
     </form>
    </div>
    <div class="panel"><h3>Existing categories</h3><div class="table-wrap"><table><thead><tr><th>ID</th><th>Name</th><th>Slug</th><th>Status</th></tr></thead><tbody id="categoryRows"></tbody></table></div></div>
   </section>

   <section class="section" id="questions">
    <div class="heading"><div><h1>Question bank</h1><p class="muted">Upload and manage multiple-choice questions</p></div></div>
    <div class="panel">
     <h3>Upload questions (CSV / Excel)</h3>
     <p class="muted">Choose the category ID for each question in your spreadsheet. Maximum 500 questions per upload.</p>
     <div class="upload-box">
      <p><strong>Select your question file</strong></p>
      <input id="questionFile" type="file" accept=".csv,.xlsx">
      <div class="actions" style="justify-content:center">
       <button class="btn teal" id="uploadBtn">Upload questions</button>
       <button class="btn light" id="templateBtn">Download CSV template</button>
      </div>
      <p id="uploadResult" class="muted"></p>
     </div>
    </div>
    <div class="panel">
     <h3>Browse questions</h3>
     <div class="field"><label>Filter by category</label><select id="questionCategory"><option value="">All categories</option></select></div>
     <div class="table-wrap"><table><thead><tr><th>ID</th><th>Question</th><th>Category ID</th><th>Difficulty</th></tr></thead><tbody id="questionRows"></tbody></table></div>
    </div>
   </section>

  
  
  
<section class="section" id="competitions">
 <div class="heading">
  <div>
   <h1>Competitions</h1>
   <p class="muted">Create and manage competitions</p>
  </div>
 </div>

 <div class="panel">
  <h3>Create new competition</h3>
  <form id="competitionForm" class="grid2">

   <div class="field">
    <label>Competition title</label>
    <input id="compTitle" required placeholder="General Knowledge Competition">
   </div>

   <div class="field">
    <label>Category</label>
    <select id="compCategory" required></select>
   </div>

   <div class="field">
    <label>Start date and time</label>
    <input id="compStart" type="datetime-local" required>
   </div>

   <div class="field">
    <label>End date and time</label>
    <input id="compEnd" type="datetime-local" required>
   </div>

   <div class="field">
    <label>Quiz duration (minutes)</label>
    <input id="compDuration" type="number" value="30" min="1" required>
   </div>

   <div class="field">
    <label>Number of questions</label>
    <input id="compQuestions" type="number" value="60" min="1" required>
   </div>

   <div class="field">
    <label>Entry fee</label>
    <input value="100 ETB" disabled>
   </div>

   <div class="field">
    <label>Initial status</label>
    <input value="Draft (not visible to users)" disabled>
   </div>

   <div class="field" style="grid-column:1/-1">
    <label>Description</label>
    <input id="compDescription" placeholder="Competition details">
   </div>

   <div>
    <button class="btn teal" type="submit">Create competition</button>
   </div>
  </form>
 </div>

 <div class="panel">
  <h3>Existing competitions</h3>
  <div class="table-wrap">
   <table>
    <thead>
     <tr>
      <th>ID</th><th>Title</th><th>Category</th>
      <th>Status</th><th>Entry fee</th><th>Action</th>
     </tr>
    </thead>
    <tbody id="competitionRows"></tbody>
   </table>
  </div>
 </div>
</section>


   <section class="section" id="payments">
    <div class="heading"><div><h1>Payments</h1><p class="muted">Review and approve payment requests</p></div></div>
    <div class="panel"><div class="table-wrap"><table><thead><tr><th>ID</th><th>User</th><th>Reference</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody id="paymentRows"></tbody></table></div></div>
   </section>

   <section class="section" id="users">
    <div class="heading"><div><h1>Users</h1><p class="muted">Registered Quiz Arena users</p></div></div>
    <div class="panel"><div class="table-wrap"><table><thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Role</th></tr></thead><tbody id="userRows"></tbody></table></div></div>
   </section>

   <section class="section" id="winners">
    <div class="heading"><div><h1>Winners</h1><p class="muted">Competition winners</p></div></div>
    <div class="panel"><div class="table-wrap"><table><thead><tr><th>Competition</th><th>User</th><th>Position</th><th>Score</th><th>Prize</th></tr></thead><tbody id="winnerRows"></tbody></table></div></div>
   </section>
  </div>
 </main>
</div>

<script>
const API = '/api';
let token = localStorage.getItem('quiz_admin_token');
let currentUser = null;

async function api(path, options = {}) {
 const headers = {'Accept':'application/json', ...(options.headers || {})};
 if (token) headers.Authorization = 'Bearer ' + token;
 if (options.body && !(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';
 const response = await fetch(API + path, {...options, headers});
 const data = await response.json().catch(() => ({}));
 if (!response.ok) throw new Error(data.message || 'Request failed: ' + response.status);
 return data;
}

function rows(data) {
 if (Array.isArray(data)) return data;
 if (data && Array.isArray(data.data)) return data.data;
 if (data && data.data && Array.isArray(data.data.data)) return data.data.data;
 return [];
}

function safe(value) {
 return String(value ?? '').replace(/[&<>"']/g, c => ({
  '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
 }[c]));
}

function notify(message, error=false) {
 const el = document.getElementById('message');
 el.textContent = message;
 el.style.color = error ? '#B83232' : '#087F8C';
}

async function login(phone, password) {
 const result = await api('/login', {
  method:'POST',
  body:JSON.stringify({phone,password})
 });
 if (result.user?.role !== 'admin') throw new Error('This account does not have administrator access.');
 token = result.token;
 currentUser = result.user;
 localStorage.setItem('quiz_admin_token', token);
 document.getElementById('adminName').textContent = currentUser.name || 'Administrator';
 document.getElementById('loginScreen').classList.add('hidden');
 document.getElementById('app').classList.remove('hidden');
 await loadDashboard();
}

document.getElementById('loginForm').addEventListener('submit', async e => {
 e.preventDefault();
 const message = document.getElementById('loginMessage');
 message.textContent = 'Signing in...';
 try {
  await login(document.getElementById('phone').value, document.getElementById('password').value);
 } catch (error) {
  message.textContent = error.message;
 }
});

async function loadDashboard() {
 try {
  const d = await api('/admin/dashboard');
  const values = d.stats || d.data || d;
  const preferred = ['users','total_users','categories','total_categories','questions','total_questions','payments','pending_payments'];
  const labels = ['Users','Categories','Questions','Payments'];
  const nums = [
   values.total_users ?? values.users_count ?? values.users,
   values.total_categories ?? values.categories_count ?? values.categories,
   values.total_questions ?? values.questions_count ?? values.questions,
   values.pending_payments ?? values.payments_count ?? values.payments
  ];
  document.getElementById('stats').innerHTML = labels.map((label,i)=>
   `<div class="card"><small>${label}</small><strong>${safe(nums[i] ?? '—')}</strong></div>`
  ).join('');
 } catch(e) {
  document.getElementById('stats').innerHTML = '<div class="card">Dashboard statistics unavailable. Other sections may still work.</div>';
 }
 await Promise.allSettled([loadCategories(),loadCompetitionCategories(),loadQuestions(),loadCompetitions(),loadPayments(),loadUsers(),loadWinners()]);
}

function showPage(page) {
 document.querySelectorAll('.section').forEach(x=>x.classList.remove('active'));
 document.getElementById(page).classList.add('active');
 document.querySelectorAll('.nav[data-page]').forEach(x=>x.classList.toggle('active',x.dataset.page===page));
 document.getElementById('pageTitle').textContent = page.charAt(0).toUpperCase()+page.slice(1);
}

document.querySelectorAll('.nav[data-page]').forEach(btn=>btn.addEventListener('click',()=>showPage(btn.dataset.page)));

async function loadCategories() {
 const d = await api('/admin/categories');
 const list = rows(d.categories ?? d);
 document.getElementById('categoryRows').innerHTML = list.map(c=>
  `<tr><td>${safe(c.id)}</td><td>${safe(c.name)}</td><td>${safe(c.slug)}</td><td><span class="badge">${c.is_active ? 'Active':'Inactive'}</span></td></tr>`
 ).join('') || '<tr><td colspan="4">No categories found.</td></tr>';
 const select = document.getElementById('questionCategory');
 const selected = select.value;
 select.innerHTML = '<option value="">All categories</option>' + list.map(c=>
  `<option value="${safe(c.id)}">${safe(c.name)} (ID: ${safe(c.id)})</option>`
 ).join('');
 select.value = selected;
}

document.getElementById('categoryForm').addEventListener('submit', async e=>{
 e.preventDefault();
 try {
  await api('/admin/categories',{method:'POST',body:JSON.stringify({
   name:document.getElementById('catName').value,
   slug:document.getElementById('catSlug').value,
   description:document.getElementById('catDescription').value
  })});
  notify('Category created successfully.');
  e.target.reset();
  await loadCategories();
 } catch(err) {notify(err.message,true);}
});

async function loadQuestions() {
 const category = document.getElementById('questionCategory').value;
 const d = await api('/admin/questions' + (category ? '?category_id='+encodeURIComponent(category):''));
 const list = rows(d.questions ?? d);
 document.getElementById('questionRows').innerHTML = list.map(q=>
  `<tr><td>${safe(q.id)}</td><td>${safe(q.question_text)}</td><td>${safe(q.category_id)}</td><td>${safe(q.difficulty)}</td></tr>`
 ).join('') || '<tr><td colspan="4">No questions found.</td></tr>';
}
document.getElementById('questionCategory').addEventListener('change',()=>loadQuestions().catch(e=>notify(e.message,true)));

document.getElementById('uploadBtn').addEventListener('click', async ()=>{
 const file = document.getElementById('questionFile').files[0];
 const output = document.getElementById('uploadResult');
 if (!file) {output.textContent='Please select a CSV or XLSX file.';return;}
 const form = new FormData();
 form.append('file',file);
 output.textContent='Uploading...';
 try {
  const result = await api('/admin/questions/import',{method:'POST',body:form});
  output.textContent = `${result.imported_count ?? 0} questions imported. ${(result.errors || []).join(' | ')}`;
  await loadQuestions();
 } catch(e) {output.textContent=e.message;}
});

document.getElementById('templateBtn').addEventListener('click',()=>{
 const csv = [
  'category_id,question_text,option_a,option_b,option_c,option_d,correct_option,explanation,difficulty',
  '1,"What is 2 + 2?","3","4","5","6","B","Basic addition","easy"'
 ].join('\r\n');
 const blob = new Blob([csv],{type:'text/csv;charset=utf-8;'});
 const url = URL.createObjectURL(blob);
 const a = document.createElement('a');
 a.href=url;a.download='quiz_arena_questions_template.csv';a.click();
 URL.revokeObjectURL(url);
});

async function loadCompetitions() {
 const d = await api('/admin/competitions');
 const list = rows(d.competitions ?? d);

 document.getElementById('competitionRows').innerHTML = list.map(c =>
  `<tr>
    <td>${safe(c.id)}</td>
    <td>${safe(c.title)}</td>
    <td>${safe(c.category?.name || c.category_id)}</td>
    <td>${safe(c.status)}</td>
    <td>${safe(c.entry_fee)} ETB</td>
  </tr>`
 ).join('') || '<tr><td colspan="5">No competitions found.</td></tr>';
}

async function loadCompetitionCategories() {
 const d = await api('/admin/categories');
 const list = rows(d.categories ?? d);

 document.getElementById('compCategory').innerHTML =
  '<option value="">Select category</option>' +
  list.map(c =>
   `<option value="${safe(c.id)}">${safe(c.name)}</option>`
  ).join('');
}

document.getElementById('competitionForm').addEventListener('submit', async e => {
 e.preventDefault();

 try {
  const result = await api('/admin/competitions', {
   method: 'POST',
   body: JSON.stringify({
    category_id: Number(document.getElementById('compCategory').value),
    title: document.getElementById('compTitle').value,
    description: document.getElementById('compDescription').value,
    starts_at: document.getElementById('compStart').value,
    ends_at: document.getElementById('compEnd').value,
    duration_minutes: Number(document.getElementById('compDuration').value),
    total_questions: Number(document.getElementById('compQuestions').value)
   })
  });

  notify(result.message || 'Competition created!');
  e.target.reset();
  document.getElementById('compDuration').value = 30;
  document.getElementById('compQuestions').value = 60;

  await loadCompetitions();
 } catch (error) {
  notify(error.message, true);
 }
});

async function loadPayments() {
 const d=await api('/admin/payments');
 const list=rows(d.payments ?? d);
 document.getElementById('paymentRows').innerHTML=list.map(p=>
  `<tr><td>${safe(p.id)}</td><td>${safe(p.user?.name || p.user_id)}</td><td>${safe(p.reference)}</td><td>${safe(p.amount)}</td><td>${safe(p.status)}</td><td>${p.status==='pending'?`<button class="btn teal" onclick="paymentAction(${Number(p.id)},'approve')">Approve</button> <button class="btn danger" onclick="paymentAction(${Number(p.id)},'reject')">Reject</button>`:'—'}</td></tr>`
 ).join('') || '<tr><td colspan="6">No payments found.</td></tr>';
}
async function paymentAction(id,action) {
 if (!confirm(`Are you sure you want to ${action} this payment?`)) return;
 try {
  await api(`/admin/payments/${id}/${action}`,{method:'POST',body:JSON.stringify({})});
  notify('Payment updated.');
  await loadPayments();
 } catch(e) {notify(e.message,true);}
}

async function loadUsers() {
 const d=await api('/admin/users');
 const list=rows(d.users ?? d);
 document.getElementById('userRows').innerHTML=list.map(u=>
  `<tr><td>${safe(u.id)}</td><td>${safe(u.name)}</td><td>${safe(u.phone)}</td><td>${safe(u.role)}</td></tr>`
 ).join('') || '<tr><td colspan="4">No users found.</td></tr>';
}
async function loadWinners() {
 const d=await api('/admin/winners');
 const list=rows(d.winners ?? d);
 document.getElementById('winnerRows').innerHTML=list.map(w=>
  `<tr><td>${safe(w.competition?.title || w.competition_id)}</td><td>${safe(w.user?.name || w.user_id)}</td><td>${safe(w.position)}</td><td>${safe(w.final_score)}</td><td>${safe(w.prize_description)}</td></tr>`
 ).join('') || '<tr><td colspan="5">No winners found.</td></tr>';
}

document.getElementById('logout').addEventListener('click',async()=>{
 try {await api('/logout',{method:'POST'});} catch(e){}
 localStorage.removeItem('quiz_admin_token');
 token=null;location.reload();
});

async function start() {
 if (!token) return;
 try {
  const d=await api('/me');
  if (d.user?.role !== 'admin') throw new Error('Not an admin account');
  currentUser=d.user;
  document.getElementById('adminName').textContent=currentUser.name || 'Administrator';
  document.getElementById('loginScreen').classList.add('hidden');
  document.getElementById('app').classList.remove('hidden');
  await loadDashboard();
 } catch(e) {
  localStorage.removeItem('quiz_admin_token');
  token=null;
 }
}
start();
</script>
</body>
</html>
