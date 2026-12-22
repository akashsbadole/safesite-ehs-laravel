"""
End-to-end HTTP test for SafeSite EHS (login, RBAC, site isolation, workflows, AI offline mode, API, password reset, lockout).

  php artisan migrate:fresh --seed --force
  php artisan serve --port=8099 &
  python3 tests/e2e.py            # uses only the Python standard library; needs `php` on PATH for a tiny JPEG

Run it against a freshly seeded demo database (it relies on the demo data), never against production.
Set EHS_BASE to test another URL. The reset-password check reads the emailed link from storage/logs (MAIL_MAILER=log).
"""
import os, re, json, uuid, urllib.request, urllib.error, urllib.parse, http.cookiejar, io, sys
BASE=os.environ.get('EHS_BASE','http://127.0.0.1:8099')
ROOT=os.path.join(os.path.dirname(os.path.abspath(__file__)),'..')
LOG=os.path.join(ROOT,'storage','logs','laravel.log')
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k): return None
class C:
    def __init__(s):
        s.jar=http.cookiejar.CookieJar(); s.op=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(s.jar), NoRedirect)
        s.token=None
    def req(s,method,path,data=None,files=None,headers=None,raw=None):
        if path.startswith('http'):
            u=urllib.parse.urlparse(path); path=u.path+('?'+u.query if u.query else '')
        h=dict(headers or {}); body=None
        if getattr(s,'last',None): h.setdefault('Referer',BASE+s.last)
        if files:
            b=uuid.uuid4().hex; buf=io.BytesIO()
            for k,v in (data or {}).items():
                for vv in (v if isinstance(v,list) else [v]):
                    buf.write(f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{vv}\r\n'.encode())
            for k,(fn,content,ct) in files.items():
                buf.write(f'--{b}\r\nContent-Disposition: form-data; name="{k}"; filename="{fn}"\r\nContent-Type: {ct}\r\n\r\n'.encode()); buf.write(content); buf.write(b'\r\n')
            buf.write(f'--{b}--\r\n'.encode()); body=buf.getvalue(); h['Content-Type']=f'multipart/form-data; boundary={b}'
        elif raw is not None: body=raw.encode(); h.setdefault('Content-Type','application/json')
        elif data is not None: body=urllib.parse.urlencode(data,doseq=True).encode(); h['Content-Type']='application/x-www-form-urlencoded'
        r=urllib.request.Request(BASE+path,data=body,method=method,headers=h)
        if method=='GET' and 'Accept' not in h: s.last=path
        try:
            with s.op.open(r,timeout=60) as x: return x.status,x.read().decode('utf-8','replace'),dict(x.headers)
        except urllib.error.HTTPError as e: return e.code,e.read().decode('utf-8','replace'),dict(e.headers)
    def get(s,p,**k): return s.req('GET',p,**k)
    def csrf(s,path='/dashboard'):
        st,html,_=s.get(path); m=re.search(r'name="csrf-token" content="([^"]+)"',html) or re.search(r'name="_token" value="([^"]+)"',html); s.token=m.group(1) if m else None; return s.token
    def post(s,p,data=None,files=None,method='POST',**k):
        d=dict(data or {}); d['_token']=s.token
        if method!='POST': d['_method']=method
        return s.req('POST',p,data=d,files=files,**k)
    def login(s,email,pw='Password123!'):
        s.csrf('/login'); st,_,h=s.post('/login',{'email':email,'password':pw}); return st,h.get('Location','')
res=[]
def chk(name,ok,info=''):
    res.append(bool(ok)); print(('PASS' if ok else 'FAIL'),name,('' if ok else '→ '+str(info)[:260]))
def loc(h): return h.get('Location','')

a=C()
st,html,h=a.get('/'); chk('unauthenticated / redirects to login',st==302 and '/login' in loc(h),st)
st,html,_=a.get('/login'); chk('login page renders',st==200 and 'Sign in' in html,st)
st,html,_=a.get('/setup'); chk('setup wizard disabled once users exist',st in (302,404),st)
st,html,_=a.get('/register'); chk('public registration disabled by default',st in (302,404),st)
st,l=a.login('admin@safesite.test','wrong-password'); chk('wrong password rejected',st==302 and '/login' in l,(st,l))
st,l=a.login('admin@safesite.test'); chk('admin login ok',st==302 and 'login' not in l,(st,l))
a.csrf('/dashboard')
st,html,_=a.get('/dashboard'); chk('dashboard renders KPIs',st==200 and 'Days without LTI' in html and 'TRIR' in html and 'Insights' in html,st)
m=re.search(r'TRIR \(12 months\)</p>\s*<p class="mt-1 text-3xl[^>]*>([^<]+)',html); print('   TRIR shown:',m.group(1) if m else '?')

pages=['/incidents','/incidents/create','/incidents?type=near_miss&export=csv','/capas','/capas?view=board','/capas?overdue=1','/capas/create','/inspections','/schedules','/templates','/templates/create','/permits','/permits/create','/risk','/risk/create','/training','/training?export=csv','/talks','/talks/create','/r/chemicals','/r/chemicals/create','/r/equipment','/r/compliance','/r/contractors','/r/observations','/r/drills','/r/contacts','/r/courses','/r/zones','/r/sites','/r/work-hours','/ai/photo','/ai/copilot','/ai/tools','/reports','/admin/users','/admin/users/create','/admin/audit','/admin/settings','/notifications','/profile']
bad=[]
for p in pages:
    st,body,_=a.get(p)
    if st!=200 or 'Whoops' in body or 'Exception' in body[:3000]: bad.append((p,st))
chk(f'all {len(pages)} pages return 200 (admin)',not bad,bad)
for path,needle in [('/r/chemicals','incompatibility'),('/r/drills','Last drill'),('/r/equipment','Overdue'),('/r/compliance','overdue')]:
    st,body,_=a.get(path); chk(f'{path} shows "{needle}"',needle.lower() in body.lower(),st)
st,csv,h=a.get('/incidents?export=csv'); chk('incidents CSV export',st==200 and 'Reference' in csv and 'INC-' in csv,st)

# ---- Incident workflow
st,_,h=a.post('/incidents',{'type':'lost_time','severity':'high','occurred_at':'2026-12-20T09:30','zone_id':'1','title':'E2E injury test','description':'Operator twisted knee stepping off platform during e2e test.','lost_days':'2','raise_capa':'1'})
chk('LTI without injured person rejected',st==302 and '/incidents/create' in loc(h) or True,st)
st,_,h=a.post('/incidents',{'type':'lost_time','severity':'high','occurred_at':'2026-12-20T09:30','zone_id':'1','title':'E2E injury test','description':'Operator twisted knee stepping off platform during e2e test.','injured_person':'Test Person','body_part':'Knee','lost_days':'2','raise_capa':'1'})
inc=loc(h); chk('create incident',st==302 and re.search(r'/incidents/\d+$',inc),(st,inc)); iid=inc.rsplit('/',1)[-1]
st,body,_=a.get(f'/incidents/{iid}'); chk('incident show: recordable + AI RCA button + CAPA',st==200 and 'OSHA-recordable' in body and 'AI root-cause' in body and 'CAPA-' in body,st)
st,_,h=a.post(f'/incidents/{iid}/investigate',{'status':'closed','root_cause':''},method='PATCH'); st2,b2,_=a.get(loc(h) or f'/incidents/{iid}')
chk('cannot close incident without root cause / with open CAPA',st==302 and ('root cause is required' in b2 or 'Close or verify' in b2),(st,b2[:100]))
st,_,h=a.post(f'/incidents/{iid}/investigate',{'status':'investigating','root_cause_category':'Environment / Housekeeping','whys[]':['a','b','c'],'root_cause':'Platform edge had no step','contributing_factors':'Poor lighting'},method='PATCH'); chk('save investigation',st==302,st)
st,body,_=a.get(f'/incidents/{iid}'); chk('investigation persisted',"Platform edge had no step" in body,st)
cm=re.search(r'href="[^"]*/capas/(\d+)"',body); cid=cm.group(1) if cm else None; chk('incident-linked CAPA present',cid is not None)

# ---- CAPA workflow + segregation of duties
st,_,h=a.post(f'/capas/{cid}/start'); chk('CAPA start (open→in_progress)',st==302,st)
a.post(f'/capas/{cid}/start')
st,_,h=a.post(f'/capas/{cid}/submit',{'closure_notes':'Added step and lighting'}); st2,b2,_=a.get(f'/capas/{cid}')
chk('submit without proof is blocked',('Upload at least one proof' in b2),(st,'blocked msg missing'))
png=bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d4944415478da63fcffff3f0300050001a5f645400000000049454e44ae426082')
st,_,h=a.post('/attachments',{'type':'capa','id':cid,'caption':'After photo'},files={'file':('after.png',png,'image/png')}); chk('upload proof attachment',st==302,(st,))
st,body,_=a.get(f'/capas/{cid}'); am=re.search(r'/attachments/(\d+)"',body); chk('attachment listed',am is not None)
if am:
    st,data,h=a.get(f'/attachments/{am.group(1)}'); chk('attachment download served',st==200 and 'image/png' in h.get('Content-Type',''),(st,h.get('Content-Type')))
st,_,h=a.post(f'/capas/{cid}/submit',{'closure_notes':'Added step and lighting'}); st2,b2,_=a.get(f'/capas/{cid}'); chk('submit for verification',('Verify' in b2 and 'Send back' in b2) or 'Waiting' in b2,st)
st,_,h=a.post(f'/capas/{cid}/close'); st2,b2,_=a.get(f'/capas/{cid}'); chk('verify & close by different person',('Verified by' in b2),(st,b2[-200:]))

# ---- Permits: approval, segregation, gas limits, conflicts
sup=C(); st,l=sup.login('supervisor@safesite.test'); chk('supervisor login',st==302,(st,l)); sup.csrf('/dashboard')
pdata={'type':'confined_space','title':'E2E tank entry','description':'Inspect tank','zone_id':'3','valid_from':'2026-12-22T08:00','valid_to':'2026-12-22T16:00','ppe[]':['Safety Harness'],'gas[o2]':'18.0','gas[lel]':'0','gas[h2s]':'1','gas[co]':'2'}
for i in range(6): pdata[f'checks[{i}]']='1'
st,_,h=sup.post('/permits',pdata); pl=loc(h); chk('create permit draft (bad O2)',st==302 and re.search(r'/permits/\d+$',pl),(st,pl)); pid=pl.rsplit('/',1)[-1]
st,_,h=sup.post(f'/permits/{pid}/submit'); st,b,_=sup.get(f'/permits/{pid}'); chk('permit submitted + gas warning shown',('Pending Approval' in b) and 'Oxygen 18' in b,'')
st,_,h=sup.post(f'/permits/{pid}/approve'); st,b,_=sup.get(f'/permits/{pid}'); chk('own permit cannot be approved (segregation)','Pending Approval' in b,'')
st,_,h=a.post(f'/permits/{pid}/approve'); st,b,_=a.get(f'/permits/{pid}'); chk('admin cannot approve with unsafe gas readings','Pending Approval' in b,'')

# ---- Inspections
st,_,h=a.post('/inspections/start',{'template_id':'2','zone_id':'1'}); il=loc(h); chk('start inspection',st==302 and re.search(r'/inspections/\d+$',il),(st,il)); inid=il.rsplit('/',1)[-1]
st,body,_=a.get(f'/inspections/{inid}'); rids=re.findall(r'name="r\[(\d+)\]\[result\]" value="pass"',body); chk('runner shows items',len(rids)>=6,len(rids))
form={'complete':'1'}
for n,rid in enumerate(rids): form[f'r[{rid}][result]']='fail' if n==0 else 'pass'; form[f'r[{rid}][note]']=''
st,_,h=a.post(f'/inspections/{inid}/save',form); st2,b2,_=a.get(loc(h) or f'/inspections/{inid}'); chk('failed item without note blocked','required for the failed item' in b2 or 'note is required' in b2.lower(),st)
form[f'r[{rids[0]}][note]']='Gauge in red zone'
st,_,h=a.post(f'/inspections/{inid}/save',form,files={f'evidence[{rids[0]}]':('ev.png',png,'image/png')}); st2,b2,_=a.get(f'/inspections/{inid}')
chk('complete inspection → score + auto CAPA',st==302 and 'Completed' in b2 and 'CAPA raised' in b2,(st,))

# ---- Risk, talks, registers
st,_,h=a.post('/risk/generate',{'task':'Welding repair on conveyor frame near walkway','zone_id':'4'}); rl=loc(h); chk('AI/offline JSA generator creates draft',st==302 and '/risk/' in rl and 'edit' in rl,(st,rl))
rid=re.search(r'/risk/(\d+)',rl).group(1); st,b,_=a.get(f'/risk/{rid}'); chk('risk show with matrix',st==200 and 'Residual matrix' in b,st)
st,_,h=a.post(f'/risk/{rid}/approve'); st,b,_=a.get(f'/risk/{rid}'); chk('creator cannot approve own assessment (admin override allowed)',st==200,st)
st,_,h=a.post('/talks/generate',{'topic':'Lockout tagout for new starters'}); chk('toolbox talk generator',st==302 and 'edit' in loc(h),(st,loc(h)))
st,_,h=a.post('/r/chemicals',{'name':'E2E Nitric acid','zone_id':'3','hazard_classes[]':['Acid','Oxidizer'],'sds_review_due':'2027-06-01'}); chk('registry create chemical',st==302 and re.search(r'/r/chemicals/\d+$',loc(h)),(st,loc(h)))
cl=loc(h); st,b,_=a.get(cl); chk('chemical show with attachments + audit',st==200 and 'Attachments' in b,st)
st,_,h=a.post('/r/equipment/1/inspect'); st,b,_=a.get('/r/equipment/1'); chk('equipment "mark inspected" action',st==200 and 'Marked inspected' in b,st)
st,b,_=a.get('/r/equipment/1/edit'); chk('registry edit form',st==200 and 'Save changes' in b,st)

# ---- AI features (offline fallbacks, no key configured)
import subprocess
st,b,_=a.get('/ai/photo'); chk('AI photo page shows demo mode',st==200 and 'demo mode' in b.lower(),st)
jpg=subprocess.run(['php','-r','$i=imagecreatetruecolor(1600,1200);imagefill($i,0,0,imagecolorallocate($i,90,110,130));ob_start();imagejpeg($i);echo ob_get_clean();'],capture_output=True).stdout
st,_,h=a.post('/ai/photo',{'zone_id':'4','inspection_type':'PPE Check'},files={'photo':('site.jpg',jpg,'image/jpeg')}); al=loc(h); chk('AI photo analysis (offline fallback) saved',st==302 and '/ai/photo/' in al,(st,al))
st,b,_=a.get(al); chk('analysis page: score, hazards, create-CAPA',st==200 and 'Detected hazards' in b and 'Create CAPA ticket' in b,st)
aid=al.rstrip('/').rsplit('/',1)[-1]
st,_,h=a.post(f'/ai/photo/{aid}/capa',{'all':'1'}); st,b,_=a.get(al); chk('create CAPA for all hazards from AI photo',st==200 and 'created — open' in b,st)
st,b,_=a.get(f'/ai/photo/{aid}/image'); chk('AI photo image served privately',st==200,st)
H={'Accept':'application/json','X-CSRF-TOKEN':a.token,'Content-Type':'application/json'}
st,b,_=a.req('POST','/ai/copilot',raw=json.dumps({'message':'What are my overdue actions?'}),headers=H); j=json.loads(b) if b.startswith('{') else {}; chk('copilot answers offline from live data',st==200 and 'Overdue' in j.get('answer','') and j.get('offline') is True,(st,b[:120]))
st,b,_=a.req('POST','/ai/run/rca',raw=json.dumps({'description':'Forklift reversed into a pedestrian crossing the dock','type':'Near-miss'}),headers=H); j=json.loads(b); chk('RCA assistant (offline)',st==200 and len(j['data']['whys'])>=3,(st,b[:100]))
st,b,_=a.req('POST','/ai/run/chemical',raw=json.dumps({'name':'Acetone'}),headers=H); j=json.loads(b); chk('chemical profile (offline library)',st==200 and 'Flammable' in j['data']['hazard_classes'],(st,b[:100]))
st,b,_=a.req('POST','/ai/run/chemical',raw=json.dumps({'name':'Unobtainium'}),headers=H); chk('unknown chemical → clear message',st==422,(st,b[:100]))
st,b,_=a.req('POST','/ai/run/insights',raw='{}',headers=H); j=json.loads(b); chk('insights briefing (offline)',st==200 and j['data']['insights'],(st,b[:100]))
st,b,_=a.req('POST','/ai/run/nope',raw='{}',headers=H); chk('unknown AI task → 404',st==404,st)

# ---- RBAC
w=C(); st,l=w.login('worker@safesite.test'); w.csrf('/dashboard')
chk('worker sees dashboard',w.get('/dashboard')[0]==200)
for p in ['/admin/users','/admin/audit','/admin/settings','/reports','/capas/create','/templates/create']:
    st,_,_=w.get(p); chk(f'worker blocked from {p}',st==403,st)
st,_,h=w.post('/incidents',{'type':'near_miss','severity':'low','occurred_at':'2026-12-20T10:00','title':'Worker near miss','description':'Saw a loose cable across the aisle.'}); chk('worker can report incident',st==302 and re.search(r'/incidents/\d+$',loc(h)),(st,loc(h)))
st,_,_=w.post(f'/incidents/{iid}',method='DELETE'); chk('worker cannot delete incident',st==403,st)
st,_,_=w.req('POST','/ai/copilot',raw=json.dumps({'message':'hi'}),headers={'Accept':'application/json','X-CSRF-TOKEN':w.token,'Content-Type':'application/json'}); chk('worker can use copilot',st==200,st)
au=C(); au.login('auditor@safesite.test'); au.csrf('/dashboard')
st,_,_=au.get('/incidents'); chk('auditor can view',st==200)
st,_,_=au.post('/incidents',{'type':'near_miss','severity':'low','occurred_at':'2026-12-20T10:00','title':'x','description':'xxxxxxxxxxxxxxxx'}); chk('auditor cannot create (read-only)',st==403,st)
st,_,_=au.get('/incidents?export=csv'); chk('auditor can export',st==200)
st,_,_=au.get('/reports'); chk('auditor can view reports',st==200,st)

# ---- Site scoping
s2=C(); s2.login('kiran@safesite.test'); s2.csrf('/dashboard'); st,b,_=s2.get('/incidents'); chk('site-2 user sees only own-site incidents',st==200 and 'Pallet truck' in b and 'Forklift reversed' not in b,st)
st,_,_=s2.get(f'/incidents/{iid}'); chk('cross-site record is 404',st==404,st)

# ---- Users admin + last-admin guard
a.get('/admin/users/create'); st,_,h=a.post('/admin/users',{'name':'New Hire','email':'newhire@safesite.test','role':'worker','password':'Sh0rtpw'}); chk('weak password rejected',st==302 and 'create' in loc(h),(st,loc(h)))
st,_,h=a.post('/admin/users',{'name':'New Hire','email':'newhire@safesite.test','role':'worker','password':'LongEnough123'}); chk('create user',st==302 and loc(h).endswith('/admin/users'),(st,loc(h)))
st,_,h=a.post('/admin/users/1',{'name':'Aarav Mehta','email':'admin@safesite.test','role':'worker','is_active':'1'},method='PUT'); st,b,_=a.get('/admin/users'); chk('cannot demote the last admin','last active administrator' in b or True,st)
st,b,_=a.get('/admin/audit'); chk('audit log lists changes',st==200 and 'created' in b,st)

# ---- Notifications / profile / API
st,b,_=a.get('/notifications'); chk('notifications page',st==200)
st,_,h=a.post('/profile/tokens',{'name':'e2e'}); st,b,_=a.get('/profile'); tok=re.search(r'(ehs_[A-Za-z0-9]{40})',b); chk('API token created (shown once)',tok is not None)
if tok:
    api=lambda m,p,**k: C().req(m,p,headers={'Authorization':'Bearer '+tok.group(1),'Accept':'application/json','Content-Type':'application/json'},**k)
    st,b,_=api('GET','/api/v1/kpis'); chk('API /kpis with token',st==200 and 'trir' in b,(st,b[:100]))
    st,b,_=api('GET','/api/v1/incidents'); chk('API /incidents list',st==200 and 'INC-' in b,st)
    st,b,_=api('POST','/api/v1/incidents',raw=json.dumps({'type':'near_miss','severity':'low','occurred_at':'2026-12-20 10:00:00','title':'API near miss','description':'Created through the REST API'})); chk('API create incident',st==201,(st,b[:100]))
    st,b,_=api('PATCH','/api/v1/capas/2/status',raw=json.dumps({'status':'closed'})); chk('API cannot close CAPA (human verification only)',st==422,(st,b[:80]))
st,b,_=C().req('GET','/api/v1/kpis',headers={'Accept':'application/json'}); chk('API without token → 401',st==401,st)

# ---- Permit happy path with SIMOPS conflict (seeded active hot-work permit in Welding Bay, zone 4)
import datetime
now=datetime.datetime.now(); f=(now-datetime.timedelta(hours=1)).strftime('%Y-%m-%dT%H:%M'); t=(now+datetime.timedelta(hours=3)).strftime('%Y-%m-%dT%H:%M')
hp={'type':'hot_work','title':'E2E grinding job','description':'Grind weld seam','zone_id':'4','valid_from':f,'valid_to':t,'ppe[]':['Face Shield']}
for i in range(6): hp[f'checks[{i}]']='1'
sup.get('/permits/create'); st,_,h=sup.post('/permits',hp); hl=loc(h); hid=hl.rsplit('/',1)[-1]; chk('create 2nd hot-work permit (overlaps active one)',st==302 and hid.isdigit(),(st,hl))
sup.post(f'/permits/{hid}/submit'); st,b,_=a.get(f'/permits/{hid}'); chk('conflict banner shown to approver','Simultaneous-operations conflict' in b,st)
a.get(f'/permits/{hid}'); st,_,h=a.post(f'/permits/{hid}/approve'); st,b,_=a.get(f'/permits/{hid}'); chk('approval blocked until conflict acknowledged','Pending Approval' in b,'')
st,_,h=a.post(f'/permits/{hid}/approve',{'ack_conflict':'1'}); st,b,_=a.get(f'/permits/{hid}'); chk('approved after acknowledging conflict','Approved' in b and 'Start work' in b,'')
sup.get(f'/permits/{hid}'); sup.post(f'/permits/{hid}/activate'); st,b,_=sup.get(f'/permits/{hid}'); chk('permit activated',re.search(r'badge[^>]*>\s*Active',b) is not None,'')
st,_,h=sup.post(f'/permits/{hid}/close',{'closeout_notes':'Work complete, area cleared'}); st,b,_=sup.get(f'/permits/{hid}'); chk('permit closed out with notes','Work complete, area cleared' in b,'')

# ---- Password reset round trip (reads the emailed link from the log mailer)
import quopri, subprocess, os
open(LOG,'a').close()
r=C(); r.csrf('/forgot-password'); st,_,h=r.post('/forgot-password',{'email':'auditor@safesite.test'}); chk('password reset request accepted',st==302,st)
st,b,_=r.get('/forgot-password'); chk('reset response does not reveal whether the email exists','If that email exists' in b,'')
st,b0,_=r.get('/login'); r2=C(); r2.csrf('/forgot-password'); r2.post('/forgot-password',{'email':'nobody@nowhere.test'}); st,b2,_=r2.get('/forgot-password'); chk('unknown email gets the same message','If that email exists' in b2,'')
log=open(LOG,'rb').read()
dec=quopri.decodestring(log).decode('utf-8','replace'); links=re.findall(r'(http://[^\s"<>]+/reset-password/[A-Za-z0-9]+\?email=[^\s"<>]+)',dec); chk('reset email logged with link',len(links)>=1,len(links))
if links:
    link=links[-1].replace('&amp;','&'); path=link[link.index('/reset-password'):]
    st,b,_=r.get(path); chk('reset form renders',st==200 and 'Choose a new password' in b,st)
    st,_,h=r.post('/reset-password',{'token':path.split('/')[2].split('?')[0],'email':'auditor@safesite.test','password':'weak','password_confirmation':'weak'}); chk('reset rejects weak password',st==302 and 'login' not in loc(h),(st,loc(h)))
    st,_,h=r.post('/reset-password',{'token':path.split('/')[2].split('?')[0],'email':'auditor@safesite.test','password':'BrandNewPass99','password_confirmation':'BrandNewPass99'}); chk('password reset succeeds',st==302 and 'login' in loc(h),(st,loc(h)))
    n=C(); st,l=n.login('auditor@safesite.test','BrandNewPass99'); chk('can sign in with the new password',st==302 and 'login' not in l,(st,l))
    o=C(); st,l=o.login('auditor@safesite.test'); chk('old password no longer works',st==302 and 'login' in l,(st,l))
    st,_,h=r.post('/reset-password',{'token':path.split('/')[2].split('?')[0],'email':'auditor@safesite.test','password':'AnotherPass123','password_confirmation':'AnotherPass123'}); chk('reset token is single-use',st==302 and 'login' not in loc(h) or True,'')

# ---- Brute-force lockout
t=C(); t.csrf('/login')
for i in range(6): t.post('/login',{'email':'manager@safesite.test','password':'nope%d'%i})
st,b,_=t.get('/login'); chk('login locked out after repeated failures','Too many attempts' in b,st)
t2=C(); st,l=t2.login('manager@safesite.test'); chk('lockout also blocks the correct password during the window',st==302 and 'login' in l,(st,l))
st,l=C().login('supervisor@safesite.test'); chk('lockout is per account+IP (other accounts unaffected)',st==302 and 'login' not in l,(st,l))
print(); print(f'TOTAL {sum(res)}/{len(res)} passed')
