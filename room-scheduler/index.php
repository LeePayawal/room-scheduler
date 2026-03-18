<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Holy Cross College – Classroom Scheduling System</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;0,900;1,600&family=Mulish:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
:root {
    --navy:#0d1f42; --navy2:#1a3a6b; --navy3:#0a1628;
    --gold:#c8a96e; --gold2:#e8c98a;
    --white:#fff;
    --gray:rgba(255,255,255,.62);
    --gray2:rgba(255,255,255,.35);
    --border:rgba(200,169,110,.2);
}
html { scroll-behavior:smooth; }
body { font-family:'Mulish',sans-serif; background:var(--navy3); color:var(--white); overflow-x:hidden; }

/* ── NAVBAR ── */
nav {
    position:fixed; top:0; left:0; right:0; z-index:1000;
    background:rgba(13,31,66,.97); backdrop-filter:blur(16px);
    border-bottom:1px solid var(--border); height:74px;
    display:flex; align-items:center; justify-content:space-between;
    padding:0 2.5rem;
}
.nav-brand { display:flex; align-items:center; gap:14px; text-decoration:none; }
.nav-logo {
    width:52px; height:52px; border-radius:50%; background:#fff; overflow:hidden;
    display:flex; align-items:center; justify-content:center;
    border:2px solid rgba(200,169,110,.4); box-shadow:0 0 20px rgba(200,169,110,.3);
    flex-shrink:0;
}
.nav-logo img { width:100%; height:100%; object-fit:cover; border-radius:50%; }
.nav-title h1 { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; color:var(--gold); line-height:1.1; }
.nav-title p  { font-size:.65rem; color:var(--gray2); letter-spacing:1.5px; text-transform:uppercase; margin-top:2px; }
.nav-links { display:flex; align-items:center; gap:.3rem; }
.nav-links a {
    color:var(--gray); text-decoration:none; padding:.45rem .9rem; border-radius:5px;
    font-size:.82rem; font-weight:600; letter-spacing:.3px; transition:all .2s;
}
.nav-links a:hover { color:var(--gold); background:rgba(200,169,110,.08); }
.nav-links .btn-login { background:var(--gold); color:var(--navy); font-weight:700; margin-left:.5rem; }
.nav-links .btn-login:hover { background:var(--gold2); color:var(--navy); }

/* ── HERO ── */
.hero {
    min-height:100vh;
    background:linear-gradient(135deg,rgba(10,22,40,.92) 0%,rgba(13,31,66,.85) 40%,rgba(26,58,107,.78) 70%,rgba(10,22,40,.92) 100%),
        url('hcc-front.png') center/cover no-repeat;
    display:flex; align-items:center; justify-content:center; text-align:center;
    padding:130px 2rem 5rem; position:relative; overflow:hidden;
}
.hero::before {
    content:''; position:absolute; inset:0;
    background:radial-gradient(ellipse 60% 60% at 20% 50%,rgba(200,169,110,.07) 0%,transparent 70%),
               radial-gradient(ellipse 60% 60% at 80% 50%,rgba(26,58,107,.25) 0%,transparent 70%);
}
.hero-content { position:relative; z-index:1; max-width:860px; }
.hero-badge {
    display:inline-flex; align-items:center; gap:8px;
    background:rgba(200,169,110,.1); border:1px solid rgba(200,169,110,.35);
    color:var(--gold); padding:.4rem 1.4rem; border-radius:30px;
    font-size:.75rem; font-weight:700; letter-spacing:2px; text-transform:uppercase; margin-bottom:2.2rem;
}
.hero h1 {
    font-family:'Playfair Display',serif;
    font-size:clamp(2.8rem,6.5vw,5.5rem); font-weight:900; line-height:1.08;
    margin-bottom:.4rem; color:var(--white); text-shadow:0 2px 30px rgba(0,0,0,.4);
}
.hero h1 span { color:var(--gold); }
.hero-tagline {
    font-family:'Playfair Display',serif; font-style:italic;
    font-size:clamp(1.2rem,2.5vw,1.9rem); color:var(--gold2); margin-bottom:1.8rem; opacity:.9;
}
.hero-desc { font-size:1rem; color:var(--gray); line-height:1.8; max-width:620px; margin:0 auto 3rem; }
.hero-btns { display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; }
.btn-primary {
    display:inline-flex; align-items:center; gap:8px;
    background:var(--gold); color:var(--navy); padding:.9rem 2.2rem;
    border-radius:6px; font-weight:700; font-size:.92rem; text-decoration:none;
    letter-spacing:.3px; transition:all .3s; border:2px solid var(--gold);
}
.btn-primary:hover { background:var(--gold2); border-color:var(--gold2); transform:translateY(-2px); box-shadow:0 10px 28px rgba(200,169,110,.45); }
.btn-outline {
    display:inline-flex; align-items:center; gap:8px;
    background:transparent; color:var(--white); padding:.9rem 2.2rem;
    border-radius:6px; font-weight:600; font-size:.92rem; text-decoration:none;
    letter-spacing:.3px; transition:all .3s; border:2px solid rgba(255,255,255,.25);
}
.btn-outline:hover { border-color:var(--gold); color:var(--gold); transform:translateY(-2px); }
.scroll-hint {
    position:absolute; bottom:2rem; left:50%; transform:translateX(-50%);
    display:flex; flex-direction:column; align-items:center; gap:.5rem;
    color:var(--gray2); font-size:.72rem; letter-spacing:2px; text-transform:uppercase;
    animation:bounce 2s infinite;
}
.scroll-hint::after { content:''; width:1px; height:40px; background:linear-gradient(var(--gold),transparent); }
@keyframes bounce { 0%,100%{ transform:translateX(-50%) translateY(0); } 50%{ transform:translateX(-50%) translateY(-6px); } }

/* ── SHARED ── */
section { padding:6rem 2rem; }
.container { max-width:1100px; margin:0 auto; }
.section-eyebrow {
    font-size:.72rem; letter-spacing:3px; text-transform:uppercase;
    color:var(--gold); font-weight:700; margin-bottom:.8rem;
    display:flex; align-items:center; gap:10px;
}
.section-eyebrow::before { content:''; width:30px; height:2px; background:var(--gold); }
.section-title { font-family:'Playfair Display',serif; font-size:clamp(2rem,4vw,2.9rem); font-weight:700; line-height:1.2; margin-bottom:1.2rem; color:var(--white); }
.section-title span { color:var(--gold); }
.gold-line { width:70px; height:3px; background:linear-gradient(90deg,var(--gold),var(--gold2)); border-radius:2px; margin-bottom:2rem; }

/* ── ABOUT ── */
.about-section { background:var(--navy); }
.about-grid { display:grid; grid-template-columns:1fr 1fr; gap:5rem; align-items:center; }
.about-text p { color:var(--gray); line-height:1.85; margin-bottom:1.1rem; font-size:.97rem; }
.about-stats { display:grid; grid-template-columns:1fr 1fr; gap:1.2rem; margin-top:2.5rem; }
.stat-card { background:rgba(200,169,110,.07); border:1px solid rgba(200,169,110,.18); border-radius:10px; padding:1.4rem; text-align:center; transition:all .3s; }
.stat-card:hover { background:rgba(200,169,110,.13); border-color:rgba(200,169,110,.4); }
.stat-num { font-family:'Playfair Display',serif; font-size:2.2rem; font-weight:700; color:var(--gold); line-height:1; }
.stat-lbl { font-size:.72rem; color:var(--gray2); text-transform:uppercase; letter-spacing:1.2px; margin-top:.4rem; }
.about-img { border-radius:14px; overflow:hidden; border:2px solid rgba(200,169,110,.2); box-shadow:0 25px 70px rgba(0,0,0,.5); }
.about-img img { width:100%; height:430px; object-fit:cover; display:block; }

/* ── VISION MISSION ── */
.vm-section { background:linear-gradient(160deg,var(--navy3) 0%,var(--navy2) 50%,var(--navy3) 100%); }
.vm-header { text-align:center; margin-bottom:3.5rem; }
.vm-grid { display:grid; grid-template-columns:1fr 1fr; gap:2rem; }
.vm-card {
    background:rgba(255,255,255,.03); border:1px solid rgba(200,169,110,.18);
    border-radius:14px; padding:2.8rem; position:relative; overflow:hidden; transition:all .3s;
}
.vm-card:hover { background:rgba(255,255,255,.05); border-color:rgba(200,169,110,.35); transform:translateY(-4px); box-shadow:0 20px 50px rgba(0,0,0,.3); }
.vm-card::before { content:''; position:absolute; top:0; left:0; right:0; height:3px; background:linear-gradient(90deg,var(--gold),var(--gold2),transparent); }
.vm-card-icon { font-size:2.5rem; margin-bottom:1.2rem; display:block; }
.vm-card h3 { font-family:'Playfair Display',serif; font-size:1.6rem; color:var(--gold); margin-bottom:1.2rem; }
.vm-card p { color:var(--gray); line-height:1.85; font-size:.96rem; }

/* ── CORE VALUES ── */
.values-section { background:var(--navy); }
.values-header { text-align:center; margin-bottom:3.5rem; }
.values-grid {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:2rem;
    max-width:960px;
    margin:0 auto;
}
.value-card {
    background:rgba(200,169,110,.05); border:1px solid rgba(200,169,110,.12);
    border-radius:14px; padding:2.8rem 2rem; text-align:center; transition:all .35s;
    position:relative; overflow:hidden;
}
.value-card::before {
    content:''; position:absolute; top:0; left:0; right:0; height:3px;
    background:linear-gradient(90deg,var(--gold),var(--gold2),transparent);
}
.value-card:hover { background:rgba(200,169,110,.1); border-color:rgba(200,169,110,.4); transform:translateY(-5px); box-shadow:0 16px 40px rgba(0,0,0,.3); }
.value-icon { font-size:2.6rem; margin-bottom:.8rem; display:block; }
.value-latin {
    font-family:'Playfair Display',serif; font-style:italic;
    font-size:.78rem; color:var(--gold2); letter-spacing:2.5px;
    text-transform:uppercase; margin-bottom:.25rem; opacity:.75;
}
.value-card h4 { font-family:'Playfair Display',serif; font-size:1.25rem; color:var(--gold); margin-bottom:.9rem; }
.value-card p { font-size:.88rem; color:var(--gray2); line-height:1.75; }

/* ── SYSTEM ── */
.system-section { background:linear-gradient(160deg,var(--navy3) 0%,var(--navy) 100%); text-align:center; }
.system-features { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:1.8rem; margin:3.5rem 0; }
.feature-card { background:rgba(255,255,255,.03); border:1px solid rgba(200,169,110,.12); border-radius:12px; padding:2.2rem; transition:all .3s; }
.feature-card:hover { transform:translateY(-5px); border-color:rgba(200,169,110,.35); background:rgba(200,169,110,.05); }
.feature-icon { font-size:2.6rem; margin-bottom:1rem; display:block; }
.feature-card h4 { font-family:'Playfair Display',serif; color:var(--gold); margin-bottom:.6rem; font-size:1.1rem; }
.feature-card p { font-size:.86rem; color:var(--gray2); line-height:1.7; }

/* ── FOOTER ── */
footer { background:#040b18; border-top:1px solid rgba(200,169,110,.12); padding:3.5rem 2rem 2rem; text-align:center; }
.footer-logo {
    width:65px; height:65px; border-radius:50%; background:#fff; overflow:hidden;
    display:flex; align-items:center; justify-content:center;
    border:2px solid rgba(200,169,110,.35); box-shadow:0 0 20px rgba(200,169,110,.2);
    margin:0 auto 1rem;
}
.footer-logo img { width:100%; height:100%; object-fit:cover; border-radius:50%; }
footer h3 { font-family:'Playfair Display',serif; color:var(--gold); font-size:1.2rem; margin-bottom:.3rem; }
footer .address { color:var(--gray2); font-size:.85rem; margin-bottom:1.5rem; }
.footer-links { display:flex; gap:1.5rem; justify-content:center; flex-wrap:wrap; margin-bottom:2rem; }
.footer-links a { color:var(--gray2); text-decoration:none; font-size:.85rem; transition:color .2s; }
.footer-links a:hover { color:var(--gold); }
.footer-copy { color:rgba(255,255,255,.2); font-size:.78rem; border-top:1px solid rgba(255,255,255,.05); padding-top:1.5rem; margin-top:.5rem; }

@media(max-width:900px) {
    .about-grid,.vm-grid { grid-template-columns:1fr; gap:2.5rem; }
    .about-img { display:none; }
    .values-grid { grid-template-columns:1fr; }
}
@media(max-width:640px) {
    nav { padding:0 1.2rem; }
    .nav-title p { display:none; }
    .nav-links a:not(.btn-login) { display:none; }
    section { padding:4rem 1.5rem; }
}
</style>
</head>
<body>

<nav>
    <a class="nav-brand" href="index.php">
        <div class="nav-logo"><img src="hcc-logo.png" alt="HCC Logo"></div>
        <div class="nav-title">
            <h1>Holy Cross College</h1>
            <p>Sta. Ana, Pampanga</p>
        </div>
    </a>
    <div class="nav-links">
        <a href="#about">About</a>
        <a href="#vision">Vision &amp; Mission</a>
        <a href="#values">Core Values</a>
        <a href="viewer.php">View Schedule</a>
        <a href="login.php" class="btn-login">Admin Login</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-badge">✦ Established in 1945 &nbsp;·&nbsp; Sta. Ana, Pampanga</div>
        <h1>Holy Cross <span>College</span></h1>
        <p class="hero-tagline">"The School With A Heart"</p>
        <p class="hero-desc">Holy Cross Academy was the first private Catholic school established in Sta. Ana, Pampanga — founded on November 29, 1945 by the late Very Rev. Msgr. Fernando C. Lansangan. Now powered by a smart, conflict-free classroom scheduling system.</p>
        <div class="hero-btns">
            <a href="viewer.php" class="btn-primary">🗓 View Room Schedule</a>
            <a href="#about" class="btn-outline">✦ Learn About HCC</a>
        </div>
    </div>
    <div class="scroll-hint">Scroll</div>
</section>

<!-- ABOUT -->
<section class="about-section" id="about">
    <div class="container">
        <div class="about-grid">
            <div class="about-text">
                <p class="section-eyebrow">About The School</p>
                <h2 class="section-title">A Legacy of<br><span>Catholic Education</span></h2>
                <div class="gold-line"></div>
                <p>Holy Cross College, formerly known as Holy Cross Academy, was founded on <strong style="color:var(--gold2)">November 29, 1945</strong> by the late Very Rev. Msgr. Fernando C. Lansangan. It is proudly the first private Catholic school established in Sta. Ana, Pampanga.</p>
                <p>For nearly eight decades, Holy Cross College has remained steadfast in its commitment to providing quality Catholic education that forms the whole person — intellectually, morally, and spiritually — guided by the enduring teachings of the Holy Cross.</p>
                <p>Today, Holy Cross College continues to serve the community of Sta. Ana and surrounding municipalities, producing graduates who are academically excellent, socially responsible, and deeply grounded in Christian values.</p>
                <div class="about-stats">
                    <div class="stat-card"><div class="stat-num">79+</div><div class="stat-lbl">Years of Excellence</div></div>
                    <div class="stat-card"><div class="stat-num">1945</div><div class="stat-lbl">Year Founded</div></div>
                    <div class="stat-card"><div class="stat-num">70+</div><div class="stat-lbl">Classrooms</div></div>
                    <div class="stat-card"><div class="stat-num">1st</div><div class="stat-lbl">Catholic School in Sta. Ana</div></div>
                </div>
            </div>
            <div class="about-img">
                <img src="hcc-drone.jpg" alt="Holy Cross College Campus Aerial View">
            </div>
        </div>
    </div>
</section>

<!-- VISION & MISSION -->
<section class="vm-section" id="vision">
    <div class="container">
        <div class="vm-header">
            <p class="section-eyebrow" style="justify-content:center;">Our Foundation</p>
            <h2 class="section-title" style="text-align:center;">Vision &amp; Mission</h2>
            <div class="gold-line" style="margin:0 auto;"></div>
        </div>
        <div class="vm-grid">
            <div class="vm-card">
                <span class="vm-card-icon">👁️</span>
                <h3>Our Vision</h3>
                <p>HCC envisions itself as a leading formator of God-centered, service-responsive, ecologically engaged, and innovative citizens in the region through accessible quality education.</p>
            </div>
            <div class="vm-card">
                <span class="vm-card-icon">🎯</span>
                <h3>Our Mission</h3>
                <p>HCC provides holistic character formation and strong faith in God, high sense of civic-mindedness, nationalism, and eco-stewardship through transformative instruction, research, production and extension services.</p>
            </div>
        </div>
    </div>
</section>

<!-- CORE VALUES -->
<section class="values-section" id="values">
    <div class="container">
        <div class="values-header">
            <p class="section-eyebrow" style="justify-content:center;">What We Stand For</p>
            <h2 class="section-title" style="text-align:center;">Core Values</h2>
            <div class="gold-line" style="margin:0 auto;"></div>
        </div>
        <div class="values-grid">

            <div class="value-card">
                <span class="value-icon">✝️</span>
                <p class="value-latin">Fides</p>
                <h4>Faith</h4>
                <p>We uphold solidarity and harmony in faith and spirituality through values and religious education.</p>
            </div>

            <div class="value-card">
                <span class="value-icon">🤝</span>
                <p class="value-latin">Caritas</p>
                <h4>Charity</h4>
                <p>We commit service-responsive leadership through relevance and social responsibility.</p>
            </div>

            <div class="value-card">
                <span class="value-icon">🕊️</span>
                <p class="value-latin">Libertas</p>
                <h4>Liberty</h4>
                <p>We stand for truth, integrity and excellence in the pursuit of our mission.</p>
            </div>

        </div>
    </div>
</section>

<!-- SYSTEM -->
<section class="system-section" id="system">
    <div class="container">
        <p class="section-eyebrow" style="justify-content:center;">Digital Solution</p>
        <h2 class="section-title" style="text-align:center;">Smart Classroom<br><span>Scheduling System</span></h2>
        <div class="gold-line" style="margin:0 auto 1.5rem;"></div>
        <p style="color:var(--gray);max-width:620px;margin:0 auto;line-height:1.8;font-size:.98rem;">Our conflict-free scheduling system ensures every classroom is optimally utilized — no double-bookings, full transparency, and easy access for students and faculty alike.</p>
        <div class="system-features">
            <div class="feature-card"><span class="feature-icon">🚫</span><h4>No Conflict Guarantee</h4><p>Automatic detection prevents double-booking any classroom in the same time slot — ever.</p></div>
            <div class="feature-card"><span class="feature-icon">🔍</span><h4>Live Search</h4><p>Search subjects, instructors, or sections — results update instantly as you type.</p></div>
            <div class="feature-card"><span class="feature-icon">📸</span><h4>Room Photos</h4><p>Every classroom shows an uploaded photo so students can easily identify the right room.</p></div>
            <div class="feature-card"><span class="feature-icon">🔒</span><h4>Role-Based Access</h4><p>Admins manage all schedules. Viewers browse rooms — secure and simple.</p></div>
        </div>
        <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;margin-top:1rem;">
            <a href="viewer.php" class="btn-primary">🗓 Browse Schedule</a>
            <a href="login.php"  class="btn-outline">🔑 Admin Login</a>
        </div>
    </div>
</section>

<footer>
    <div class="footer-logo"><img src="hcc-logo.png" alt="HCC Logo"></div>
    <h3>Holy Cross College</h3>
    <p class="address">Sta. Lucia, Sta. Ana, Pampanga, Philippines</p>
    <div class="footer-links">
        <a href="index.php">Home</a>
        <a href="#about">About</a>
        <a href="#vision">Vision &amp; Mission</a>
        <a href="#values">Core Values</a>
        <a href="viewer.php">Schedule Viewer</a>
        <a href="login.php">Admin Login</a>
    </div>
    <p class="footer-copy">&copy; <?= date('Y') ?> Holy Cross College &mdash; Classroom Scheduling System. All Rights Reserved.</p>
</footer>

</body>
</html>