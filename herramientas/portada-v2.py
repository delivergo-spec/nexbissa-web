import re, sys, html
src, dst, lang = sys.argv[1], sys.argv[2], sys.argv[3]
L = {
 'es': dict(paises='España · Brasil · Venezuela', como='Descubra cómo', conv='Nuestra convicción', fases='Fases del proceso', merc='Mercados', mapa='Corredor entre Brasil, Venezuela y España'),
 'en': dict(paises='Spain · Brazil · Venezuela', como='See how', conv='Our conviction', fases='Process stages', merc='Markets', mapa='Corridor between Brazil, Venezuela and Spain'),
 'pt-br': dict(paises='Espanha · Brasil · Venezuela', como='Veja como', conv='Nossa convicção', fases='Etapas do processo', merc='Mercados', mapa='Corredor entre Brasil, Venezuela e Espanha'),
}[lang]
s = open(src, encoding='utf-8').read()
def one(pat, flags=re.S):
    m = re.findall(pat, s, flags); assert len(m) == 1, (pat[:60], len(m)); return m[0]
def rep(a, b):
    global s
    assert s.count(a) == 1, (a[:70], s.count(a)); s = s.replace(a, b)

rep('<link rel="stylesheet" href="../assets/styles.css?v=20261215b">', '<link rel="stylesheet" href="../assets/styles.css?v=20261215b">\n<link rel="stylesheet" href="../assets/portada.css?v=2">')
# HERO
i = s.index('<section id="top" class="hero">'); j = s.index('</section>', i) + len('</section>'); H = s[i:j]
eyebrow = one(r'<p class="eyebrow"[^>]*>([^<]+)</p>') if False else re.search(r'<p class="eyebrow"[^>]*>([^<]+)</p>', H).group(1)
h1 = re.search(r'<h1 class="h-display">([^<]+)</h1>', H).group(1)
lead = re.search(r'<p class="lead">([^<]+)</p>', H).group(1)
actions = re.search(r'<div class="actions">\n(.*?)\n</div>', H, re.S).group(1)
alt = re.search(r'class="hero-photo" role="img" aria-label="([^"]+)"', H).group(1)
s = s[:i] + f'''<section id="top" class="hero2">
<div class="hero2-img" role="img" aria-label="{alt}"></div>
<div class="wrap">
<p class="eyebrow rv" style="color:#8FB3D9">{eyebrow}</p>
<h1 class="h-display rv" style="--d:.08s">{h1}</h1>
<p class="lead rv" style="--d:.16s">{lead}</p>
<div class="actions rv" style="--d:.24s">
{actions}
</div>
<div class="hero2-pie rv" style="--d:.32s"><span>{L['paises']}</span><a class="hero2-scroll" href="#rol"><span aria-hidden="true"></span>{L['como']}</a></div>
</div>
</section>''' + s[j:]
# STATEMENT -> pillars; quote to franja
m = re.search(r'<section class="section section--hormigon">\n<div class="wrap stack" style="gap:44px">\n<h2 class="h-section" style="font-size:clamp\(34px,5vw,48px\);max-width:860px">([^<]+)</h2>', s)
quote = m.group(1)
pil = re.findall(r'<div class="pillar[^"]*"><h3>([^<]+)</h3>', s); assert len(pil) == 3
s = s[:m.start()] + f'''<section id="rol" class="section section--hormigon">
<div class="wrap stack" style="gap:44px">
<h2 class="h-section rv" style="font-size:clamp(34px,5vw,48px);max-width:860px">{pil[0]}. {pil[1]}. {pil[2]}.</h2>''' + s[m.end():]
s = re.sub(r'<div class="pillar"><h3>', lambda mm, c=iter(['', ' style="--d:.1s"']): '<div class="pillar rv"%s><h3>' % next(c), s, count=2)
rep('<div class="pillar pillar--accent"><h3>', '<div class="pillar pillar--accent rv" style="--d:.2s"><h3>')
# quote split in two sentences: second highlighted
parts = re.split(r'(?<=\.)\s+', quote.strip(), maxsplit=1)
qhtml = parts[0] + (' <em>' + parts[1] + '</em>' if len(parts) > 1 else '')
# about
s = s.replace('<section id="about" class="section">\n<div class="wrap split">\n<div class="col-a">', '<section id="about" class="section">\n<div class="wrap split">\n<div class="col-a rv">', 1)
rep('<div class="col-b" style="font-size:18px;line-height:1.65;color:#1A2433">', '<div class="col-b rv" style="--d:.12s;font-size:18px;line-height:1.65;color:#1A2433">')
# services
n = [0]
def cardrv(mm):
    n[0] += 1; t = mm.group(0)
    return t.replace('class="card"', 'class="card rv"', 1) if 'style=' in t else t.replace('class="card"', 'class="card rv" style="--d:%.2fs"' % ((n[0]-1) % 3 * 0.08), 1)
s = re.sub(r'<(?:div|a) class="card"[^>]*>', cardrv, s)
rep('<div class="section-head">\n<div class="stack"><p class="eyebrow">', '<div class="section-head rv">\n<div class="stack"><p class="eyebrow">')
rep('<section id="startups" class="section section--azul">', f'''<section class="franja" aria-label="{L['conv']}">
<div class="franja-img" aria-hidden="true"></div>
<div class="wrap"><blockquote class="rv">{qhtml}</blockquote></div>
</section>

<section id="startups" class="section section--azul">''')
rep('<div class="hero-row">\n<div class="stack" style="flex:1 1 560px">', '<div class="hero-row rv">\n<div class="stack" style="flex:1 1 560px">')
c = iter(['0', '.1', '.2'])
s = re.sub(r'<div class="card--azul stack" style="gap:10px">', lambda mm: '<div class="card--azul stack rv" style="--d:%ss;gap:10px">' % next(c), s)
# INDUSTRIES
i = s.index('<section id="industries" class="section">'); j = s.index('</section>', i) + len('</section>'); I = s[i:j]
ie = re.search(r'<p class="eyebrow">([^<]+)</p>', I).group(1); ih = re.search(r'<h2 class="h-section">([^<]+)</h2>', I).group(1); im = re.search(r'<p class="muted">([^<]+)</p>', I).group(1)
names = re.findall(r'<span class="name">([^<]+)</span>', I); assert len(names) == 5
keys = [('energia', '#E3B341'), ('infra', '#5B8FD1'), ('tecno', '#3FB5A8'), ('logistica', '#A5B4C4'), ('crecimiento', '#8FB3D9')]
cards = '\n'.join('<div class="sect rv" style="--d:%.2fs"><div class="sect-img sect-img--%s" aria-hidden="true"></div><div class="sect-txt"><span class="k" style="background:%s" aria-hidden="true"></span><strong>%s</strong></div></div>' % (k*0.06, a, col, t) for k, ((a, col), t) in enumerate(zip(keys, names)))
s = s[:i] + f'''<section id="industries" class="section">
<div class="wrap stack" style="gap:40px">
<div class="section-head rv" style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:24px;align-items:flex-end">
<div class="stack" style="max-width:640px"><p class="eyebrow">{ie}</p><h2 class="h-section">{ih}</h2></div>
<p class="muted" style="max-width:420px">{im}</p>
</div>
<div class="sect-grid">
{cards}
</div>
</div>
</section>''' + s[j:]
# HOW
i = s.index('<ol class="grid grid--steps"'); j = s.index('</ol>', i) + len('</ol>')
steps = re.findall(r'<li class="step"><span class="num">(\d+)</span><strong>([^<]+)</strong><span class="desc">([^<]+)</span></li>', s[i:j]); assert len(steps) == 6
lis = '\n'.join('<li class="proc-step" data-desc="%s"><button type="button"><span class="proc-dot">%s</span><strong>%s</strong></button></li>' % (html.escape(d, quote=True), nn, t) for nn, t, d in steps)
s = s[:i] + f'''<div class="proc rv">
<span class="proc-line" aria-hidden="true"><i></i></span>
<ol class="proc-track" aria-label="{L['fases']}">
{lis}
</ol>
<div class="proc-panel" aria-live="polite"><span class="n">01 · {steps[0][1]}</span><p>{steps[0][2]}</p></div>
</div>''' + s[j:]
s = re.sub(r'(<section id="how" class="section section--grafito">\n<div class="wrap stack" style="gap:44px">\n<div class="stack)(" style="max-width:780px">)', r'\1 rv\2', s, count=1)
# REACH
i = s.index('<div class="grid">\n<div class="market">'); j = s.index('</div>\n<p class="muted" style="font-size:15px">', i) + len('</div>')
mk = re.findall(r'<div class="market"><span class="tag( tag--neutral)?">([^<]+)</span><span class="city">([^<]+)</span><p>([^<]+)</p></div>', s[i:j]); assert len(mk) == 3
ks = ['brasil', 'venezuela', 'espana']; imgs = ['../assets/img/nx-saopaulo.jpg', '', '../assets/img/nx-madrid.jpg']
tabs = ''.join('<button type="button" role="tab" data-k="%s" data-img="%s" aria-selected="false">%s</button>' % (ks[k], imgs[k], c3) for k, (_, _, c3, _) in enumerate(mk))
bodies = ''.join('<div class="corr-body" role="tabpanel" data-k="%s"%s><span class="tag" style="font-size:12px;font-weight:600;letter-spacing:.14em;color:%s">%s</span><span class="city" style="font-family:var(--serif);font-size:40px;line-height:1.1">%s</span><p style="font-size:17px;color:var(--texto-2)">%s</p></div>' % (ks[k], '' if k == 0 else ' hidden', 'var(--acero-texto)' if neu else 'var(--senal-texto)', tag, c3, p) for k, (neu, tag, c3, p) in enumerate(mk))
cn = {ks[k]: mk[k][2] for k in range(3)}
svg = f'''<svg viewBox="0 0 600 420" preserveAspectRatio="xMidYMid meet" role="img" aria-label="{L['mapa']}">
<defs><pattern id="pd" width="14" height="14" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.3" fill="#1F3F63"/></pattern></defs>
<rect width="600" height="420" fill="url(#pd)"/>
<path class="corr-arc" data-k="brasil venezuela" d="M 205 150 Q 175 230 255 292"/>
<path class="corr-arc" data-k="venezuela espana" d="M 205 150 Q 330 40 470 112"/>
<path class="corr-arc" data-k="brasil espana" d="M 255 292 Q 420 260 470 112"/>
<g class="corr-node" data-k="venezuela"><circle class="h" cx="205" cy="150" r="10"/><circle class="p" cx="205" cy="150" r="8"/><text x="187" y="136" text-anchor="end">{cn['venezuela']}</text></g>
<g class="corr-node" data-k="brasil"><circle class="h" cx="255" cy="292" r="10"/><circle class="p" cx="255" cy="292" r="8"/><text x="273" y="317">{cn['brasil']}</text></g>
<g class="corr-node" data-k="espana"><circle class="h" cx="470" cy="112" r="10"/><circle class="p" cx="470" cy="112" r="8"/><text x="488" y="106">{cn['espana']}</text></g>
</svg>'''
s = s[:i] + f'''<div class="corr rv">
<div class="corr-map">{svg}</div>
<div><div class="corr-tabs" role="tablist" aria-label="{L['merc']}">{tabs}</div>
<div class="corr-card"><div class="corr-photo" aria-hidden="true"></div>{bodies}</div></div>
</div>''' + s[j:]
s = re.sub(r'(<section id="reach" class="section">\n<div class="wrap stack" style="gap:40px">\n<div class="stack)(" style="max-width:780px">)', r'\1 rv\2', s, count=1)
# fees / contact
s = re.sub(r'(<section class="section section--hormigon">\n<div class="wrap split">\n<div class="col-a)(">)', r'\1 rv\2', s, count=1)
rep('<h2 class="h-big" style="max-width:800px">', '<h2 class="h-big rv" style="max-width:800px">')
rep('<script src="../assets/ticker.js?v=2" defer></script>', '<script src="../assets/portada.js?v=2" defer></script>\n<script src="../assets/ticker.js?v=2" defer></script>')
assert s.count(' rv') >= 30, s.count(' rv')
open(dst, 'w', encoding='utf-8').write(s)
print(lang, 'ok', s.count(' rv'), 'quote:', qhtml[:60])
