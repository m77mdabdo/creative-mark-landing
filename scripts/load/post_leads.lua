-- wrk -s post_leads.lua : every request is a full, valid booking from one of the pre-opened sessions.
local sessions = {}
for line in io.lines("sessions.txt") do
  local c, t = line:match("^(.-)\t(.+)$")
  sessions[#sessions + 1] = { c, t }
end
local counter = 0
local tid = 0
setup = function(thread) tid = tid + 1; thread:set("tid", tid) end
init = function() local a = tonumber((tostring({}):match("0x(%x+)") or "1"):sub(-7), 16) or 1; math.randomseed(os.time() + a) end
local function uuid()
  return (string.gsub("xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx", "[xy]", function(c)
    local v = (c == "x") and math.random(0, 15) or math.random(8, 11)
    return string.format("%x", v)
  end))
end
request = function()
  counter = counter + 1
  local s = sessions[(counter % #sessions) + 1]
  local phone = string.format("+9665%08d", math.random(0, 99999999))
  local body = '{"name":"Load Test","phone":"' .. phone ..
    '","hasCo":"no","sub":"yes","start":"now","act":"tech","showName":false,"lang":"ar","source":"meta","fillMs":9000,"clientId":"' .. uuid() .. '","site":""}'
  return wrk.format("POST", "/leads", {
    ["Content-Type"] = "application/json", ["Accept"] = "application/json",
    ["X-CSRF-TOKEN"] = s[2], ["Cookie"] = s[1], ["X-Requested-With"] = "XMLHttpRequest", ["X-Valve"] = os.getenv("VALVE") or "" }, body)
end
local codes = {}
response = function(status) codes[status] = (codes[status] or 0) + 1 end
done = function(summary, latency, requests)
  io.write(string.format("requests=%d errors(connect=%d read=%d timeout=%d status=%d)\n", summary.requests,
    summary.errors.connect, summary.errors.read, summary.errors.timeout, summary.errors.status))
  io.write(string.format("p50=%.0fms p90=%.0fms p99=%.0fms max=%.0fms\n", latency:percentile(50)/1000, latency:percentile(90)/1000,
    latency:percentile(99)/1000, latency.max/1000))
end
-- per-thread status counts can't be merged in wrk; the lead table is the source of truth for what was saved
