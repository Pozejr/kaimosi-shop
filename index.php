<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kaimosi Online Shop</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
:root{
    --primary:#2563eb;
    --success:#16a34a;
    --dark:#111827;
    --text:#e5e7eb;
    --muted:#94a3b8;
}

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Poppins',sans-serif;
    background: radial-gradient(circle at top, #111827, #0b1220 60%, #020617);
    color:var(--text);
    overflow-x:hidden;
}

/* ===== HERO SECTION ===== */
.hero{
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    position:relative;
    padding:60px 20px;
}

/* animated background blobs */
.blob{
    position:absolute;
    width:500px;
    height:500px;
    border-radius:50%;
    filter:blur(120px);
    opacity:0.4;
    animation: float 10s infinite ease-in-out;
}

.blob.one{
    background:var(--primary);
    top:-100px;
    left:-100px;
}

.blob.two{
    background:var(--success);
    bottom:-150px;
    right:-120px;
    animation-delay:3s;
}

@keyframes float{
    0%,100%{transform:translateY(0);}
    50%{transform:translateY(-25px);}
}

/* ===== CARD ===== */
.landing-card{
    width:100%;
    max-width:600px;
    background:rgba(255,255,255,0.06);
    backdrop-filter:blur(18px);
    border:1px solid rgba(255,255,255,0.08);
    border-radius:22px;
    overflow:hidden;
    box-shadow:0 30px 80px rgba(0,0,0,0.5);

    /* animation base */
    opacity:0;
    transform:translateY(40px);
    transition:all 0.8s ease;
}

.landing-card.show{
    opacity:1;
    transform:translateY(0);
}

/* header */
.hero-header{
    padding:45px 30px;
    text-align:center;
    background:linear-gradient(135deg, var(--primary), #1d4ed8);
}

.hero-header h1{
    font-size:2rem;
    font-weight:700;
}

.hero-header p{
    opacity:0.85;
}

/* body */
.hero-body{
    padding:35px 30px;
}

/* portal buttons */
.portal{
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:18px;
    border-radius:16px;
    margin-bottom:16px;
    text-decoration:none;
    color:white;
    position:relative;

    opacity:0;
    transform:translateX(-30px);
    transition:all 0.6s ease;
}

.portal.show{
    opacity:1;
    transform:translateX(0);
}

.portal:hover{
    transform:translateY(-3px) scale(1.02);
}

.portal.customer{ background:linear-gradient(135deg,#2563eb,#3b82f6); }
.portal.staff{ background:linear-gradient(135deg,#16a34a,#22c55e); }
.portal.admin{ background:linear-gradient(135deg,#111827,#1f2937); }

.icon{
    width:52px;
    height:52px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:rgba(255,255,255,0.15);
    border-radius:14px;
    font-size:1.3rem;
}

.portal-text{
    flex:1;
    margin-left:15px;
}

.portal-text h5{
    margin:0;
    font-size:16px;
}

.portal-text small{
    opacity:0.85;
}

/* arrow */
.arrow{
    opacity:0;
    transform:translateX(-10px);
    transition:0.3s;
}

.portal:hover .arrow{
    opacity:1;
    transform:translateX(0);
}

/* footer */
.footer{
    text-align:center;
    color:var(--muted);
    font-size:13px;
    margin-top:15px;
}

/* stagger animation */
.portal:nth-child(1){transition-delay:0.1s;}
.portal:nth-child(2){transition-delay:0.2s;}
.portal:nth-child(3){transition-delay:0.3s;}

/* responsive */
@media(max-width:576px){
    .hero-header h1{font-size:1.5rem;}
}
</style>
</head>

<body>

<section class="hero">

    <div class="blob one"></div>
    <div class="blob two"></div>

    <div class="landing-card" id="card">

        <div class="hero-header">
            <h1><i class="bi bi-shop"></i> Kaimosi Online Shop</h1>
            
        </div>

        <div class="hero-body">

            <a href="customer/login.php" class="portal customer">
                <div class="icon"><i class="bi bi-person"></i></div>
                <div class="portal-text">
                    <h5>Customer Portal</h5>
                    <small>Shop & manage orders</small>
                </div>
                <div class="arrow"><i class="bi bi-arrow-right-circle-fill"></i></div>
            </a>

            <a href="staff/login.php" class="portal staff">
                <div class="icon"><i class="bi bi-people"></i></div>
                <div class="portal-text">
                    <h5>Staff Portal</h5>
                    <small>Inventory & order management</small>
                </div>
                <div class="arrow"><i class="bi bi-arrow-right-circle-fill"></i></div>
            </a>

            <a href="admin/login.php" class="portal admin">
                <div class="icon"><i class="bi bi-shield-lock"></i></div>
                <div class="portal-text">
                    <h5>Admin Portal</h5>
                    <small>System control & analytics</small>
                </div>
                <div class="arrow"><i class="bi bi-arrow-right-circle-fill"></i></div>
            </a>

            <div class="footer">
                © <?= date("Y"); ?> Kaimosi Online Shop
            </div>

        </div>
    </div>

</section>

<script>
/* ===== Framer-like entrance animation ===== */
const card = document.getElementById("card");
const portals = document.querySelectorAll(".portal");

window.addEventListener("load", () => {

    // main card animation
    setTimeout(() => {
        card.classList.add("show");
    }, 200);

    // stagger portal animations
    portals.forEach((p, i) => {
        setTimeout(() => {
            p.classList.add("show");
        }, 600 + (i * 150));
    });

});

/* optional scroll effect (future scalability) */
const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
        if(entry.isIntersecting){
            entry.target.classList.add("show");
        }
    });
});
</script>

</body>
</html>