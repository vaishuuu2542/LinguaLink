<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/config/db.php';
function e($value){return htmlspecialchars((string)($value ?? ''),ENT_QUOTES,'UTF-8');}
$userId=(int)$_SESSION['user_id'];
$stmt=$conn->prepare("SELECT id,name,age,mbti,country,country_flag,hobbies,profile_picture,email,native_language,target_language,proficiency,bio FROM users WHERE id=? LIMIT 1");
$stmt->bind_param('i',$userId);$stmt->execute();$user=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$user){session_unset();session_destroy();header('Location: login.php');exit;}
$unread=0;$n=$conn->prepare("SELECT COUNT(*) AS total FROM notifications WHERE user_id=? AND is_read=0");
if($n){$n->bind_param('i',$userId);$n->execute();$unread=(int)($n->get_result()->fetch_assoc()['total']??0);$n->close();}
$name=$user['name']??'Learner';$first=trim(explode(' ',$name)[0]);$initial=strtoupper(substr($first,0,1));$age=$user['age']??'';$mbti=$user['mbti']??'';$country=$user['country']??'';$flag=$user['country_flag']??'';$hobbies=$user['hobbies']??'';$native=$user['native_language']??'';$target=$user['target_language']??'';$proficiency=$user['proficiency']??'';$bio=$user['bio']??'';$email=$user['email']??'';
$picture=trim((string)($user['profile_picture']??''));$pictureUrl=$picture!==''?'uploads/profile_pictures/'.basename($picture):'';$completion=50;foreach([$age,$mbti,$country,$hobbies,$bio] as $field){if(trim((string)$field)!=='')$completion+=10;}$completion=min(100,$completion);$hobbyList=array_filter(array_map('trim',explode(',',$hobbies)));
$links=[['dashboard.php','⌂','Dashboard'],['partners.php','♧','Partners'],['smart_matching.php','✦','Smart matching'],['messages.php','✉','Messages'],['requests.php','↗','Requests'],['connections.php','♡','Connections'],['feed.php','▤','Community'],['daily_practice.php','☀','Daily practice'],['achievements.php','♛','Achievements'],['notifications.php','◌','Notifications'],['my_profile.php','◎','My profile']];
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Dashboard | LinguaLink</title>
<style>
:root{
  --plum:#241735;--deep:#302044;--purple:#7657c9;--violet:#a78bfa;--lav:#f5f0ff;
  --page:#f8f6fc;--ink:#2f2540;--muted:#8c819f;--line:#ebe5f5;--green:#45c792;
  --pink:#f39ab9;--cyan:#64d9e8;--gold:#f5c96a;--shadow:0 22px 70px rgba(62,39,102,.12);
  --ease:cubic-bezier(.2,.8,.2,1)
}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;background:
  radial-gradient(circle at 78% 8%,rgba(167,139,250,.10),transparent 25%),
  radial-gradient(circle at 15% 65%,rgba(100,217,232,.07),transparent 22%),
  var(--page);font-family:Inter,Segoe UI,Arial,sans-serif;color:var(--ink);overflow-x:hidden}
body:before{content:"";position:fixed;inset:0;pointer-events:none;opacity:.35;
  background-image:radial-gradient(rgba(118,87,201,.16) .7px,transparent .7px);background-size:22px 22px;
  mask-image:linear-gradient(to bottom,black,transparent 75%);z-index:-1}
a{text-decoration:none;color:inherit}
.layout{display:flex;min-height:100vh}
.sidebar{position:fixed;inset:0 auto 0 0;width:255px;background:
  radial-gradient(circle at 30% 15%,rgba(167,139,250,.22),transparent 28%),
  linear-gradient(180deg,#291b40,#493064);color:#fff;padding:25px 16px;display:flex;flex-direction:column;z-index:20;
  box-shadow:12px 0 45px rgba(43,29,66,.08)}
.brand{display:flex;align-items:center;gap:10px;font-size:23px;font-weight:850;padding:0 12px 28px}
.brand-mark{width:40px;height:40px;border-radius:13px;background:linear-gradient(135deg,#b59dff,#6748b7);display:grid;place-items:center;
  box-shadow:0 10px 25px rgba(118,87,201,.3);animation:brandPulse 3s ease-in-out infinite}
.side-user{padding:15px;border:1px solid #ffffff18;background:#ffffff0d;border-radius:20px;margin-bottom:22px;transition:.3s var(--ease)}
.side-user:hover{transform:translateY(-2px);background:#ffffff12}
.avatar{width:48px;height:48px;border-radius:16px;object-fit:cover;background:#cbbcf5;color:var(--plum);display:grid;place-items:center;font-weight:850;overflow:hidden}
.side-user .avatar{margin-bottom:11px}.side-user strong{display:block;font-size:14px}.side-user small{display:block;color:#d5c9e9;overflow:hidden;text-overflow:ellipsis;margin-top:4px}
.nav{display:grid;gap:5px;overflow:auto}.nav a{display:flex;align-items:center;gap:12px;padding:12px 13px;border-radius:13px;color:#d8cdec;font-size:13px;font-weight:650;transition:.25s var(--ease)}
.nav a:hover,.nav a.active{background:linear-gradient(90deg,#ffffff18,#ffffff09);color:#fff;transform:translateX(3px)}
.nav a.active{box-shadow:inset 3px 0 #bca8ff}.nav-icon{width:20px;text-align:center;font-size:18px}.badge{margin-left:auto;background:#f3a6c1;color:#4b2440;border-radius:999px;font-size:11px;padding:3px 7px}
.logout{margin-top:auto;padding:13px;color:#e8dff5;font-size:13px;transition:.2s}.logout:hover{color:#fff;transform:translateX(3px)}
.main{margin-left:255px;width:calc(100% - 255px);padding:30px clamp(20px,4vw,55px);position:relative}
.topbar{display:flex;justify-content:space-between;align-items:center;gap:20px;margin-bottom:27px;animation:fadeUp .7s both}
.topbar h1{margin:0;font-size:27px;letter-spacing:-.7px}.topbar p{margin:7px 0 0;color:var(--muted);font-size:13px}
.top-actions{display:flex;align-items:center;gap:10px}.round-link{width:42px;height:42px;border-radius:14px;background:#fff;border:1px solid var(--line);display:grid;place-items:center;
  box-shadow:0 8px 25px rgba(62,39,102,.06);transition:.25s var(--ease);position:relative}
.round-link:hover{transform:translateY(-3px) rotate(2deg);box-shadow:0 13px 28px rgba(62,39,102,.12)}
.hero{position:relative;overflow:hidden;border-radius:32px;padding:38px 40px;background:
  linear-gradient(115deg,#e9e0ff 0%,#d9ccff 52%,#e8dcff 100%);display:flex;align-items:center;justify-content:space-between;gap:25px;
  box-shadow:var(--shadow);min-height:315px;isolation:isolate;animation:heroIn .85s var(--ease) both}
.hero:before{content:"";position:absolute;width:420px;height:420px;border-radius:50%;right:15%;top:-240px;background:#fff3;filter:blur(2px);z-index:-1}
.hero:after{content:"";position:absolute;inset:0;background:linear-gradient(105deg,transparent 40%,rgba(255,255,255,.18),transparent 60%);
  transform:translateX(-120%);animation:sheen 5s ease-in-out infinite;z-index:0}
.hero-copy{position:relative;z-index:3}.hero h2{font-size:36px;line-height:1.08;letter-spacing:-1.5px;margin:10px 0}
.hero p{color:#6d5c8b;max-width:500px;line-height:1.7;font-size:14px}.eyebrow{font-size:11px;letter-spacing:1.2px;font-weight:850;color:#7253bd}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:12px 17px;border-radius:13px;background:linear-gradient(135deg,#8060d5,#6748b7);color:white;font-size:13px;font-weight:750;
  box-shadow:0 10px 25px #7657c93b;transition:.25s var(--ease);position:relative;overflow:hidden}
.btn:before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,transparent,#fff5,transparent);transform:translateX(-120%);transition:.5s}
.btn:hover{transform:translateY(-3px);box-shadow:0 15px 32px #7657c94a}.btn:hover:before{transform:translateX(120%)}

/* Animated globe */
.hero-art{width:390px;height:270px;position:relative;display:grid;place-items:center;z-index:2;flex:none}
.globe-stage{width:255px;height:255px;position:relative;display:grid;place-items:center;filter:drop-shadow(0 28px 35px rgba(71,47,121,.24))}
.globe-canvas{width:255px;height:255px;display:block;position:relative;z-index:3}
.glow{position:absolute;width:190px;height:190px;border-radius:50%;background:rgba(123,94,217,.28);filter:blur(28px);z-index:0;animation:glowPulse 3.5s ease-in-out infinite}
.orbit{position:absolute;border:1px solid rgba(118,87,201,.28);border-radius:50%;z-index:1;pointer-events:none}
.orbit.one{width:280px;height:105px;transform:rotate(-22deg);animation:orbitSpin 9s linear infinite}
.orbit.two{width:295px;height:130px;transform:rotate(56deg);animation:orbitSpinReverse 12s linear infinite}
.orbit-dot{position:absolute;width:9px;height:9px;border-radius:50%;background:#fff;box-shadow:0 0 0 4px #fff5,0 0 18px #7657c9;z-index:5}
.orbit-dot.a{top:55px;right:32px;animation:dotFloat 3s ease-in-out infinite}
.orbit-dot.b{bottom:48px;left:22px;background:#ffd979;box-shadow:0 0 0 4px #ffd97933,0 0 18px #f5c96a;animation:dotFloat 3.7s .6s ease-in-out infinite}
.globe-label{position:absolute;z-index:6;background:#ffffffd9;backdrop-filter:blur(12px);border:1px solid #fff8;border-radius:13px;padding:8px 11px;box-shadow:0 10px 30px #49327618;font-size:10px;font-weight:800;color:#57467b;white-space:nowrap}
.globe-label.top{top:22px;right:12px;animation:floatLabel 4s ease-in-out infinite}
.globe-label.bottom{bottom:20px;left:3px;animation:floatLabel 4.5s .8s ease-in-out infinite}
.live-dot{display:inline-block;width:6px;height:6px;background:#45c792;border-radius:50%;margin-right:5px;box-shadow:0 0 0 4px #45c79222;animation:livePulse 1.8s infinite}

.section-title{display:flex;justify-content:space-between;align-items:center;margin:32px 0 15px;animation:fadeUp .7s .12s both}.section-title h2{font-size:19px;margin:0}.section-title a{font-size:12px;color:var(--purple);font-weight:750}
.quick-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:12px}
.quick{background:#fff;border:1px solid var(--line);border-radius:19px;padding:18px 12px;min-height:110px;transition:.28s var(--ease);position:relative;overflow:hidden;animation:cardIn .6s var(--ease) both}
.quick:nth-child(2){animation-delay:.05s}.quick:nth-child(3){animation-delay:.1s}.quick:nth-child(4){animation-delay:.15s}.quick:nth-child(5){animation-delay:.2s}.quick:nth-child(6){animation-delay:.25s}
.quick:before{content:"";position:absolute;width:80px;height:80px;border-radius:50%;background:var(--lav);right:-35px;bottom:-35px;transition:.35s}
.quick:hover{transform:translateY(-7px) scale(1.015);box-shadow:var(--shadow);border-color:#ddd1f5}.quick:hover:before{transform:scale(2.4);opacity:.5}
.quick-icon{width:36px;height:36px;border-radius:12px;background:var(--lav);display:grid;place-items:center;font-size:19px;margin-bottom:13px;position:relative;z-index:1;transition:.3s}
.quick:hover .quick-icon{transform:rotate(-6deg) scale(1.1)}.quick strong,.quick small{position:relative;z-index:1}.quick strong{display:block;font-size:12px}.quick small{display:block;color:var(--muted);font-size:10px;margin-top:4px}

.columns{display:grid;grid-template-columns:1fr 1fr;gap:18px}.card{background:#fff;border:1px solid var(--line);border-radius:23px;padding:23px;box-shadow:var(--shadow);transition:.28s var(--ease);animation:cardIn .7s both}
.card:hover{transform:translateY(-4px);box-shadow:0 26px 75px rgba(62,39,102,.14)}.card h3{font-size:16px;margin:0 0 20px}
.language-row{display:flex;gap:12px;align-items:center;padding:15px;border-radius:17px;background:var(--lav);margin-top:10px;transition:.25s}
.language-row:hover{transform:translateX(4px);background:#efe8ff}.language-row .symbol{font-size:22px}.language-row strong{display:block;font-size:13px}.language-row small{color:var(--muted);font-size:11px}
.details{display:grid;grid-template-columns:1fr 1fr;gap:16px}.detail label{display:block;color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.8px;margin-bottom:5px}.detail span{font-size:13px;font-weight:700;overflow-wrap:anywhere}
.chips{display:flex;gap:7px;flex-wrap:wrap;margin-top:7px}.chip{background:var(--lav);color:#6c50b2;border-radius:999px;padding:7px 10px;font-size:11px;font-weight:700;transition:.2s}.chip:hover{transform:translateY(-2px);background:#e8ddff}
.bio{color:var(--muted);font-size:13px;line-height:1.7;margin:18px 0 0}.progress-track{height:10px;background:#eee8fa;border-radius:999px;overflow:hidden;margin:17px 0 9px}
.progress-fill{height:100%;background:linear-gradient(90deg,var(--purple),var(--violet),#c4b5fd);border-radius:999px;position:relative;overflow:hidden;animation:progressGrow 1.4s .35s var(--ease) both}
.progress-fill:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,transparent,#fff8,transparent);animation:progressShine 2.2s linear infinite}.progress-meta{display:flex;justify-content:space-between;font-size:12px}.muted{color:var(--muted)}
.activity{display:flex;gap:12px;align-items:flex-start;padding:13px 0;border-bottom:1px solid var(--line);transition:.2s}.activity:hover{transform:translateX(4px)}.activity:last-child{border-bottom:0}
.activity-icon{width:34px;height:34px;border-radius:11px;background:var(--lav);display:grid;place-items:center}.activity strong{font-size:12px}.activity p{margin:4px 0 0;color:var(--muted);font-size:11px;line-height:1.5}

/* Motion */
@keyframes fadeUp{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
@keyframes cardIn{from{opacity:0;transform:translateY(18px) scale(.98)}to{opacity:1;transform:none}}
@keyframes heroIn{from{opacity:0;transform:translateY(18px) scale(.985)}to{opacity:1;transform:none}}
@keyframes brandPulse{0%,100%{transform:rotate(0) scale(1)}50%{transform:rotate(-3deg) scale(1.05)}}
@keyframes glowPulse{0%,100%{transform:scale(.9);opacity:.55}50%{transform:scale(1.12);opacity:.9}}
@keyframes orbitSpin{from{transform:rotate(-22deg) rotateX(65deg) rotateZ(0)}to{transform:rotate(-22deg) rotateX(65deg) rotateZ(360deg)}}
@keyframes orbitSpinReverse{from{transform:rotate(56deg) rotateX(68deg) rotateZ(360deg)}to{transform:rotate(56deg) rotateX(68deg) rotateZ(0)}}
@keyframes dotFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
@keyframes floatLabel{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
@keyframes livePulse{0%,100%{box-shadow:0 0 0 4px #45c79222}50%{box-shadow:0 0 0 8px #45c7920a}}
@keyframes sheen{0%,45%{transform:translateX(-120%)}70%,100%{transform:translateX(120%)}}
@keyframes progressGrow{from{width:0!important}to{width:var(--progress-width)}}
@keyframes progressShine{from{transform:translateX(-100%)}to{transform:translateX(100%)}}

@media(prefers-reduced-motion:reduce){
  *,*:before,*:after{animation-duration:.01ms!important;animation-iteration-count:1!important;scroll-behavior:auto!important;transition:none!important}
}
@media(max-width:1150px){.quick-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:900px){.hero-art{width:330px}.hero{padding:30px}.globe-stage,.globe-canvas{width:220px;height:220px}}
@media(max-width:800px){
  .sidebar{position:static;width:100%;height:auto;padding:15px}.layout{display:block}.brand{padding:0 5px 15px}.side-user,.logout{display:none}.nav{display:flex;overflow:auto}.nav a{white-space:nowrap}
  .main{margin:0;width:100%;padding:20px}.hero{padding:28px}.hero-art{width:100%;height:240px}.columns{grid-template-columns:1fr}
}
@media(max-width:500px){
  .topbar{align-items:flex-start}.topbar h1{font-size:23px}.hero{display:block}.hero-art{height:220px;margin-top:5px}.hero h2{font-size:29px}.quick-grid{grid-template-columns:repeat(2,1fr)}
  .details{grid-template-columns:1fr}.main{padding:16px}.card{padding:18px}.hero-art{transform:scale(.92)}
}
</style>
</head><body><div class="layout"><aside class="sidebar"><a class="brand" href="dashboard.php"><span class="brand-mark">文</span>LinguaLink</a><div class="side-user"><div class="avatar"><?php if($pictureUrl): ?><img src="<?php echo e($pictureUrl); ?>" alt="Profile picture" style="width:100%;height:100%;object-fit:cover;border-radius:16px"><?php else:echo e($initial);endif; ?></div><strong><?php echo e($name); ?></strong><small><?php echo e($email); ?></small></div><nav class="nav"><?php foreach($links as $i=>$link): ?><a href="<?php echo e($link[0]); ?>" class="<?php echo $i===0?'active':''; ?>"><span class="nav-icon"><?php echo e($link[1]); ?></span><?php echo e($link[2]); ?><?php if($link[0]==='notifications.php'&&$unread>0): ?><span class="badge"><?php echo $unread; ?></span><?php endif; ?></a><?php endforeach; ?></nav><a class="logout" href="logout.php">↪ &nbsp; Log out</a></aside><main class="main"><div class="topbar"><div><h1>Your dashboard</h1><p>A little practice today can create a big difference tomorrow.</p></div><div class="top-actions"><a class="round-link" href="notifications.php">◌<?php if($unread>0): ?><span style="color:#c45b78;font-size:10px">●</span><?php endif; ?></a><a class="round-link" href="my_profile.php">◎</a></div></div><section class="hero"><div><span class="eyebrow">WELCOME BACK, <?php echo e(strtoupper($first)); ?></span><h2>Make every conversation<br>count. ✨</h2><p>Find someone new, practice your target language, and keep building your confidence one conversation at a time.</p><a class="btn" href="partners.php">Find language partners →</a></div><div class="hero-art" aria-label="Animated world globe">
  <div class="globe-stage">
    <div class="glow"></div>
    <div class="orbit one"></div>
    <div class="orbit two"></div>
    <span class="orbit-dot a"></span><span class="orbit-dot b"></span>
    <canvas class="globe-canvas" id="globeCanvas" width="510" height="510"></canvas>
    <div class="globe-label top"><span class="live-dot"></span>Global community</div>
    <div class="globe-label bottom">🌐 Learn · Connect · Grow</div>
  </div>
</div></section><div class="section-title"><h2>Quick actions</h2><a href="partners.php">Explore all →</a></div><div class="quick-grid"><?php $quick=[['partners.php','🤝','Partners','Discover people'],['messages.php','💬','Messages','Keep chatting'],['smart_matching.php','✦','Matching','Find your fit'],['feed.php','▤','Community','Share moments'],['daily_practice.php','☀','Practice','Learn daily'],['achievements.php','♛','Achievements','Track progress']];foreach($quick as $q): ?><a class="quick" href="<?php echo e($q[0]); ?>"><div class="quick-icon"><?php echo $q[1]; ?></div><strong><?php echo e($q[2]); ?></strong><small><?php echo e($q[3]); ?></small></a><?php endforeach; ?></div><div class="section-title"><h2>Your learning profile</h2><a href="my_profile.php">Edit profile →</a></div><div class="columns"><section class="card"><h3>Language preferences</h3><div class="language-row"><div class="symbol">🗣️</div><div><strong>Native language</strong><small><?php echo e($native?:'Not added yet'); ?></small></div></div><div class="language-row"><div class="symbol">🎯</div><div><strong>Target language</strong><small><?php echo e($target?:'Not added yet'); ?><?php if($proficiency): ?> · <?php echo e($proficiency); ?><?php endif; ?></small></div></div></section><section class="card"><h3>Profile completion</h3><div class="progress-meta"><strong><?php echo $completion; ?>% complete</strong><span class="muted">Keep improving</span></div><div class="progress-track"><div class="progress-fill" style="width:<?php echo $completion; ?>%;--progress-width:<?php echo $completion; ?>%"></div></div><p class="muted" style="font-size:12px;line-height:1.7">Complete your profile so language partners can understand your interests and learning goals.</p><a class="btn" href="my_profile.php">Update profile</a></section></div><div class="columns" style="margin-top:18px"><section class="card"><h3>About you</h3><div class="details"><div class="detail"><label>Country</label><span><?php echo e(trim($flag.' '.$country)?:'Not added'); ?></span></div><div class="detail"><label>Age</label><span><?php echo e($age?:'Not added'); ?></span></div><div class="detail"><label>MBTI</label><span><?php echo e($mbti?:'Not added'); ?></span></div><div class="detail"><label>Email</label><span><?php echo e($email); ?></span></div></div><?php if($hobbyList): ?><div style="margin-top:20px"><label style="display:block;color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.8px">Interests</label><div class="chips"><?php foreach($hobbyList as $h): ?><span class="chip"><?php echo e($h); ?></span><?php endforeach; ?></div></div><?php endif; ?><?php if($bio): ?><p class="bio"><?php echo nl2br(e($bio)); ?></p><?php endif; ?></section><section class="card"><h3>Suggested next steps</h3><div class="activity"><div class="activity-icon">🤝</div><div><strong>Find a new partner</strong><p>Explore people who are learning or teaching your target language.</p></div></div><div class="activity"><div class="activity-icon">💬</div><div><strong>Start a conversation</strong><p>Send a friendly message and practice naturally.</p></div></div><div class="activity"><div class="activity-icon">☀</div><div><strong>Practice consistently</strong><p>Spend a few minutes every day improving your skills.</p></div></div></section></div></main></div>
<script>
(() => {
  const canvas = document.getElementById('globeCanvas');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  const size = canvas.width;
  const cx = size / 2, cy = size / 2, R = 196;
  let t = 0;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Stylized animated globe: latitude/longitude arcs + glowing connection nodes.
  const nodes = [
    [0.18,-0.42],[0.42,-0.12],[0.57,0.23],[0.30,0.55],
    [-0.18,0.35],[-0.43,0.08],[-0.54,-0.30],[-0.12,-0.58]
  ];

  function project(lat, lon, rot) {
    const phi = lat * Math.PI;
    const lam = lon * Math.PI + rot;
    const x3 = Math.cos(phi) * Math.sin(lam);
    const y3 = Math.sin(phi);
    const z3 = Math.cos(phi) * Math.cos(lam);
    return {x: cx + R*x3, y: cy - R*y3, z:z3};
  }

  function draw() {
    ctx.clearRect(0,0,size,size);
    const g = ctx.createRadialGradient(cx-55,cy-65,15,cx,cy,R*1.05);
    g.addColorStop(0,'#c8b8ff'); g.addColorStop(.55,'#8c6de0'); g.addColorStop(1,'#5c409f');
    ctx.beginPath(); ctx.arc(cx,cy,R,0,Math.PI*2); ctx.fillStyle=g; ctx.fill();

    ctx.save();
    ctx.beginPath(); ctx.arc(cx,cy,R,0,Math.PI*2); ctx.clip();

    const rot = t * .012;
    ctx.lineWidth = 2.3;
    ctx.strokeStyle = 'rgba(255,255,255,.24)';

    for(let i=-6;i<=6;i++){
      const lat=i/7;
      ctx.beginPath();
      for(let s=-90;s<=90;s++){
        const p=project(lat,s/90,rot);
        if(s===-90) ctx.moveTo(p.x,p.y); else ctx.lineTo(p.x,p.y);
      }
      ctx.stroke();
    }
    for(let i=0;i<12;i++){
      const lon=i/6;
      ctx.beginPath();
      for(let s=-90;s<=90;s++){
        const p=project(s/90,lon,rot);
        if(s===-90) ctx.moveTo(p.x,p.y); else ctx.lineTo(p.x,p.y);
      }
      ctx.stroke();
    }

    // Soft continent-like land masses (decorative, not geographic data).
    ctx.fillStyle='rgba(255,255,255,.19)';
    const blobs=[
      [[-.34,-.55],[-.15,-.48],[-.10,-.27],[-.28,-.20],[-.42,-.34]],
      [[.12,-.38],[.27,-.28],[.23,-.02],[.06,.05],[-.02,-.12]],
      [[.33,.18],[.42,.35],[.28,.56],[.14,.45],[.18,.25]],
      [[-.28,.25],[-.08,.31],[-.02,.52],[-.22,.60],[-.37,.44]]
    ];
    blobs.forEach(blob=>{
      ctx.beginPath();
      blob.forEach((v,i)=>{
        const p=project(v[0],v[1],rot);
        if(p.z<-.15) return;
        if(i===0) ctx.moveTo(p.x,p.y); else ctx.lineTo(p.x,p.y);
      });
      ctx.closePath(); ctx.fill();
    });

    // Connection arcs/nodes create a living-network feel.
    const pts=nodes.map(n=>project(n[0],n[1],rot));
    ctx.lineWidth=2.2;
    for(let i=0;i<pts.length;i++){
      for(let j=i+1;j<pts.length;j++){
        const a=pts[i],b=pts[j];
        if(a.z>.12 && b.z>.12 && Math.hypot(a.x-b.x,a.y-b.y)<145){
          ctx.beginPath(); ctx.moveTo(a.x,a.y);
          const mx=(a.x+b.x)/2, my=(a.y+b.y)/2-18;
          ctx.quadraticCurveTo(mx,my,b.x,b.y);
          ctx.strokeStyle='rgba(255,255,255,.20)'; ctx.stroke();
        }
      }
    }
    pts.forEach((p,i)=>{
      if(p.z>.05){
        const pulse=1.7+Math.sin(t*.06+i)*.55;
        ctx.beginPath();ctx.arc(p.x,p.y,7+pulse,0,Math.PI*2);ctx.fillStyle='rgba(255,255,255,.10)';ctx.fill();
        ctx.beginPath();ctx.arc(p.x,p.y,3.2,0,Math.PI*2);ctx.fillStyle=i%3===0?'#ffe08a':'#fff';ctx.fill();
      }
    });
    ctx.restore();

    // Rim highlight.
    ctx.beginPath();ctx.arc(cx,cy,R,0,Math.PI*2);
    ctx.strokeStyle='rgba(255,255,255,.52)';ctx.lineWidth=3;ctx.stroke();
    ctx.beginPath();ctx.arc(cx-32,cy-35,R*.78,Math.PI*1.08,Math.PI*1.58);
    ctx.strokeStyle='rgba(255,255,255,.32)';ctx.lineWidth=8;ctx.stroke();

    if(!reduced){ t++; requestAnimationFrame(draw); }
  }
  draw();

  // Gentle pointer parallax on desktop.
  const stage=document.querySelector('.globe-stage');
  if(stage && !reduced && window.matchMedia('(pointer:fine)').matches){
    stage.addEventListener('pointermove', e=>{
      const r=stage.getBoundingClientRect();
      const x=(e.clientX-r.left)/r.width-.5, y=(e.clientY-r.top)/r.height-.5;
      stage.style.transform=`perspective(700px) rotateY(${x*8}deg) rotateX(${-y*6}deg)`;
    });
    stage.addEventListener('pointerleave', ()=>stage.style.transform='');
  }
})();
</script>

</body></html>
