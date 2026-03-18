<?php
require_once 'includes/config.php';
if (isAdmin()) { header('Location: admin/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === ADMIN_USER && $password === ADMIN_PASS) {
        $_SESSION['role']     = 'admin';
        $_SESSION['username'] = $username;
        header('Location: admin/dashboard.php');
        exit;
    } else {
        $error = 'Invalid username or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login – HCC Room Scheduler</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;900&family=Mulish:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
:root { --gold:#c9a96e; --gold2:#e8cc8f; --gold3:#f5dfa8; --navy:#0b1c3d; }

html, body { height:100%; }
body {
    font-family:'Mulish',sans-serif;
    min-height:100vh;
    display:flex;
    flex-direction:column;
    overflow-x:hidden;
}

/* ── SCENE ── */
.scene {
    flex:1; min-height:100vh;
    display:flex; flex-direction:column;
    position:relative; overflow:hidden;
    transition:background 1.2s ease;
}
.scene.off {
    background:radial-gradient(ellipse at 50% 50%, #0d1a2e 0%, #060c14 65%, #020508 100%);
}
.scene.on {
    background:
        radial-gradient(ellipse 500px 600px at 35% 60%, rgba(175,108,18,.18) 0%, transparent 60%),
        radial-gradient(ellipse at 65% 45%, #0f2244 0%, #071528 55%, #020a14 100%);
}
.wall-glow {
    position:absolute; inset:0;
    background:radial-gradient(ellipse 480px 560px at 35% 62%,
        rgba(205,140,25,.15) 0%, rgba(170,105,18,.04) 44%, transparent 66%);
    opacity:0; transition:opacity 1.4s ease;
    pointer-events:none; z-index:0;
}
.scene.on .wall-glow { opacity:1; }

/* ── NAV ── */
.top-nav {
    position:relative; z-index:20;
    padding:1rem 2.2rem;
    display:flex; align-items:center; justify-content:space-between;
    border-bottom:1px solid rgba(255,255,255,.04);
    flex-shrink:0;
}
.brand { display:flex; align-items:center; gap:10px; text-decoration:none; }
.brand-logo {
    width:38px; height:38px; border-radius:50%; background:#fff; overflow:hidden;
    display:flex; align-items:center; justify-content:center;
    border:1.5px solid rgba(200,169,110,.35);
    box-shadow:0 0 12px rgba(200,169,110,.12);
}
.brand-logo img { width:100%; height:100%; object-fit:cover; border-radius:50%; }
.brand-name { display:flex; flex-direction:column; gap:1px; }
.brand-name .b1 { font-family:'Playfair Display',serif; color:var(--gold2); font-size:.88rem; font-weight:600; }
.brand-name .b2 { color:rgba(255,255,255,.26); font-size:.6rem; letter-spacing:1.4px; text-transform:uppercase; }
.nav-back { color:rgba(255,255,255,.26); text-decoration:none; font-size:.76rem; transition:color .2s; }
.nav-back:hover { color:var(--gold); }

/* ── CENTER STAGE ── */
.stage {
    flex:1;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:2rem 2rem 2.5rem;
    position:relative;
    z-index:5;
}

/* The duo: lamp + form side by side, together centered */
.duo {
    display:flex;
    align-items:center;
    gap:28px;           /* small comfortable gap between lamp & form */
}

/* ── LAMP ── */
.lamp-wrap {
    flex-shrink:0;
    display:flex;
    flex-direction:column;
    align-items:center;
    cursor:pointer;
    user-select:none;
    position:relative;
    /* shift lamp up so center of lamp aligns with center of form */
    margin-top:-40px;
    z-index:10;
}
.lamp-wrap:active svg { transform:scale(.98); }

/* Soft glow cone downward */
.light-cone {
    position:absolute;
    top:152px; left:50%;
    transform:translateX(-50%);
    width:0; height:0;
    border-left:130px solid transparent;
    border-right:130px solid transparent;
    border-bottom:220px solid rgba(218,162,36,.04);
    pointer-events:none; opacity:0;
    transition:opacity .9s ease; z-index:1;
}
.scene.on .light-cone { opacity:1; }

.lamp-label {
    margin-top:.85rem;
    display:flex; align-items:center; gap:7px;
    position:relative; z-index:2;
}
.lamp-label .dot {
    width:6px; height:6px; border-radius:50%;
    background:rgba(255,255,255,.12);
    transition:background .5s, box-shadow .5s;
}
.scene.on .lamp-label .dot { background:#f0c050; box-shadow:0 0 8px rgba(240,192,80,.85); }
.lamp-label span {
    font-size:.64rem; letter-spacing:1.1px; text-transform:uppercase;
    color:rgba(255,255,255,.22); font-weight:600; transition:color .5s;
}
.scene.on .lamp-label span { color:rgba(200,169,110,.55); }

/* ── LOGIN BOX ── */
.login-box {
    width:400px;
    background:linear-gradient(158deg, rgba(14,30,70,.96) 0%, rgba(9,22,52,.98) 100%);
    border:1px solid rgba(200,169,110,.18);
    border-radius:28px;          /* curvy sides */
    padding:2.4rem 2.4rem 2.2rem;
    box-shadow:
        0 0 0 1px rgba(255,255,255,.025) inset,
        0 40px 100px rgba(0,0,0,.85);
    position:relative;
    transition:opacity .7s ease, transform .7s ease, filter .7s ease;
}
.login-box::before {
    content:'';
    position:absolute; top:0; left:10%; right:10%;
    height:1px;
    background:linear-gradient(90deg, transparent, rgba(200,169,110,.3), transparent);
    border-radius:1px;
}
.scene.off .login-box { opacity:0; transform:translateX(16px); filter:blur(4px); pointer-events:none; }
.scene.on  .login-box { opacity:1; transform:translateX(0);    filter:blur(0);   pointer-events:all; }

/* Logo */
.card-logo-wrap { display:flex; justify-content:center; margin-bottom:1.2rem; }
.card-logo-ring {
    width:78px; height:78px; border-radius:50%; background:#fff; overflow:hidden;
    display:flex; align-items:center; justify-content:center;
    border:2px solid rgba(200,169,110,.45);
    box-shadow:0 0 0 5px rgba(200,169,110,.07), 0 0 24px rgba(200,169,110,.2);
}
.card-logo-ring img { width:100%; height:100%; object-fit:cover; border-radius:50%; }

/* Header */
.card-header { text-align:center; margin-bottom:1.7rem; }
.card-header h1 {
    font-family:'Playfair Display',serif;
    color:var(--gold2); font-size:1.7rem; font-weight:700;
    letter-spacing:.4px; margin-bottom:.2rem;
}
.card-header .sub {
    color:rgba(255,255,255,.3);
    font-size:.64rem; letter-spacing:2.2px; text-transform:uppercase; font-weight:500;
}
.card-header .rule {
    width:50px; height:1px;
    background:linear-gradient(90deg, transparent, var(--gold), transparent);
    margin:1rem auto 0; opacity:.4;
}

/* Fields */
.fg { margin-bottom:1.05rem; }
.fg label {
    display:block; color:rgba(255,255,255,.36);
    font-size:.63rem; font-weight:700; letter-spacing:1.2px; text-transform:uppercase;
    margin-bottom:.42rem;
}
.input-wrap { position:relative; }
.input-icon {
    position:absolute; left:.9rem; top:50%; transform:translateY(-50%);
    color:rgba(255,255,255,.18); font-size:.82rem; pointer-events:none;
    transition:color .25s; line-height:1;
}
.fg input {
    width:100%; padding:.82rem 1rem .82rem 2.45rem;
    background:rgba(255,255,255,.05);
    border:1px solid rgba(255,255,255,.09);
    border-radius:12px;
    color:#fff; font-size:.9rem; font-family:'Mulish',sans-serif;
    outline:none; transition:all .25s;
}
.fg input::placeholder { color:rgba(255,255,255,.18); }
.fg input:focus {
    border-color:rgba(200,169,110,.42);
    background:rgba(255,255,255,.075);
    box-shadow:0 0 0 3px rgba(200,169,110,.08);
}
.input-wrap:focus-within .input-icon { color:var(--gold); }

/* Error */
.alert-error {
    background:rgba(220,38,38,.09); border:1px solid rgba(220,38,38,.22);
    color:#fca5a5; padding:.75rem 1rem; border-radius:10px;
    font-size:.82rem; margin-bottom:1.1rem;
    display:flex; align-items:center; gap:9px; line-height:1.4;
}

/* Button */
.btn-submit {
    width:100%; padding:.9rem;
    background:linear-gradient(135deg, #a87a20 0%, var(--gold) 38%, var(--gold2) 68%, #c89838 100%);
    color:#0b1c3d; font-weight:700; font-size:.9rem; letter-spacing:.6px;
    border:none; border-radius:12px; cursor:pointer;
    font-family:'Mulish',sans-serif;
    transition:all .3s; margin-top:.4rem;
    position:relative; overflow:hidden;
    box-shadow:0 4px 20px rgba(200,169,110,.18);
}
.btn-submit::after {
    content:''; position:absolute; inset:0;
    background:linear-gradient(180deg, rgba(255,255,255,.16) 0%, transparent 55%);
    pointer-events:none;
}
.btn-submit:hover { transform:translateY(-2px); box-shadow:0 10px 30px rgba(200,169,110,.34); }
.btn-submit:active { transform:translateY(0); }

/* Hint */
.hint-box {
    margin-top:1.1rem;
    background:rgba(200,169,110,.04); border:1px solid rgba(200,169,110,.11);
    border-radius:12px; padding:.78rem 1rem;
    text-align:center; font-size:.71rem;
    color:rgba(255,255,255,.26); line-height:1.75;
}
.hint-box strong { color:var(--gold2); font-weight:700; }
.hint-small { font-size:.63rem; opacity:.55; display:block; margin-top:2px; }

/* Off hint */
.off-hint {
    position:absolute; bottom:2rem; left:50%; transform:translateX(-50%);
    text-align:center; pointer-events:none;
    opacity:0; transition:opacity .5s; z-index:6; white-space:nowrap;
}
.scene.off .off-hint { opacity:1; }
.scene.on  .off-hint { opacity:0; }
.off-hint p { font-size:.68rem; color:rgba(255,255,255,.16); letter-spacing:.5px; }

/* Responsive */
@media (max-width:720px) {
    .duo { flex-direction:column; gap:0; align-items:center; }
    .lamp-wrap { margin-top:0; margin-bottom:-12px; }
    .lamp-wrap svg { width:150px; height:auto; }
    .login-box { width:100%; max-width:400px; }
    .scene.off .login-box { transform:translateY(16px); }
    .scene.on  .login-box { transform:translateY(0); }
}
</style>
</head>
<body>

<div class="scene off" id="scene">
    <div class="wall-glow"></div>

    <!-- NAV -->
    <nav class="top-nav">
        <a class="brand" href="index.php">
            <div class="brand-logo"><img src="hcc-logo.png" alt="HCC"></div>
            <div class="brand-name">
                <span class="b1">Holy Cross College</span>
                <span class="b2">Room Scheduling System</span>
            </div>
        </a>
        <a class="nav-back" href="index.php">&larr; Back to Home</a>
    </nav>

    <!-- STAGE -->
    <div class="stage">
        <div class="duo">

            <!-- LAMP — slightly to the left of the form -->
            <div class="lamp-wrap" id="lampBtn" title="Click lamp to reveal login">
                <div class="light-cone"></div>

                <svg width="185" height="345" viewBox="0 0 200 360" xmlns="http://www.w3.org/2000/svg" style="display:block;position:relative;z-index:2">
                    <defs>
                        <linearGradient id="sOn" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%"   stop-color="#5a3c12"/>
                            <stop offset="14%"  stop-color="#aa7224"/>
                            <stop offset="36%"  stop-color="#e0ac3c"/>
                            <stop offset="53%"  stop-color="#f5cc56"/>
                            <stop offset="74%"  stop-color="#c08c2c"/>
                            <stop offset="100%" stop-color="#5a3c12"/>
                        </linearGradient>
                        <linearGradient id="sOff" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%"   stop-color="#0c0906"/>
                            <stop offset="50%"  stop-color="#261a0a"/>
                            <stop offset="100%" stop-color="#0c0906"/>
                        </linearGradient>
                        <radialGradient id="sGl" cx="50%" cy="22%" r="62%">
                            <stop offset="0%"   stop-color="#ffe47a" stop-opacity=".92"/>
                            <stop offset="48%"  stop-color="#e09020" stop-opacity=".38"/>
                            <stop offset="100%" stop-color="#a06010" stop-opacity="0"/>
                        </radialGradient>
                        <radialGradient id="bGl" cx="50%" cy="50%" r="50%">
                            <stop offset="0%"   stop-color="#ffffff"/>
                            <stop offset="28%"  stop-color="#fff5be"/>
                            <stop offset="68%"  stop-color="#ffb020" stop-opacity=".48"/>
                            <stop offset="100%" stop-color="#ff7800" stop-opacity="0"/>
                        </radialGradient>
                        <linearGradient id="rimG" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%"   stop-color="#1c1208"/>
                            <stop offset="28%"  stop-color="#644420"/>
                            <stop offset="50%"  stop-color="#926a3c"/>
                            <stop offset="72%"  stop-color="#644420"/>
                            <stop offset="100%" stop-color="#1c1208"/>
                        </linearGradient>
                        <linearGradient id="vG" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%"   stop-color="#110d08"/>
                            <stop offset="17%"  stop-color="#463426"/>
                            <stop offset="47%"  stop-color="#745a44"/>
                            <stop offset="77%"  stop-color="#463426"/>
                            <stop offset="100%" stop-color="#110d08"/>
                        </linearGradient>
                        <linearGradient id="vSh" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%"   stop-color="rgba(255,255,255,0)"/>
                            <stop offset="50%"  stop-color="rgba(255,255,255,.09)"/>
                            <stop offset="100%" stop-color="rgba(255,255,255,0)"/>
                        </linearGradient>
                        <linearGradient id="bndG" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%"   stop-color="#090706"/>
                            <stop offset="50%"  stop-color="#2a1c12"/>
                            <stop offset="100%" stop-color="#090706"/>
                        </linearGradient>
                    </defs>

                    <!-- SHADE -->
                    <polygon id="shadeBody" points="26,155 174,155 146,44 54,44"
                        fill="url(#sOff)" stroke="#1c1408" stroke-width="1.2"/>
                    <line x1="72"  y1="46"  x2="40"  y2="153" stroke="rgba(0,0,0,.13)" stroke-width="1"/>
                    <line x1="90"  y1="44"  x2="68"  y2="155" stroke="rgba(0,0,0,.08)" stroke-width=".7"/>
                    <line x1="100" y1="44"  x2="100" y2="155" stroke="rgba(0,0,0,.09)" stroke-width=".7"/>
                    <line x1="110" y1="44"  x2="132" y2="155" stroke="rgba(0,0,0,.08)" stroke-width=".7"/>
                    <line x1="128" y1="46"  x2="160" y2="153" stroke="rgba(0,0,0,.13)" stroke-width="1"/>
                    <polygon id="shadeGlowEl" points="26,155 174,155 146,44 54,44"
                        fill="url(#sGl)" opacity="0" style="transition:opacity .7s ease"/>
                    <rect x="52" y="37" width="96" height="11" rx="5"
                        fill="url(#rimG)" stroke="#110d06" stroke-width=".8"/>
                    <rect x="24" y="153" width="152" height="8" rx="2.5"
                        fill="url(#rimG)" stroke="#110d06" stroke-width=".8"/>
                    <rect x="28" y="160" width="144" height="4" rx="2"
                        fill="#160e06" stroke="#0c0804" stroke-width=".5"/>
                    <rect x="91" y="48" width="18" height="22" rx="3"
                        fill="#0c0904" stroke="#1a1006" stroke-width=".8"/>
                    <ellipse id="bulbHalo" cx="100" cy="60" rx="22" ry="22"
                        fill="url(#bGl)" opacity="0" style="transition:opacity .6s ease"/>
                    <ellipse id="bulbEl" cx="100" cy="62" rx="8" ry="11"
                        fill="#252525" stroke="#181818" stroke-width=".8"
                        style="transition:fill .5s ease,filter .5s ease"/>

                    <!-- NECK -->
                    <rect x="92" y="164" width="16" height="16" rx="3"
                        fill="#140e08" stroke="#0c0806" stroke-width=".8"/>
                    <ellipse cx="100" cy="164" rx="9" ry="3.5"
                        fill="#1c1208" stroke="#0c0806" stroke-width=".8"/>

                    <!-- VASE -->
                    <path d="M76,180 Q72,190 72,202 L128,202 Q128,190 124,180 Z"
                        fill="url(#vG)" stroke="#0c0806" stroke-width=".8"/>
                    <path d="M72,202 L128,202 Q136,218 134,246 Q132,266 128,280 L72,280 Q68,266 66,246 Q64,218 72,202 Z"
                        fill="url(#vG)" stroke="#0c0806" stroke-width=".8"/>
                    <path d="M84,181 Q82,202 82,246 Q82,267 84,280 L88,280 Q86,267 86,246 Q86,202 88,181 Z"
                        fill="url(#vSh)" opacity=".65"/>

                    <!-- Band 1 -->
                    <rect x="70" y="204" width="60" height="13" rx="2"
                        fill="url(#bndG)" stroke="#060504" stroke-width=".5"/>
                    <circle cx="78"  cy="210.5" r="4" fill="#361e10" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="87"  cy="210.5" r="4" fill="#4a2c18" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="96"  cy="210.5" r="4" fill="#361e10" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="105" cy="210.5" r="4" fill="#4a2c18" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="114" cy="210.5" r="4" fill="#361e10" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="122" cy="210.5" r="4" fill="#4a2c18" stroke="#160a04" stroke-width=".5"/>
                    <rect x="70" y="232" width="60" height="4" rx="1"
                        fill="#180e06" stroke="#0a0602" stroke-width=".4" opacity=".6"/>

                    <!-- Band 2 -->
                    <rect x="70" y="246" width="60" height="13" rx="2"
                        fill="url(#bndG)" stroke="#060504" stroke-width=".5"/>
                    <circle cx="78"  cy="252.5" r="4" fill="#4a2c18" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="87"  cy="252.5" r="4" fill="#361e10" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="96"  cy="252.5" r="4" fill="#4a2c18" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="105" cy="252.5" r="4" fill="#361e10" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="114" cy="252.5" r="4" fill="#4a2c18" stroke="#160a04" stroke-width=".5"/>
                    <circle cx="122" cy="252.5" r="4" fill="#361e10" stroke="#160a04" stroke-width=".5"/>

                    <!-- Lower flare -->
                    <path d="M72,280 Q68,294 63,307 Q61,317 63,322 L137,322 Q139,317 137,307 Q132,294 128,280 Z"
                        fill="url(#vG)" stroke="#0c0806" stroke-width=".8"/>
                    <rect x="61" y="322" width="78" height="10" rx="3"
                        fill="#140e08" stroke="#0a0806" stroke-width=".8"/>
                    <rect x="55" y="331" width="90" height="7" rx="3"
                        fill="#0e0a06" stroke="#060402" stroke-width=".8"/>
                    <rect x="49" y="337" width="102" height="5" rx="2"
                        fill="#080604" stroke="#040402" stroke-width=".8"/>
                </svg>

                <div class="lamp-label">
                    <div class="dot"></div>
                    <span id="lampLabelText">Click to turn on</span>
                </div>
            </div>

            <!-- LOGIN BOX — curved, compact, fully visible -->
            <div class="login-box">

                <div class="card-logo-wrap">
                    <div class="card-logo-ring">
                        <img src="hcc-logo.png" alt="HCC Logo">
                    </div>
                </div>

                <div class="card-header">
                    <h1>Admin Login</h1>
                    <p class="sub">Classroom Scheduling System</p>
                    <div class="rule"></div>
                </div>

                <?php if ($error): ?>
                <div class="alert-error">
                    <span>&#9888;&#65039;</span>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <div class="fg">
                        <label for="username">Username</label>
                        <div class="input-wrap">
                            <span class="input-icon">&#128100;</span>
                            <input type="text" id="username" name="username"
                                   placeholder="Enter admin username"
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                   required autocomplete="username">
                        </div>
                    </div>
                    <div class="fg">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <span class="input-icon">&#128274;</span>
                            <input type="password" id="password" name="password"
                                   placeholder="Enter your password"
                                   required autocomplete="current-password">
                        </div>
                    </div>
                    <button type="submit" class="btn-submit">Sign In as Administrator</button>
                </form>

                <div class="hint-box">
                    Default &mdash; Username: <strong>admin</strong> &nbsp;&bull;&nbsp; Password: <strong>hcc2025</strong>
                    <span class="hint-small">Change credentials in includes/config.php</span>
                </div>

            </div>
            <!-- /login-box -->

        </div><!-- /duo -->

        <div class="off-hint">
            <p>&#128274;&nbsp; Turn on the lamp to access the login</p>
        </div>
    </div><!-- /stage -->

</div><!-- /scene -->

<script>
(function () {
    const scene       = document.getElementById('scene');
    const lampBtn     = document.getElementById('lampBtn');
    const labelText   = document.getElementById('lampLabelText');
    const shadeBody   = document.getElementById('shadeBody');
    const shadeGlowEl = document.getElementById('shadeGlowEl');
    const bulbEl      = document.getElementById('bulbEl');
    const bulbHalo    = document.getElementById('bulbHalo');
    let on = false;

    function applyState(isOn) {
        scene.className = 'scene ' + (isOn ? 'on' : 'off');
        labelText.textContent = isOn ? 'Click to turn off' : 'Click to turn on';
        shadeBody.setAttribute('fill', isOn ? 'url(#sOn)' : 'url(#sOff)');
        shadeGlowEl.style.opacity = isOn ? '1' : '0';
        bulbEl.setAttribute('fill', isOn ? '#fff8cc' : '#252525');
        bulbEl.style.filter = isOn ? 'drop-shadow(0 0 7px #ffe07a)' : 'none';
        bulbHalo.style.opacity = isOn ? '1' : '0';
    }

    <?php if ($error): ?>
    on = true;
    applyState(true);
    <?php endif; ?>

    lampBtn.addEventListener('click', function () {
        on = !on;
        applyState(on);
    });
}());
</script>

</body>
</html>