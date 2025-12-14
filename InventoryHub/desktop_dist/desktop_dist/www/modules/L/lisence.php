<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>License Expired</title>
        <style>
            :root{--bg:#0f1724;--card:#0b1320;--accent:#ff6b6b;--muted:#9aa4b2}
            html,body{height:100%;margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,'Helvetica Neue',Arial}
            body{background:linear-gradient(180deg,#071229 0%,#071b2e 60%);color:#e6eef6;display:flex;align-items:center;justify-content:center}
            .wrap{width:92%;max-width:980px;background:linear-gradient(180deg,rgba(255,255,255,0.02),rgba(0,0,0,0.12));border-radius:12px;padding:28px 28px 22px;box-shadow:0 10px 30px rgba(2,6,23,0.6);display:flex;gap:22px;align-items:center}
            .illustration{flex:0 0 180px;height:180px;border-radius:10px;background:linear-gradient(135deg,#122836,#0b2434);display:flex;align-items:center;justify-content:center}
            .illustration svg{width:110px;height:110px;filter:drop-shadow(0 6px 18px rgba(0,0,0,0.6))}
            .content{flex:1}
            h1{margin:0;font-size:22px;letter-spacing:-0.2px}
            p.lead{margin:10px 0 18px;color:var(--muted)}
            .badge{display:inline-block;padding:6px 10px;border-radius:999px;background:rgba(255,107,107,0.14);color:var(--accent);font-weight:600;margin-bottom:12px}
            .actions{display:flex;gap:12px;align-items:center}
            .btn{background:transparent;border:1px solid rgba(255,255,255,0.06);color:inherit;padding:10px 14px;border-radius:8px;cursor:pointer}
            .btn.primary{background:var(--accent);border-color:transparent;color:#08101a;font-weight:700}
            .contact{margin-left:auto;text-align:right}
            .small{color:var(--muted);font-size:13px}
            footer{position:fixed;left:16px;bottom:14px;color:rgba(255,255,255,0.06);font-size:12px}
            @media(max-width:700px){.wrap{flex-direction:column;align-items:stretch}.illustration{margin:0 auto}}
        </style>
    </head>
    <body>
        <div class="wrap" role="dialog" aria-labelledby="lic-title">
            <div class="illustration" aria-hidden="true">
                <!-- lock / warning svg -->
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="g" x1="0" x2="1">
                            <stop offset="0" stop-color="#ff8a80" />
                            <stop offset="1" stop-color="#ff6b6b" />
                        </linearGradient>
                    </defs>
                    <rect x="2" y="7" width="20" height="14" rx="2" stroke="url(#g)" stroke-width="1.6" fill="rgba(255,107,107,0.03)"/>
                    <path d="M8 7V5a4 4 0 118 0v2" stroke="url(#g)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="12" cy="14" r="1.8" fill="url(#g)" />
                </svg>
            </div>
            <div class="content">
                <span class="badge">License Expired</span>
                <h1 id="lic-title">Your software license needs to be renewed</h1>
                <p class="lead">To continue using Inventory Hub, please contact your service provider to extend or renew your license. Access is restricted until the license is updated.</p>

                <div class="actions">
                    <button class="btn primary">Contact Support</button>
                   
                    <div class="contact">
                        <div class="small">Call / WhatsApp</div>
                        <div style="font-weight:700">0327-2352752</div>
                    </div>
                </div>
            </div>
        </div>
        <footer>Inventory Hub • License expired • Contact support to restore access</footer>
    </body>
</html>