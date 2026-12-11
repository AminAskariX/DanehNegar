import json, urllib.request, urllib.error, http.cookiejar
BASE="http://127.0.0.1:8090"
def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def call(c,path,expected,body=None,token=None):
    headers={"Accept":"application/json"}
    if body is not None: headers["Content-Type"]="application/json"
    if token: headers["X-CSRF-TOKEN"]=token
    req=urllib.request.Request(BASE+path,data=None if body is None else json.dumps(body).encode(),headers=headers)
    try: r=c.open(req,timeout=10)
    except urllib.error.HTTPError as e: r=e
    with r:
        raw=r.read()
        assert r.status==expected,(path,r.status,expected,raw[:500])
        return json.loads(raw)
def login(c,who):
    t=call(c,"/session",200)["csrf_token"]
    return call(c,"/login",200,{"email":who+"@example.test","password":"only-for-ci-password"},t)["csrf_token"]
c=client()
path="/api/v1/workspaces/a/main"
call(c,path+"/lots",401)
t=call(c,"/session",200)["csrf_token"]
call(c,"/login",419,{"email":"owner@example.test","password":"only-for-ci-password"})
t=login(c,"owner")
ws=call(c,"/api/v1/workspaces",200)["workspaces"]
assert {x["branch_id"] for x in ws}=={"main","west"}
call(c,"/api/v1/workspaces/b/main/lots",403)
payload={"operation_id":"r1","action":"receive","payload":{"name":"اتیوپی","kind":"roasted","quantity_mg":100000,"value_rial":200000}}
call(c,path+"/operations",419,payload)
r=call(c,path+"/operations",200,payload,t)
assert call(c,path+"/operations",200,payload,t)==r
assert len(call(c,path+"/lots",200)["lots"])==1
payload["payload"]["quantity_mg"]=1
call(c,path+"/operations",409,payload,t)
payload["payload"]["user_id"]="other"
call(c,path+"/operations",422,payload,t)
v=client(); vt=login(v,"viewer")
call(v,path+"/lots",200)
call(v,"/api/v1/workspaces/a/west/lots",403)
call(v,path+"/operations",403,{"operation_id":"w1","action":"brew","payload":{"lot":"r1","quantity_mg":1}},vt)
o=client();login(o,"other")
call(o,path+"/lots",403)
call(o,"/api/v1/workspaces/b/main/lots",200)
call(c,"/logout",200,{},t)
call(c,path+"/lots",401)
print("PASS authenticated HTTP workflow, CSRF, workspace isolation, replay and logout")

# Session traffic must not consume the login quota; repeated bad credentials must.
bad=client()
bt=call(bad,"/session",200)["csrf_token"]
for i in range(5):
    call(bad,"/login",422,{"email":"missing@example.test","password":"wrong-password"},bt)
call(bad,"/login",429,{"email":"missing@example.test","password":"wrong-password"},bt)
print("PASS independent login rate limit")
