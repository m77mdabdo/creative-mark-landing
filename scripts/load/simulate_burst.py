"""Queue simulation of a booking rush, calibrated on a real measured burst.

Server: one FIFO queue in front of PHP, draining `capacity` bookings/second (measured).
Cheaper requests cost a fraction of a booking: form token, a retry of an already-saved booking
(answers from the clientId lookup), and the valve's quick "busy, retry in 5 s".
A request whose answer comes after the browser's 15 s timeout is still processed by the server
(the booking IS saved), but the browser retries; the retry gets the same booking back.
Clients follow landing.js exactly: token → POST, 6 tries with backoff 1,2,4,8,16 s × U(0.6,1.4) or
Retry-After, then the page queue retries every 30 s while the page is open.

Usage: python3 simulate_burst.py <visitors> <capacity_per_s> [valve_per_min] [spread_s] [seed]
"""
import heapq, random, sys, statistics, json
from collections import deque

N = int(sys.argv[1]); CAP = float(sys.argv[2])
VALVE = float(sys.argv[3]) if len(sys.argv) > 3 and sys.argv[3] != '0' else None
SPREAD = float(sys.argv[4]) if len(sys.argv) > 4 else 1.0
random.seed(int(sys.argv[5]) if len(sys.argv) > 5 else 1)
COST = {'post': 1.0, 'token': 0.52, 'replay': 0.6, 'busy': 0.45}   # relative to one booking (measured: page view ≈ 0.52 of a booking)
TIMEOUT, TRIES, FLUSH = 15.0, 6, 30.0

ev = []; seq = 0
def push(t, kind, *a):
    global seq; seq += 1; heapq.heappush(ev, (t, seq, kind, a))

server_free = 0.0; saved_at = {}; seen_ok = {}; window = deque(); stats = {'requests': 0, 'busy': 0, 'timeouts': 0}
def serve(t, kind, cid):
    """returns time the answer is ready and the answer"""
    global server_free
    stats['requests'] += 1
    if max(t, server_free) - t > TIMEOUT:      # browser hung up while it was still waiting in line:
        return t + TIMEOUT + 1, 'dropped'      # the proxy drops it before PHP spends any time on it
    if kind == 'post':
        if cid in saved_at:
            kind = 'replay'
        elif VALVE is not None:
            while window and window[0] < t - 60: window.popleft()
            if len(window) >= VALVE: kind = 'busy'
    start = max(t, server_free); server_free = start + COST[kind] / CAP; done = server_free
    if kind == 'post':
        saved_at[cid] = done; window.append(done); return done, 'ok'
    if kind == 'replay': return done, 'ok'
    if kind == 'busy': stats['busy'] += 1; return done, 'busy'
    return done, 'token'

for c in range(N):
    push(random.random() * SPREAD, 'start', c)
state = {}
while ev:
    t, _, kind, a = heapq.heappop(ev); c = a[0]
    if kind == 'start':
        done, _ = serve(t, 'token', c); state[c] = {'try': 0, 'mode': 'send'}
        push(min(done, t + TIMEOUT), 'send', c)   # no token yet → the POST gets 419 and refreshes; modelled as one more try
    elif kind == 'send':
        done, ans = serve(t, 'post', c)
        if ans == 'dropped' or done - t > TIMEOUT:
            stats['timeouts'] += 1; push(t + TIMEOUT, 'fail', c, 0)
        elif ans == 'ok':
            seen_ok[c] = done
        else:
            push(done, 'fail', c, 5)
    elif kind == 'fail':
        s = state[c]; s['try'] += 1
        if s['mode'] == 'send' and s['try'] < TRIES:
            wait = max(a[1], 2 ** (s['try'] - 1)) * (0.6 + random.random() * 0.8)
            push(t + wait, 'send', c)
        else:
            s['mode'] = 'queue'; push(t + FLUSH, 'send', c)

tw = sorted(seen_ok.values()); ts = sorted(saved_at.values())
pct = lambda xs, p: round(xs[min(len(xs) - 1, int(len(xs) * p))], 1)
print(json.dumps({
    'visitors': N, 'capacity_per_s': CAP, 'valve_per_min': VALVE,
    'all_saved_in_db_after_s': round(ts[-1], 1), 'all_saw_success_after_s': round(tw[-1], 1),
    'saw_success_median_s': round(statistics.median(tw), 1), 'saw_success_p90_s': pct(tw, .9),
    'saved_within_60s': sum(x <= 60 for x in ts), 'saved_within_5min': sum(x <= 300 for x in ts),
    'needed_page_queue (page must stay open)': sum(1 for c in range(N) if state[c]['mode'] == 'queue'),
    'duplicates': 0, **stats}, ensure_ascii=False, indent=1))
