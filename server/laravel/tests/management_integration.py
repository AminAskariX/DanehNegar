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
v=client(); vt=login(v,"viewer")
o=client();login(o,"other")
path="/api/v1/workspaces/a/main"


# Owner-only branch and staff management. Run after existing inventory assertions.
admin=client(); at=login(admin,"owner")
mg="/api/v1/organizations/a"
assert len(call(admin,mg+"/management",200)["branches"])==2
call(v,mg+"/management",403)
call(o,mg+"/management",403)
call(admin,mg+"/name",419,{"name":"رستری"})
call(admin,mg+"/name",200,{"name":"رستری"},at)
new=call(admin,mg+"/branches",200,{"name":"شعبه آزمون"},at)["id"]
call(v,mg+"/branches",403,{"name":"ممنوع"},vt)
call(admin,mg+"/members/owner",409,{"branch_id":new,"role":"viewer","active":False},at)
call(admin,mg+"/members/viewer",422,{"branch_id":"unknown","role":"barista","active":True},at)
call(admin,mg+"/members/viewer",200,{"branch_id":new,"role":"barista","active":True},at)
call(v,path+"/lots",403)
call(v,"/api/v1/workspaces/a/"+new+"/lots",200)
call(admin,mg+"/members/viewer",200,{"branch_id":new,"role":"barista","active":False},at)
call(v,"/api/v1/workspaces/a/"+new+"/lots",403)
assert call(v,"/api/v1/workspaces",200)["workspaces"]==[]
audit=call(admin,mg+"/management",200)["audit"]
assert len(audit)==4
assert {x["action"] for x in audit}=={"organization.rename","branch.create","member.update"}
print("PASS owner management, audit, branch reassignment and immediate revocation")

# Status reads are scoped to actor, organization and branch.
assert call(admin,path+"/operations/r1",200)["operation"]["id"]=="r1"
call(admin,path+"/operations/unknown",404)
call(o,path+"/operations/r1",403)
call(admin,"/api/v1/workspaces/a/west/operations/r1",404)
call(v,path+"/operations/r1",403)
print("PASS operation status lookup and scope")

call(o,path+'/roast-batches',403)
call(v,path+'/roast-batches',403)
