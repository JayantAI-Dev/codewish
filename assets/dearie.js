/* Dearie: Dearest's little helper. A soft heart who greets visitors, cheers them through the order form,
   gives tips where people tend to get stuck, and answers questions from a built-in knowledge base
   (no AI service, nothing sent anywhere). Silent, easy to hide, and calm for people who prefer less motion. */
(function () {
  'use strict';
  if (window.__dearie) return; window.__dearie = true;
  const $ = (id) => document.getElementById(id);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const store = { get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }, set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} } };
  const ss = { get(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }, set(k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} } };
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const isHidden = () => Date.now() < +(store.get('dearie-hide') || 0);

  /* ---------- live facts (prices follow the site's own price list) ---------- */
  const D = () => window.__dearest || null;
  const P = () => (D() && D().PR) || null;
  const readForm = () => { try { return D() ? D().read() : null; } catch (e) { return null; } };
  const inr = (n) => '₹' + Number(n).toLocaleString('en-IN');
  const price = (occ) => { const p = P(); if (!p) return null; return (p.active ? p.launch : p.regular)[occ]; };
  const reg = (occ) => { const p = P(); return p ? p.regular[occ] : null; };
  function priceList() {
    const p = P(); if (!p) return 'Prices start from ₹149 with the launch offer. You see the exact total before you pay.';
    const row = (label, occ) => `<li>${label}: <b>${inr(price(occ))}</b>${p.active && price(occ) < reg(occ) ? ` <s>${inr(reg(occ))}</s>` : ''}</li>`;
    return `${p.active ? `🎉 Launch prices right now (${p.left} spot${p.left === 1 ? '' : 's'} left):` : 'Our prices:'}<ul>`
      + row('Birthday, best friend, apology, farewell', 'Birthday surprise') + row('Anniversary, proposal', 'Anniversary')
      + row('Wedding invite', 'Wedding invite') + `<li>Something else: from <b>${inr(price('Something else'))}</b></li></ul>`
      + `Every page includes 3 sections, then ${inr(p.extra || 50)} per extra section, and never more than ${inr(p.cap || 1999)}. Photos, your song and 3 rounds of changes are free. You see the exact total before paying.`;
  }

  /* ---------- the brain: questions it can answer ---------- */
  const goBtn = (step, label) => `<button type="button" class="dz-act" data-go="step:${step}">${label}</button>`;
  const go = (step) => `<button type="button" class="dz-act" data-go="${step}">${step === 'start' ? 'Start my page ✨' : 'Take me there'}</button>`;
  const KB = [
    { id: 'price', q: 'How much does it cost?', k: ['price', 'cost', 'kitna', 'kitne', 'kitni', 'rate', 'charge', 'charges', 'paise', 'rs', 'rupees', 'fee', 'fees', 'pricing', 'how much', 'costly', 'cheap', 'budget', 'amount', 'paisa'], a: () => priceList() + go('start') },
    { id: 'launch', q: 'Is there an offer?', k: ['offer', 'discount', 'launch', 'deal', 'coupon', 'sale', 'special'], a: () => { const p = P(); return p && p.active ? `Yes! Our first customers get launch prices, and <b>${p.left} spot${p.left === 1 ? '' : 's'}</b> are left. Birthdays from <b>${inr(price('Birthday surprise'))}</b> instead of ${inr(reg('Birthday surprise'))}. ${go('start')}` : 'The launch offer has ended, but every page still includes 3 sections, photos, your song and 3 rounds of changes. And if a friend shares their Dearest Circle code with you, they earn a little thank-you 💗'; } },
    { id: 'time', q: 'How fast will I get it?', k: ['fast', 'time', 'kab', 'when', 'deliver', 'delivery', 'milega', 'ready', 'quick', 'hours', 'tonight', 'today', 'urgent', 'der', 'jaldi', 'soon'], a: () => 'Your page link arrives by email <b>within 4 hours</b> of paying, day or night, and usually in 1 to 2 hours. If it ever takes longer than 24 hours, you get a full refund.' },
    { id: 'how', q: 'How does it work?', k: ['how', 'work', 'works', 'process', 'steps', 'kaise', 'order', 'procedure', 'how does'], a: () => 'It takes about 3 minutes:<ol><li>Answer a few simple questions (who it\'s for, your story, photos).</li><li>Pay securely.</li><li>Get your page link by email, ready to send on WhatsApp.</li></ol>No writing skills needed, just tell us in your own words. ' + go('start') },
    { id: 'make', q: 'Help me make a page ✨', k: [], a: () => '' },
    { id: 'studio', q: 'What is Dearie Studio? 🎨', k: ['studio', 'dearie studio', 'ai designer', 'generate', 'prompt', 'see it first', 'preview first'], a: () => 'In Dearie Studio you just describe the page, in any language, and I design an original, animated page in about a minute. You see it right away, change anything by chatting, and only pay if you love it 💗 You get 6 free tries every 12 hours.<br><button type="button" class="dz-act" data-go="studio">Open Dearie Studio 🎨</button>' },
    { id: 'what', q: 'What is Dearest?', k: ['what', 'dearest', 'kya', 'about', 'website', 'idea', 'exactly', 'explain'], a: () => 'Dearest turns your wishes into a <b>personal website</b> made just for the person you love: their photos, your song, a letter, little games and a surprise. You send them one link instead of the usual "HBD" message 💌' },
    { id: 'motion', q: 'What is motion magic?', k: ['motion', 'magic', 'camera', 'wave', 'smile', 'clap', 'run', 'candles', 'mic', 'microphone', 'balloon', 'reveal', 'unlock'], a: () => 'Motion magic is our signature ✨ The page reacts to them: they <b>wave</b> to blow out the candles, <b>smile</b> to reveal a surprise, <b>clap</b> to pop balloons or <b>run on the spot</b> to unlock a letter. It uses the phone\'s camera or mic for that moment only, fully on the phone: nothing is recorded or sent anywhere.' },
    { id: 'photos', q: 'Do I need photos?', k: ['photo', 'photos', 'pic', 'pics', 'picture', 'pictures', 'image', 'images', 'later', 'tasveer', 'selfie'], a: () => 'Photos make it feel like yours, but you can <b>add them later</b>. Tick "I\'ll add photos & song later" and we\'ll send a first draft with lovely illustrations, plus a button to add your photos and song whenever you\'re ready (up to 7 days after delivery, free).' },
    { id: 'song', q: 'Can I add our song?', k: ['song', 'music', 'gaana', 'gana', 'audio', 'mp3', 'track', 'bollywood', 'play'], a: () => 'Yes! Upload your song as an MP3 or M4A (up to 10 MB) and tell us when it should start playing. Please use a song you\'re happy to share, since it plays on the page.' },
    { id: 'changes', q: 'Can I make changes after?', k: ['change', 'changes', 'edit', 'edits', 'modify', 'correct', 'mistake', 'badal', 'update', 'revision', 'fix', 'typo', 'spelling'], a: () => 'Yes, <b>3 rounds of changes are free</b> (then ₹49 a round). Use the "Ask for a change" button in your email within <b>2 hours of first opening your page</b>. After that the page is locked, but you can still email hello@fromdearest.tech and we\'ll see what we can do.' },
    { id: 'refund', q: 'What about refunds?', k: ['refund', 'refunds', 'money back', 'wapas', 'cancel', 'cancellation', 'return'], a: () => 'Full refund if we can\'t deliver within 24 hours, or if you cancel before delivery. After delivery, refunds are possible only within the 2-hour window from first opening your page, if something is genuinely broken. Refunds go back via Razorpay in 5 to 7 working days. <a href="/refunds/">Read the refund policy</a>' },
    { id: 'wedding', q: 'Tell me about wedding invites', k: ['wedding', 'shaadi', 'shadi', 'vivah', 'marriage', 'invite', 'invitation', 'sangeet', 'haldi', 'mehendi', 'reception', 'engagement', 'rsvp', 'guests'], a: () => `A wedding invite website for all your guests: every function with date, time, venue and map, a countdown, RSVP on WhatsApp and your song, in the theme you choose (Rajasthani, pastel floral, royal maroon and gold…). Choose your photos, an illustrated couple or traditional art. ${price('Wedding invite') ? `It's <b>${inr(price('Wedding invite'))}</b>, and you can` : 'You can'} add an <b>MP4 video invite for ₹199</b> to forward on WhatsApp. ${go('start')}` },
    { id: 'video', q: 'Can I get a video?', k: ['video', 'mp4', 'reel', 'clip', 'status'], a: () => 'For wedding invites, yes: tick "Also send it as a video invite" for <b>₹199</b> and we email you a vertical MP4 with your names, every function and your song, in the same design, along with your website link.' },
    { id: 'pay', q: 'How do I pay?', k: ['pay', 'payment', 'upi', 'gpay', 'phonepe', 'paytm', 'card', 'netbanking', 'razorpay', 'secure', 'safe pay'], a: () => 'Payment is through <b>Razorpay</b>: UPI (GPay, PhonePe, Paytm), cards and netbanking. It\'s secure, and we never see or store your card or UPI details.' },
    { id: 'privacy', q: 'Is it private?', k: ['private', 'privacy', 'safe', 'secure data', 'public', 'google', 'search', 'share', 'who can see', 'data'], a: () => 'Your page is at its own address, not listed anywhere and hidden from search engines, so only people with the link can open it. Until you order we keep only your first name and choices. <a href="/privacy/">Privacy policy</a>' },
    { id: 'online', q: 'How long does it stay online?', k: ['expire', 'expiry', 'forever', 'stay', 'online', 'months', 'year', 'delete', 'remove', 'take down', 'kab tak'], a: () => 'Your page stays online for <b>at least 12 months</b> from delivery. Want it taken down sooner? Just email hello@fromdearest.tech.' },
    { id: 'hindi', q: 'Can I write in Hindi?', k: ['hindi', 'hinglish', 'language', 'bhasha', 'english', 'telugu', 'tamil', 'marathi', 'bengali', 'gujarati'], a: () => 'Of course! Write your story in English, Hindi or Hinglish, short points and spelling mistakes are fine. We turn it into something beautiful. If you want the page itself in Hindi, just say so in your story (wedding invites have a language option).' },
    { id: 'write', q: "I don't know what to write", k: ['write', 'writing', 'story', 'kya likhu', 'likhna', 'words', 'letter', 'message', 'content', 'ideas', 'idea', 'not good'], a: () => 'No writing skills needed! Just tell us like you\'d tell a friend: how you met, an inside joke, what you love about them, a memory. Even short points work. We make the words beautiful 💌<br>Or I can ask you a few quick questions and write it down for you: <button type="button" class="dz-act" data-go="story-help">Write it with me ✍️</button>' },
    { id: 'storyhelp', q: 'Help me write my story', k: ['help me write', 'write for me', 'write with me', 'story help', 'help with story', 'help writing', 'likh do', 'likhne mein'], a: () => { setTimeout(startStory, 400); return 'Of course! Let\'s write it together ✍️'; } },
    { id: 'pick', q: 'Pick sections for me', k: ['pick for me', 'choose for me', 'suggest', 'recommend', 'which sections', 'what sections', 'best sections', 'not sure what to pick', 'sections'], a: () => { const n = pickForMe(); return n ? `Done! I picked <b>${esc(n.join(', '))}</b> for a ${esc(occName())}. Change anything you like on the sections step 💗` : 'Pick an occasion first, and then I can suggest the perfect sections for it! ' + goBtn('occasion', 'Choose the occasion'); } },
    { id: 'brief', q: 'Is my brief good enough?', k: ['brief', 'good enough', 'enough', 'check my', 'is it okay', 'is this ok', 'missing', 'complete', 'kya bacha', 'theek hai'], a: () => meterHTML() },
    { id: 'theme', q: 'Help me describe my theme', k: ['theme', 'colour', 'colours', 'color', 'colors', 'design', 'style', 'look', 'mood', 'font', 'fonts', 'motif', 'motifs', 'vibe', 'aesthetic'], a: () => themeCard() },
    { id: 'examples', q: 'Can I see examples?', k: ['example', 'examples', 'sample', 'samples', 'demo', 'preview', 'see', 'show', 'portfolio', 'dekh', 'look like'], a: () => 'Yes! Have a look at real pages we\'ve made in the stories section. <button type="button" class="dz-act" data-scroll="stories">Show me examples</button>' },
    { id: 'occasions', q: 'What occasions can I choose?', k: ['occasion', 'occasions', 'birthday', 'anniversary', 'proposal', 'apology', 'sorry', 'farewell', 'friend', 'bestie', 'propose', 'valentine', 'mother', 'father', 'thank', 'congratulate', 'congratulations', 'congrats', 'graduation', 'results', 'exam', 'percentage', 'baby shower', 'promotion', 'new job'], a: () => 'Congratulations pages too 🎉 (finishing studies, great results, a new job, baby showers and more). Birthdays, best friends, anniversaries, proposals, apologies, farewells and thank-yous, wedding invites, and "something else" for anything special (Valentine\'s, Mother\'s Day, a promotion…). ' + go('start') },
    { id: 'circle', q: 'Can I earn by sharing?', k: ['earn', 'refer', 'referral', 'circle', 'commission', 'share code', 'code', 'affiliate', 'money'], a: () => 'Yes! Join the <b>Dearest Circle</b> for free and get your own code. When someone orders with it, you earn 10% (15% after 25 delivered pages, 20% after 50), paid every Friday. <a href="/circle/">Join the Circle</a>' },
    { id: 'contact', q: 'Talk to the team 💬', k: ['contact', 'help', 'call', 'number', 'whatsapp', 'email', 'mail', 'support', 'talk', 'human', 'person', 'instagram', 'dm', 'corporate', 'bulk', 'business', 'company', 'collab', 'collaboration', 'partner', 'custom request'], a: () => 'Send us a message right here and we\'ll reply by email 💌<br><button type="button" class="dz-act" data-go="help">Message the Dearest team 💬</button><br><small>Or email <a href="mailto:hello@fromdearest.tech">hello@fromdearest.tech</a>, or DM <a href="https://instagram.com/dearest.tech" target="_blank" rel="noopener">@dearest.tech</a> on Instagram.</small>' },
    { id: 'schedule', q: 'Can it arrive on their birthday?', k: ['schedule', 'midnight', '12', 'exact time', 'surprise time', 'date', 'on the day', 'advance', 'early'], a: () => 'You get the link first, and <b>you</b> decide when to send it, so the surprise is perfectly timed (midnight wishes work great!). In the form, tell us the date you need it by, and order a little early to be safe.' },
    { id: 'hi', q: '', k: ['hi', 'hello', 'hey', 'namaste', 'hii', 'heyy', 'yo', 'sup'], a: () => 'Hi there! 💗 I\'m Dearie, Dearest\'s little helper. Ask me anything about making a page, or tap a question below.' },
    { id: 'thanks', q: '', k: ['thanks', 'thank you', 'thankyou', 'thx', 'shukriya', 'dhanyavad', 'great', 'cool', 'nice', 'awesome', 'ok', 'okay'], a: () => 'Anytime! 💗 I\'m right here if you need me.' },
  ];
  const SUGGEST_ALL = ['make', 'studio', 'price', 'time', 'contact', 'motion', 'storyhelp', 'theme', 'brief', 'pick', 'photos', 'wedding', 'examples'];
  const SUGGEST = new Proxy([], { get: (t, k) => { const l = window.__studioOpen ? SUGGEST_ALL : SUGGEST_ALL.filter((x) => x !== 'studio'); const v = l[k]; return typeof v === 'function' ? v.bind(l) : v; } });
  const GENERIC = new Set(['what', 'how', 'see', 'show', 'code', 'money', 'date', '12', 'share', 'data', 'play', 'when', 'time', 'kya', 'about', 'help', 'order', 'stay', 'ok', 'okay', 'sections', 'nice', 'great', 'cool', 'idea', 'early']);
  const norm = (s) => ' ' + s.toLowerCase().replace(/[^a-z0-9₹\u0900-\u097f\s]/g, ' ').replace(/\s+/g, ' ').trim() + ' ';
  function answer(text) {
    const t = norm(text); let best = null, score = 0;
    for (const e of KB) {
      if (e.id === 'studio' && !window.__studioOpen) continue;
      let s = 0; for (const k of e.k) if (t.includes(' ' + k + ' ') || (k.length > 4 && t.includes(k))) s += GENERIC.has(k) ? 0.5 : k.includes(' ') ? 2 : 1;
      if (e.id === 'how' && /\b(much|long)\b/.test(t)) s -= 2;                      // "how much" / "how long" mean price / time
      if (e.id === 'what' && s && t.includes('motion')) s -= 2;
      if (s > score) { score = s; best = e; }
    }
    return best && score >= 1 ? best : null;
  }

  /* ---------- actions on the form ---------- */
  const occName = () => { const f = readForm(); return f && f.occ ? (f.occ === 'Something else' ? 'special occasion' : f.occ.toLowerCase()) : ''; };
  const PICKS = { 'Birthday surprise': ['Wave out the candles', 'Photo gallery', "Friends' wishes wall"], 'Best friend': ['Clap to pop', 'Photo gallery', 'Quiz about you two'],
    'Apology': ['Smile to reveal', 'Love letter', 'Memory timeline'], 'Farewell & thank you': ['Run to unlock', 'Memory timeline', "Friends' wishes wall"],
    'Anniversary': ['Smile to reveal', 'Memory timeline', 'Reasons I love you'], 'Proposal': ['Smile to reveal', 'Love letter', 'Memory timeline'],
    'Wedding invite': ['Photo gallery', 'Countdown', "Friends' wishes wall"], 'Congratulations': ['Clap to pop', 'Photo gallery', "Friends' wishes wall"], 'Something else': ['Smile to reveal', 'Photo gallery', 'Love letter'] };
  function pickForMe() { const f = readForm(); if (!f || !f.occ || !D() || !D().pickSections) return null; const list = PICKS[f.occ]; D().pickSections(list); if (D().step !== 'sections') D().goStep('sections'); mood('cheer', 1800); burst(8, ['✨', '💫']); return list; }
  const recipient = () => { const f = readForm(); if (!f) return 'them'; if (f.occ === 'Wedding invite') return f.wn1 && f.wn2 ? `${f.wn1.trim()} & ${f.wn2.trim()}` : 'the couple'; const v = (f.for || '').trim(); if (!v) return 'them'; const p = v.split(',').pop().trim() || v; return /^my\s/i.test(p) ? 'your ' + p.slice(3) : p; };
  /* write the story together: a few quick questions, then it goes into their story box */
  let story = null;
  function storyQs() { const rc = esc(recipient()), w = readForm() && readForm().occ === 'Wedding invite';
    return w ? [['How the couple met', `How did ${rc} meet? A few words is perfect.`], ['Their story', 'Something guests would love to know about them?'], ['Message for guests', 'A line you\'d like the guests to read?']]
      : [['How we met', `How did you and ${rc} meet, or how long have you known each other?`], ['Favourite memory', `A favourite memory with ${rc}?`], ['Inside joke', 'An inside joke, nickname or something only you two get?'], ['What I love about them', `What do you love most about ${rc}?`], ['My message', 'And what do you want to tell them on this day?']]; }
  function startStory() { if (!root.classList.contains('open')) openChat(); story = { qs: storyQs(), i: 0, ans: [] };
    addMsg(`Let's write it together ✍️ I'll ask ${story.qs.length} quick questions. Answer in a few words, in any language. Tap <b>Skip</b> for any you don't want.`, 'bot'); nextStoryQ(); }
  function nextStoryQ() { const q = story.qs[story.i]; addMsg(`<b>${story.i + 1}/${story.qs.length}</b> ${q[1]}`, 'bot'); chips.innerHTML = '<button type="button" data-story="skip">Skip</button><button type="button" data-story="stop">Stop</button>'; input.placeholder = 'Type your answer…'; if (matchMedia('(pointer:fine)').matches) input.focus(); }
  function storyAnswer(text) {
    const t = text.trim(); if (t) story.ans.push([story.qs[story.i][0], t]); story.i++;
    if (story.i < story.qs.length) { setTimeout(nextStoryQ, calm ? 50 : 350); return; }
    finishStory();
  }
  function finishStory() {
    const ans = story.ans; story = null; input.placeholder = 'Ask me anything…'; paintChips(SUGGEST);
    if (!ans.length) { addMsg('No problem! You can always write it yourself in the story step 💗', 'bot'); return; }
    if (D() && D().addStory) D().addStory(ans.map(([k, v]) => `${k}: ${v}`).join('\n'));
    addMsg('Done! 💌 I\'ve added it to your story. Read it over and add anything you like. We\'ll turn it into beautiful words. ' + goBtn('story', 'See my story'), 'bot');
    mood('cheer', 2400); burst(10);
  }
  /* a gentle look over the order before they pay */
  function preflight() {
    const f = readForm(); if (!f) return null; const tips = [];
    if (f.msg.trim().length < 120) tips.push('Your story is a bit short. One more memory makes it extra special. <button type="button" class="dz-act" data-go="story-help">Write more with me</button>');
    if (f.occ !== 'Wedding invite' && D() && !D().photos() && !f.mlater) tips.push('No photos yet? That\'s okay: we\'ll use lovely illustrations and email you a button to add photos later.');
    if (f.date) { const days = Math.round((new Date(f.date + 'T00:00') - new Date(new Date().toDateString())) / 864e5); if (days <= 1) tips.push('Needed soon? Don\'t worry: pages arrive within 4 hours, usually in 1 to 2.'); }
    return tips.length ? 'Quick check before you pay 💗<ul>' + tips.map((t) => `<li>${t}</li>`).join('') + '</ul>' : 'I checked everything and it looks lovely! Tap <b>Edit</b> on any line to change it 💗';
  }
  const NAV = { photo: 'media', photos: 'media', song: 'media', music: 'media', look: 'media', story: 'story', sections: 'sections', section: 'sections', details: 'details', email: 'details', contact: 'details', review: 'agree', pay: 'agree', payment: 'agree', occasion: 'occasion', name: 'name', start: 'name' };
  function navTo(text) { const m = norm(text).match(/ (?:go to|take me to|open|show|back to) (?:the |my )?([a-z]+)/); if (!m || !NAV[m[1]] || !D()) return false; closeChat(); D().goStep(NAV[m[1]]); return true; }


  /* ---------- the brief coach: reads what they've written and helps make it rich ---------- */
  const isWed = () => { const f = readForm(); return !!(f && f.occ === 'Wedding invite'); };
  const themeStep = () => (isWed() ? 'media' : 'story');
  function brief() {
    const f = readForm(); if (!f || !D()) return null; const w = f.occ === 'Wedding invite', I = [];
    const add = (step, weight, ok, label, fix, tip, auto) => I.push({ step, weight, ok: !!ok, label, fix, tip, auto });
    const story = (f.msg || '').trim().length;
    add('story', 3, story >= 200, story < 20 ? 'Your story' : 'A story with real details', 'story-help', 'More details (how you met, a memory, an inside joke) make the page feel truly personal.');
    const theme = (f.inspoNote || '').trim().length;
    add(themeStep(), w ? 3 : 2, theme >= (w ? 40 : 25), 'Theme, colours and mood', 'theme', w ? 'Colours, motifs and fonts help us design exactly what you imagine.' : 'A few words about colours or mood helps us match your taste.', 'theme');
    const refs = [f.inspo1, f.inspo2, f.inspo3, f.inspo4].filter((x) => (x || '').trim()).length + (D().refs ? D().refs() : 0);
    add(themeStep(), w ? 2 : 1, refs > 0, 'A design you love (link or screenshot)', 'field:#inspo1', 'A screenshot or reel of a design you love is the best way to get exactly what you imagine.');
    if (!w || f.wlook === 'photos') add('media', 2, D().photos() > 0 || f.mlater, w ? 'Couple photos (or "add later")' : 'Photos (or "add later")', 'step:media', 'Photos make it feel like yours. No photos handy? Tick "add later".', 'later');
    add('media', 1, D().hasSong(), 'Your song (optional)', 'step:media', 'A song makes the moment emotional.');
    if ((f.secs || []).includes('Something else')) add('sections', 2, (f.secOther || '').trim().length >= 15, 'Your own section idea', 'field:secOther', 'Describe your own section idea in a bit more detail.');
    if (w) {
      const ev = (f.wevs || []).filter((e) => e.name || e.date || e.venue);
      const gap = ev.findIndex((e) => !e.time); const nomap = ev.findIndex((e) => !e.map);
      add('who', 2, ev.length && gap < 0, 'A time for every function', gap >= 0 ? `field:#wevs .wev:nth-child(${gap + 1}) .wt` : 'step:who', 'Guests need the time of each function.', 'times');
      add('who', 1, ev.length && nomap < 0, 'Map links for the venues', nomap >= 0 ? `field:#wevs .wev:nth-child(${nomap + 1}) .wm` : 'step:who', 'A Google Maps link gives guests directions in one tap.', ev.some((e) => e.venue && !e.map) ? 'maps' : null);
      add('who', 1, (f.whosts || '').trim().length > 2, 'Who is inviting (families)', 'field:whosts', 'Invites usually name the families inviting the guests.', 'hosts');
      add('who', 1, (f.wrsvp || '').trim().length > 5, 'RSVP number', 'field:wrsvp', 'An RSVP number lets guests confirm on WhatsApp.', (f.phone || '').replace(/\D/g, '').length >= 10 ? 'rsvp' : null);
      if (f.wlook === 'illustration') { const o = Object.values((f.illus || {}).outfits || {}); const thin = o.findIndex((x) => (x || '').trim().length < 14);
        add('media', 2, o.length && thin < 0, 'Outfit colours for each function', thin >= 0 ? `field:#of${thin}` : 'step:media', 'Name the outfit and its colour for each function, e.g. "Bride: mint green lehenga, Groom: ivory kurta".', 'outfits'); }
    }
    const tot = I.reduce((a, x) => a + x.weight, 0), got = I.reduce((a, x) => a + (x.ok ? x.weight : 0), 0);
    return { score: tot ? Math.round(got / tot * 100) : 100, items: I };
  }
  const fixBtn = (it, label) => it.auto && !label ? `<button type="button" class="dz-act dz-magic" data-auto="${esc(it.auto)}">Fix it for me ✨</button>` : `<button type="button" class="dz-act" data-fix="${esc(it.fix)}">${label || (it.fix === 'story-help' ? 'Write it with me ✍️' : it.fix === 'theme' ? 'Build my theme 🎨' : /song/i.test(it.label) ? 'Add a song' : /photo/i.test(it.label) ? 'Add photos' : 'Add it')}</button>`;
  function meterHTML() {
    const b = brief(); if (!b) return 'Start the form and I\'ll check how complete your details are 💗';
    const col = b.score >= 85 ? '#1d7a44' : b.score >= 60 ? '#c27a12' : '#c8365f';
    const miss = b.items.filter((x) => !x.ok).sort((a, c) => c.weight - a.weight);
    const autos = miss.filter((x) => x.auto).length;
    return `<b>Brief strength: ${b.score}%</b><div class="dz-meter"><i style="width:${b.score}%;background:${col}"></i></div>`
      + (miss.length ? `${b.score >= 85 ? 'Looking great! A few extras if you like:' : 'The more you tell us, the more special it gets. Here\'s what would help most:'}<ul class="dz-fix">${miss.slice(0, 4).map((x) => `<li><span>${esc(x.label)}</span>${fixBtn(x)}</li>`).join('')}</ul>${autos >= 2 ? `<button type="button" class="dz-act dz-magic" data-go="fixall" style="margin-top:10px">Fix all I can for you ✨ (${autos})</button>` : ''}` : 'Everything we need is here. It\'s going to be beautiful 💗');
  }

  /* ---------- "fix it for me": Dearie fills things in (only what can't be wrong, or with a quick pick) ---------- */
  const glow = (sel) => { const el = typeof sel === 'string' ? document.querySelector(sel) : sel; if (!el) return; el.classList.remove('dz-glow'); void el.offsetWidth; el.classList.add('dz-glow'); setTimeout(() => el.classList.remove('dz-glow'), 1800); };
  const magic = (msg) => { mood('cheer', 2000); burst(12, ['✨', '💫', '💗']); return msg; };
  function suggestTheme() {
    const f = readForm() || {}; const v = (f.vibe || '').toLowerCase(), o = f.occ || '';
    if (o === 'Wedding invite') return f.wlook === 'motifs' ? 'Royal maroon and gold with palace arches and jharokhas, marigold garlands, diyas and mandala patterns, elegant gold script with Hindi calligraphy for the names.'
      : 'Royal maroon and gold with palace arches, marigold garlands and peacock details, soft floral touches, elegant gold script with Hindi calligraphy for the names.';
    if (/romantic/.test(v) || /Anniversary|Proposal/.test(o)) return 'Dreamy and romantic: blush pink, deep red and gold, roses, fairy lights and floating hearts, elegant handwritten fonts.';
    if (/emotional/.test(v) || o === 'Farewell & thank you') return 'Warm and heartfelt: soft peach and cream, polaroid photos, handwritten notes, gentle flowers and stars.';
    if (/elegant/.test(v)) return 'Elegant and minimal: ivory, black and gold, lots of white space, classic serif fonts.';
    if (o === 'Apology') return 'Soft and sweet: lavender and pink, cute doodles, flowers and puppy-eyes stickers, handwritten fonts.';
    if (o === 'Congratulations') { const w = (f.other || '').toLowerCase(); return /baby/.test(w) ? 'Soft and sweet: pastel blue, pink and cream, little clouds, stars, booties and teddy doodles, rounded friendly fonts.' : /home/.test(w) ? 'Warm and cosy: terracotta, cream and green, a little house with fairy lights and plants, friendly handwritten fonts.' : 'Proud and joyful: gold, deep blue and white, confetti, stars and a trophy or graduation cap, bold celebratory fonts.'; }
    if (o === 'Best friend') return 'Fun and cute: pastel colours, polaroids, doodles and stickers, bold playful fonts.';
    return 'Bright and playful: pink, yellow and sky blue, balloons, confetti and a big cake, bold fun fonts.';
  }
  const TIMES = (name) => /haldi|mehendi|mehndi|puja|pooja|tilak|chooda/i.test(name) ? ['10:00', '11:00', '12:00', '16:00'] : /sangeet|reception|cocktail|party|engagement|ring/i.test(name) ? ['18:00', '19:00', '19:30', '20:00'] : /wedding|phera|vivah|shaadi/i.test(name) ? ['10:00', '18:00', '20:00', '21:00'] : ['11:00', '17:00', '19:00', '20:00'];
  const t12 = (t) => { const [h, m] = t.split(':').map(Number); return `${(h % 12) || 12}${m ? ':' + String(m).padStart(2, '0') : ''} ${h < 12 ? 'am' : 'pm'}`; };
  const COLORS = ['Red', 'Pink', 'Yellow', 'Green', 'Blue', 'Ivory', 'Gold', 'Maroon', 'Peach', 'Lavender'];
  let flow = null;   // a short guided pick in the chat: [{ q, chips:[[label,value]], type?, done(value) }]
  function runFlow(steps, intro) { if (!root.classList.contains('open')) openChat(); flow = { steps, i: 0 }; if (intro) addMsg(intro, 'bot'); flowAsk(); }
  function flowAsk() { while (flow.steps[flow.i] && flow.steps[flow.i].skip && flow.steps[flow.i].skip()) flow.i++;
    if (flow.i >= flow.steps.length) { flow.i--; flowPick('__skip', ''); return; }
    const st = flow.steps[flow.i]; addMsg(st.q, 'bot');
    chips.innerHTML = (st.chips || []).map(([l, v]) => `<button type="button" data-flow="${esc(v)}">${esc(l)}</button>`).join('') + '<button type="button" data-flow="__skip">Skip</button>';
    input.placeholder = st.type ? st.type : 'Or type your own…'; if (st.type && matchMedia('(pointer:fine)').matches) input.focus(); }
  function flowPick(v, label) { const st = flow.steps[flow.i]; if (label !== '') addMsg(esc(label || v), 'me'); if (v !== '__skip') st.done(v); flow.i++;
    if (flow.i < flow.steps.length) setTimeout(flowAsk, calm ? 50 : 300);
    else if (flow.onEnd) { const fn = flow.onEnd; flow = null; input.placeholder = 'Ask me anything…'; paintChips(SUGGEST); fn(); }
    else { const end = flow.end; flow = null; input.placeholder = 'Ask me anything…'; paintChips(SUGGEST); addMsg(magic(end || 'Done! ✨ All fixed for you.') + ' ' + goBtn('agree', 'Back to my review'), 'bot'); } }
  const AUTO = {
    later: () => { D().setLater(); glow('#mlaterBox'); return magic('Done! ✨ I ticked "add photos & song later". We\'ll start with illustrations and email you a button to add photos whenever you like.'); },
    rsvp: () => { const f = readForm(); D().setField('#wrsvp', f.phone.trim()); glow('#wrsvp'); return magic(`Done! ✨ Guests will RSVP to your number, <b>${esc(f.phone.trim())}</b>. You can change it on the wedding details step.`); },
    maps: () => { const done = []; document.querySelectorAll('#wevs .wev').forEach((w) => { const v = w.querySelector('.wv').value.trim(), m = w.querySelector('.wm');
        if (v && !m.value.trim()) { m.value = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(v); m.dispatchEvent(new Event('input', { bubbles: true })); glow(m); done.push(w.querySelector('.wn').value.trim() || v); } });
      D().setField('#wn1', readForm().wn1); return magic(`Done! ✨ I added Google Maps links for <b>${esc(done.join(', '))}</b>, so guests get directions in one tap. Please open one to check it finds the right place.`); },
    theme: () => { const t = suggestTheme(); return `Here's a theme that would suit it 🎨<br><i>${esc(t)}</i><br><button type="button" class="dz-act dz-magic" data-theme="${esc(t)}">Use this ✨</button><button type="button" class="dz-act" data-fix="theme" style="background:#fff;color:#a3174a;border:1.5px solid #f1c0cd">Let me pick</button>`; },
    times: () => { runFlow(stepsTimes()); flow && (flow.end = 'Done! ✨ Every function now has a time.'); return null; },
    hosts: () => { runFlow(stepsHosts()); flow && (flow.end = 'Done! ✨ I added who\'s inviting.'); return null; },
    outfits: () => { runFlow(stepsOutfits(), 'Let\'s add outfit colours, two quick taps per function 👗'); flow && (flow.end = 'Done! ✨ Outfit colours added for every function.'); return null; },
  };
  function stepsTimes() { const ev = [...document.querySelectorAll('#wevs .wev')].filter((w) => w.querySelector('.wn').value.trim() && !w.querySelector('.wt').value);
      return ev.map((w) => { const n = w.querySelector('.wn').value.trim(); return { q: `What time does <b>${esc(n)}</b> start?`, chips: TIMES(n).map((t) => [t12(t), t]), type: 'Or type a time, e.g. 7:30 pm', done: (v) => { const m = String(v).trim().toLowerCase().match(/^(\d{1,2})(?::(\d{2}))?\s*(am|pm)?$/); let t = v;
        if (m) { let h = +m[1]; if (m[3] === 'pm' && h < 12) h += 12; if (m[3] === 'am' && h === 12) h = 0; t = String(h).padStart(2, '0') + ':' + (m[2] || '00'); } if (/^\d{2}:\d{2}$/.test(t)) { w.querySelector('.wt').value = t; w.querySelector('.wt').dispatchEvent(new Event('input', { bubbles: true })); glow(w.querySelector('.wt')); } } }; }); }
  function stepsHosts() { return [{ q: 'Who is inviting the guests? For example "The Sharma and Mehta families".', chips: [], type: 'Type the family names…', done: (v) => { D().setField('#whosts', v); glow('#whosts'); } }]; }
  function stepsOutfits() { const rows = [...document.querySelectorAll('#outfits .ofit')].filter((i) => i.value.trim().length < 14);
      const steps = []; rows.forEach((inp) => { const ev = inp.dataset.ev; let bride = '';
        steps.push({ q: `<b>${esc(ev)}</b>: what colour is the bride wearing?`, chips: COLORS.map((c) => [c, c]), type: 'Or describe it, e.g. mint green lehenga', done: (v) => { bride = v; } });
        steps.push({ q: `And the groom, for <b>${esc(ev)}</b>?`, chips: COLORS.map((c) => [c, c]), type: 'Or describe it, e.g. ivory sherwani with pink safa', done: (v) => { const b = /\s/.test(bride) ? bride : bride ? bride.toLowerCase() + ' outfit' : '', g = /\s/.test(v) ? v : v.toLowerCase() + ' outfit';
          inp.value = [inp.value.trim(), b && 'Bride: ' + b, 'Groom: ' + g].filter(Boolean).join(' · '); inp.dispatchEvent(new Event('input', { bubbles: true })); glow(inp); } }); });
      return steps; }
  /* fix everything Dearie can, in one go: instant fixes first, then a few quick picks */
  function fixAll() { const b = brief(); if (!b) return; const ids = b.items.filter((x) => !x.ok && x.auto).map((x) => x.auto); const done = [];
    if (ids.includes('later')) { D().setLater(); glow('#mlaterBox'); done.push('ticked "add photos later"'); }
    if (ids.includes('rsvp')) { D().setField('#wrsvp', readForm().phone.trim()); done.push('set the RSVP number to yours'); }
    if (ids.includes('maps')) { AUTO.maps(); done.push('added map links for the venues'); }
    if (ids.includes('theme')) { D().addTheme(suggestTheme()); done.push('added a theme that suits it'); }
    if (!root.classList.contains('open')) openChat();
    if (done.length) addMsg(magic('Done! ✨ I ' + done.join(', ') + '.'), 'bot');
    const steps = [...(ids.includes('times') ? stepsTimes() : []), ...(ids.includes('outfits') ? stepsOutfits() : []), ...(ids.includes('hosts') ? stepsHosts() : [])];
    if (steps.length) { runFlow(steps, done.length ? 'Now a few quick taps for the rest 👇' : 'A few quick taps and we\'re done 👇'); flow.end = 'All done! ✨ Your brief is much stronger now.'; }
    else addMsg(meterHTML(), 'bot'); }
  function autoFix(id) { if (!AUTO[id] || !D()) return; tip.classList.remove('on'); const out = AUTO[id](); if (out) { if (!root.classList.contains('open')) openChat(); addMsg(out, 'bot'); } }
  /* theme builder: tap what they like, Dearie writes it down */
  const THEME = {
    wed: { Mood: ['Royal', 'Elegant', 'Minimal', 'Dreamy', 'Traditional', 'Modern', 'Playful'], Colours: ['Maroon & gold', 'Red & gold', 'Pastel pink', 'Ivory & gold', 'Emerald & gold', 'Haldi yellow', 'Midnight blue', 'Peach & mint'],
      Motifs: ['Palace arches', 'Peacocks', 'Marigolds', 'Lotus', 'Elephants', 'Mandap', 'Diyas', 'Mehendi patterns', 'Florals', 'Jharokhas'], Fonts: ['Elegant script', 'Classic serif', 'Hindi calligraphy', 'Modern clean'] },
    any: { Mood: ['Cute', 'Romantic', 'Fun', 'Dreamy', 'Elegant', 'Retro', 'Minimal', 'Emotional'], Colours: ['Pink & white', 'Pastels', 'Red & black', 'Lavender', 'Sky blue', 'Sunset orange', 'Black & gold', 'Their favourite colour'],
      Motifs: ['Hearts', 'Stars & moon', 'Flowers', 'Polaroids', 'Balloons', 'Confetti', 'Doodles', 'Fairy lights', 'Butterflies', 'Music notes'], Fonts: ['Handwritten', 'Bold & fun', 'Classic serif', 'Modern clean'] } };
  function themeCard() {
    const T = isWed() ? THEME.wed : THEME.any;
    return 'Let\'s describe it together 🎨 Tap everything you like, then add it to your theme.'
      + Object.entries(T).map(([g, opts]) => `<div class="dz-tg"><b>${g}</b><div>${opts.map((o) => `<button type="button" class="dz-tc" data-g="${g}" data-v="${esc(o)}">${esc(o)}</button>`).join('')}</div></div>`).join('')
      + '<button type="button" class="dz-act" data-go="theme-add">Add to my theme ✨</button>';
  }

  /* ---------- the character ---------- */
  const face = `<svg viewBox="0 0 120 116" aria-hidden="true" class="dz-svg">
    <g class="dz-body"><path class="dz-arm dz-al" d="M21 66 C9 62 5 50 11 45" /><path class="dz-arm dz-ar" d="M99 64 C111 58 113 42 105 37" />
    <path class="dz-heart" d="M60 40 C43 8 1 24 17 64 C27 88 50 100 60 110 C70 100 93 88 103 64 C119 24 77 8 60 40Z"/>
    <path class="dz-shine" d="M45 30 C35 26 25 34 27 44"/>
    <g class="dz-eyes"><g class="dz-open"><g class="dz-look"><circle class="dz-pupil" cx="48" cy="59" r="4.2"/><circle class="dz-pupil" cx="72" cy="59" r="4.2"/><circle class="dz-glint" cx="49.3" cy="57.6" r="1.4"/><circle class="dz-glint" cx="73.3" cy="57.6" r="1.4"/></g></g>
    <g class="dz-star"><g transform="translate(48 58)"><path class="dz-se" d="M0 -9.5 C1.4 -2.2 2.2 -1.4 9.5 0 C2.2 1.4 1.4 2.2 0 9.5 C-1.4 2.2 -2.2 1.4 -9.5 0 C-2.2 -1.4 -1.4 -2.2 0 -9.5Z"/><circle class="dz-sg" cx="-2" cy="-2.5" r="1.5"/></g><g transform="translate(72 58)"><path class="dz-se dz-se2" d="M0 -9.5 C1.4 -2.2 2.2 -1.4 9.5 0 C2.2 1.4 1.4 2.2 0 9.5 C-1.4 2.2 -2.2 1.4 -9.5 0 C-2.2 -1.4 -1.4 -2.2 0 -9.5Z"/><circle class="dz-sg" cx="-2" cy="-2.5" r="1.5"/></g><g transform="translate(30 38)"><path class="dz-tw" style="animation-delay:0s;--s:1" d="M0 -7 C1 -1.5 1.5 -1 7 0 C1.5 1 1 1.5 0 7 C-1 1.5 -1.5 1 -7 0 C-1.5 -1 -1 -1.5 0 -7Z"/></g><g transform="translate(60 30)"><path class="dz-tw" style="animation-delay:0.2s;--s:0.8" d="M0 -7 C1 -1.5 1.5 -1 7 0 C1.5 1 1 1.5 0 7 C-1 1.5 -1.5 1 -7 0 C-1.5 -1 -1 -1.5 0 -7Z"/></g><g transform="translate(92 36)"><path class="dz-tw" style="animation-delay:0.1s;--s:1.1" d="M0 -7 C1 -1.5 1.5 -1 7 0 C1.5 1 1 1.5 0 7 C-1 1.5 -1.5 1 -7 0 C-1.5 -1 -1 -1.5 0 -7Z"/></g><g transform="translate(22 62)"><path class="dz-tw" style="animation-delay:0.35s;--s:0.7" d="M0 -7 C1 -1.5 1.5 -1 7 0 C1.5 1 1 1.5 0 7 C-1 1.5 -1.5 1 -7 0 C-1.5 -1 -1 -1.5 0 -7Z"/></g><g transform="translate(100 60)"><path class="dz-tw" style="animation-delay:0.28s;--s:0.9" d="M0 -7 C1 -1.5 1.5 -1 7 0 C1.5 1 1 1.5 0 7 C-1 1.5 -1.5 1 -7 0 C-1.5 -1 -1 -1.5 0 -7Z"/></g><g transform="translate(42 46)"><path class="dz-tw" style="animation-delay:0.45s;--s:0.6" d="M0 -7 C1 -1.5 1.5 -1 7 0 C1.5 1 1 1.5 0 7 C-1 1.5 -1.5 1 -7 0 C-1.5 -1 -1 -1.5 0 -7Z"/></g><g transform="translate(80 45)"><path class="dz-tw" style="animation-delay:0.55s;--s:0.65" d="M0 -7 C1 -1.5 1.5 -1 7 0 C1.5 1 1 1.5 0 7 C-1 1.5 -1.5 1 -7 0 C-1.5 -1 -1 -1.5 0 -7Z"/></g></g>
    <g class="dz-shut"><path d="M43 58 Q48 63 53 58"/><path d="M67 58 Q72 63 77 58"/></g>
    <g class="dz-joy"><path d="M43 60 Q48 53 53 60"/><path d="M67 60 Q72 53 77 60"/></g></g>
    <ellipse class="dz-blush" cx="38" cy="68" rx="5.5" ry="3.2"/><ellipse class="dz-blush" cx="82" cy="68" rx="5.5" ry="3.2"/>
    <path class="dz-mouth dz-smile" d="M53 68 Q60 76 67 68"/><ellipse class="dz-mouth dz-o" cx="60" cy="71" rx="3.6" ry="4.4"/></g>
    <g class="dz-zz"><text x="92" y="30">z</text><text x="100" y="18">z</text><text x="108" y="6">Z</text></g></svg>`;
  const css = `
  .dz{position:fixed;right:max(14px,env(safe-area-inset-right));bottom:calc(16px + env(safe-area-inset-bottom));z-index:70;font:15px/1.5 Figtree,system-ui,sans-serif;color:#2a0d18;transition:bottom .35s cubic-bezier(.2,.8,.2,1),opacity .3s}
  .dz.lift{bottom:calc(84px + env(safe-area-inset-bottom))}.dz.gone{opacity:0;pointer-events:none}
  .dz-btn{position:relative;display:block;width:74px;height:72px;padding:0;border:0;background:none;cursor:pointer;-webkit-tap-highlight-color:transparent;filter:drop-shadow(0 8px 14px rgba(120,20,50,.28))}
  .dz-btn:focus-visible{outline:3px solid #f39bb4;outline-offset:3px;border-radius:50%}
  .dz-btn::before{content:"";position:absolute;left:50%;top:52%;width:112px;height:104px;margin:-52px 0 0 -56px;border-radius:50%;background:radial-gradient(closest-side,rgba(255,120,165,.42),rgba(255,120,165,.16) 60%,rgba(255,120,165,0));z-index:-1;pointer-events:none;animation:dzAura 3.2s ease-in-out infinite}
  @media (prefers-color-scheme:dark){.dz-btn::before{background:radial-gradient(closest-side,rgba(255,110,160,.5),rgba(255,110,160,.18) 60%,rgba(255,110,160,0))}}
  :root[data-theme=dark] .dz-btn::before{background:radial-gradient(closest-side,rgba(255,110,160,.5),rgba(255,110,160,.18) 60%,rgba(255,110,160,0))}
  :root[data-theme=light] .dz-btn::before{background:radial-gradient(closest-side,rgba(255,120,165,.42),rgba(255,120,165,.16) 60%,rgba(255,120,165,0))}
  @keyframes dzAura{0%,100%{opacity:.7;transform:scale(.94)}50%{opacity:1;transform:scale(1.06)}}
  .dz.asleep .dz-btn::before{animation-duration:4.8s;opacity:.5}
  @media (prefers-reduced-motion:reduce){.dz-btn::before{animation:none;opacity:.8}}
  .dz-svg{width:100%;height:100%;overflow:visible}
  .dz-heart{fill:#e85a7f}.dz-shine{fill:none;stroke:#fff;stroke-width:3.4;stroke-linecap:round;opacity:.65}
  .dz-arm{fill:none;stroke:#a3174a;stroke-width:4;stroke-linecap:round}
  .dz-open circle{fill:#2a0d18}.dz-open .dz-glint{fill:#fff}.dz-joy path{fill:none;stroke:#2a0d18;stroke-width:3;stroke-linecap:round}
  .dz-blush{fill:#fbc4d2}.dz-smile{fill:none;stroke:#2a0d18;stroke-width:2.6;stroke-linecap:round}.dz-o{fill:#7a1030}
  .dz-joy,.dz-o{display:none}
  .dz[data-mood=happy] .dz-open,.dz[data-mood=cheer] .dz-open{display:none}.dz[data-mood=happy] .dz-joy,.dz[data-mood=cheer] .dz-joy{display:inline}
  .dz[data-mood=wow] .dz-smile{display:none}.dz[data-mood=wow] .dz-o{display:inline}
  .dz[data-mood=think] .dz-open{transform:translate(2px,-3px)}.dz[data-mood=think] .dz-smile{transform:translate(1px,1px) scale(.85);transform-origin:60px 70px}
  .dz-body{transform-origin:60px 110px;animation:dzBob 3.2s ease-in-out infinite}
  .dz-look{transition:transform .18s ease-out}.dz-open{animation:none!important}.dz.blink .dz-open{transform:scaleY(.08)}.dz-open{transition:transform .07s}
  .dz-shut,.dz-zz{display:none}.dz-shut path{fill:none;stroke:#2a0d18;stroke-width:3;stroke-linecap:round}
  .dz-zz text{font:700 13px Figtree,system-ui,sans-serif;fill:#a3174a;opacity:0;animation:dzZ 3s ease-in-out infinite}.dz-zz text:nth-child(2){animation-delay:1s;font-size:15px}.dz-zz text:nth-child(3){animation-delay:2s;font-size:18px}
  .dz.asleep .dz-open,.dz.asleep .dz-joy,.dz.asleep .dz-o{display:none!important}.dz.asleep .dz-shut,.dz.asleep .dz-zz,.dz.asleep .dz-smile{display:inline!important}
  .dz.asleep .dz-body{animation:dzBreathe 3.6s ease-in-out infinite}.dz.asleep .dz-smile{transform:scale(.7);transform-origin:60px 72px}.dz.asleep .dz-heart{fill:#e07796}
  @keyframes dzBreathe{50%{transform:scale(1.035,.97)}}@keyframes dzZ{0%{opacity:0;transform:translate(0,6px)}30%{opacity:.9}100%{opacity:0;transform:translate(6px,-10px)}}
  .dz-star{display:none}.dz.eyeglow .dz-star{display:inline}.dz.eyeglow .dz-open,.dz.eyeglow .dz-joy,.dz.eyeglow .dz-shut{display:none!important}
  .dz-se{fill:#ffd84d;stroke:#b8325a;stroke-width:1.1;stroke-linejoin:round;transform-box:fill-box;transform-origin:center}.dz.eyeglow .dz-se{animation:dzStar .7s cubic-bezier(.3,1.6,.5,1) both,dzPulse .5s ease-in-out .7s 2 alternate}.dz.eyeglow .dz-se2{animation-delay:.06s,.76s}
  .dz-tw{fill:#fff6c9;stroke:#f2a33a;stroke-width:.6;transform-box:fill-box;transform-origin:center;opacity:0}.dz.eyeglow .dz-tw{animation:dzTw .8s ease-in-out 2 both}.dz-sg{fill:#fff}
  .dz.eyeglow .dz-smile{transform:scale(1.15);transform-origin:60px 70px}
  @keyframes dzStar{0%{transform:scale(0) rotate(-120deg)}60%{transform:scale(1.25) rotate(12deg)}100%{transform:scale(1) rotate(0)}}@keyframes dzPulse{to{transform:scale(1.18) rotate(15deg)}}
  @keyframes dzTw{0%,100%{opacity:0;transform:scale(.2) rotate(0)}45%{opacity:1;transform:scale(var(--s,1)) rotate(45deg)}60%{opacity:1}}
  .dz-snd{width:34px;height:34px;border:0;border-radius:50%;background:rgba(255,255,255,.14);color:#fff;font-size:16px;cursor:pointer;margin-left:auto;margin-right:6px}
  .dz-open{transform-origin:60px 59px;animation:dzBlink 5.5s infinite}
  .dz[data-mood=wave] .dz-ar{transform-origin:99px 64px;animation:dzWave .5s ease-in-out 4 alternate}
  .dz[data-mood=cheer] .dz-body{animation:dzJump .55s cubic-bezier(.3,1.6,.5,1) 3}.dz[data-mood=cheer] .dz-arm{transform-origin:60px 64px;animation:dzArms .28s ease-in-out 6 alternate}
  .dz[data-mood=think] .dz-body{animation:dzTilt 1.6s ease-in-out infinite alternate}
  @keyframes dzBob{50%{transform:translateY(-4px) scaleY(1.02)}}
  @keyframes dzBlink{0%,92%,100%{transform:scaleY(1)}95%{transform:scaleY(.1)}}
  @keyframes dzWave{from{transform:rotate(0)}to{transform:rotate(-28deg)}}
  @keyframes dzJump{50%{transform:translateY(-16px) scale(1.05,.97)}}
  @keyframes dzArms{to{transform:translateY(-6px)}}
  @keyframes dzTilt{from{transform:rotate(-6deg)}to{transform:rotate(6deg)}}
  .dz-tip{position:absolute;right:6px;bottom:80px;width:min(270px,calc(100vw - 40px));background:#fff;border:1px solid #f1d3db;border-radius:18px 18px 6px 18px;padding:12px 34px 12px 14px;box-shadow:0 12px 30px rgba(90,15,40,.16);font-size:14.5px;line-height:1.45;opacity:0;transform:translateY(8px) scale(.96);transform-origin:90% 100%;transition:.3s cubic-bezier(.2,.8,.2,1);pointer-events:none}
  .dz-tip.on{opacity:1;transform:none;pointer-events:auto}
  .dz-tip .dz-x{position:absolute;top:6px;right:6px;width:26px;height:26px;border:0;border-radius:50%;background:#fbeef2;color:#7a1030;cursor:pointer;font-size:15px;line-height:1}
  .dz-tip .dz-act{margin-top:8px}
  html.dz-noscroll,html.dz-noscroll body{overflow:hidden!important;overscroll-behavior:none}
  .dz-foot .dz-person{margin:0 4px;padding:3px 9px;font-size:12px;background:none;color:#a3174a;border:1.5px solid #f1c0cd;text-decoration:none}
  .dz-help{display:grid;gap:8px;margin:0;background:none!important;border:0!important;border-radius:0!important;padding:0!important;box-shadow:none!important;color:#2a0d18}.dz-help b{color:#2a0d18}.dz-help span{font-size:13px;color:#6b4a55}.dz-help input,.dz-help textarea{width:100%;box-sizing:border-box;padding:10px 12px;border:1.5px solid #f1c0cd;border-radius:12px;background:#fff;color:#2a0d18;font:15px/1.4 Figtree,system-ui,sans-serif;min-height:0;resize:vertical}.dz-help input:focus,.dz-help textarea:focus{outline:2px solid #c8365f;outline-offset:1px}.dz-help .dz-act{justify-self:start;margin:2px 0 0}.dz-help .dz-act:disabled{opacity:.7}.dz-herr{font-style:normal;font-size:13px;color:#b3123f}.dz-herr:empty{display:none}.dz-hp{position:absolute!important;left:-9999px!important;width:1px!important;height:1px!important;opacity:0}
  .dz-act{display:inline-flex;align-items:center;gap:6px;margin:8px 6px 0 0;padding:8px 13px;border-radius:99px;border:0;background:#c8365f;color:#fff;font:700 13.5px Figtree,system-ui,sans-serif;cursor:pointer}
  .dz-panel{position:absolute;right:0;bottom:84px;width:min(360px,calc(100vw - 28px));height:min(540px,calc(100vh - 140px));display:none;flex-direction:column;background:#fff8f4;border:1px solid #f1d3db;border-radius:22px;box-shadow:0 18px 50px rgba(90,15,40,.25);overflow:hidden}
  .dz.open .dz-panel{display:flex;animation:dzIn .32s cubic-bezier(.2,.8,.2,1)}.dz.open .dz-tip{display:none}
  @keyframes dzIn{from{opacity:0;transform:translateY(14px) scale(.97)}}
  .dz-head{display:flex;align-items:center;gap:10px;padding:12px 12px 12px 16px;background:#5b1230;color:#fff}
  .dz-head b{font:18px/1.1 "Young Serif",Georgia,serif;display:block}.dz-head small{opacity:.8;font-size:12.5px}
  .dz-head .dz-close{margin-left:auto;width:34px;height:34px;border-radius:50%;border:0;background:rgba(255,255,255,.14);color:#fff;font-size:18px;cursor:pointer}
  .dz-log{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:10px;overscroll-behavior:contain}
  .dz-m{max-width:88%;padding:10px 13px;border-radius:16px;font-size:14.5px;line-height:1.5;animation:dzPop .28s ease-out}
  .dz-m.bot{align-self:flex-start;background:#fff;border:1px solid #f1d3db;border-bottom-left-radius:5px}
  .dz-m.me{align-self:flex-end;background:#c8365f;color:#fff;border-bottom-right-radius:5px}
  .dz-m ul,.dz-m ol{margin:6px 0;padding-left:20px}.dz-m a{color:#a3174a;font-weight:700}.dz-m s{color:#8a6a74}
  .dz-typing{align-self:flex-start;display:flex;gap:4px;padding:12px 14px;background:#fff;border:1px solid #f1d3db;border-radius:16px}
  .dz-typing i{width:7px;height:7px;border-radius:50%;background:#e85a7f;animation:dzDot 1s infinite}.dz-typing i:nth-child(2){animation-delay:.15s}.dz-typing i:nth-child(3){animation-delay:.3s}
  @keyframes dzDot{50%{transform:translateY(-4px);opacity:.5}}@keyframes dzPop{from{opacity:0;transform:translateY(6px)}}
  .dz-chips{display:flex;gap:6px;overflow-x:auto;padding:0 12px 10px;scrollbar-width:none}.dz-chips::-webkit-scrollbar{display:none}
  .dz-chips button{flex:none;padding:7px 12px;border-radius:99px;border:1.5px solid #f1c0cd;background:#fff;color:#7a1030;font:600 13px Figtree,system-ui,sans-serif;cursor:pointer;white-space:nowrap}
  .dz-form{display:flex;gap:8px;padding:10px 12px 12px;border-top:1px solid #f1d3db;background:#fff}
  .dz-form input{flex:1;min-width:0;border:1.5px solid #f1d3db;border-radius:99px;padding:10px 14px;font:15px Figtree,system-ui,sans-serif;color:#2a0d18;background:#fff}
  .dz-form input:focus{outline:none;border-color:#c8365f}
  .dz-form button{width:42px;height:42px;flex:none;border-radius:50%;border:0;background:#c8365f;color:#fff;font-size:18px;cursor:pointer}
  .dz-foot{padding:0 12px 10px;background:#fff;font-size:12px;color:#8a6a74;text-align:center}.dz-foot button{border:0;background:none;color:#8a6a74;text-decoration:underline;cursor:pointer;font:inherit}
  .dz-meter{height:9px;border-radius:99px;background:#f6dde4;margin:6px 0 8px;overflow:hidden}.dz-meter i{display:block;height:100%;border-radius:99px;transition:width .6s}
  .dz-fix{list-style:none;padding:0!important;margin:6px 0 0!important;display:grid;gap:6px}.dz-fix li{display:flex;align-items:center;justify-content:space-between;gap:8px}.dz-fix li span{font-size:13.5px}.dz-fix .dz-act{margin:0;padding:6px 11px;font-size:12.5px;flex:none}
  .dz-tg{margin-top:9px}.dz-tg b{display:block;font-size:12.5px;color:#8a4a5e;margin-bottom:5px}.dz-tg div{display:flex;flex-wrap:wrap;gap:5px}
  .dz-tc{padding:6px 10px;border-radius:99px;border:1.5px solid #f1c0cd;background:#fff;color:#7a1030;font:600 12.5px Figtree,system-ui,sans-serif;cursor:pointer}.dz-tc.on{background:#c8365f;border-color:#c8365f;color:#fff}
  .dz-tip .dz-fix li span{font-size:13px}
  .dz-act.dz-magic{background:linear-gradient(90deg,#c8365f,#e85a7f,#c8365f);background-size:200% 100%;animation:dzShine 2.4s linear infinite}
  @keyframes dzShine{to{background-position:-200% 0}}
  .dz-burst{position:fixed;z-index:71;pointer-events:none;font-size:16px;animation:dzFly .9s ease-out forwards}
  @keyframes dzFly{to{transform:translate(var(--dx),var(--dy)) scale(.6);opacity:0}}
  @media (prefers-reduced-motion:reduce){.dz *,.dz{animation:none!important;transition:none!important}}
  @media (max-width:520px){.dz-panel{position:fixed;left:10px;right:10px;width:auto;bottom:calc(96px + env(safe-area-inset-bottom));height:min(520px,calc(100vh - 150px))}.dz.lift .dz-panel{bottom:calc(164px + env(safe-area-inset-bottom))}}
  `;
  document.head.insertAdjacentHTML('beforeend', `<style id="dz-css">${css}
  .dz-glow{animation:dzGlow 1.6s ease-out!important}@keyframes dzGlow{0%,60%{box-shadow:0 0 0 4px rgba(232,90,127,.55),0 0 22px rgba(232,90,127,.45)}100%{box-shadow:none}}</style>`);
  const root = document.createElement('div');
  root.className = 'dz'; root.dataset.mood = 'idle';
  root.innerHTML = `<div class="dz-tip" role="status" aria-live="polite"><button type="button" class="dz-x" aria-label="Close tip">×</button><div class="dz-tipt"></div></div>
    <div class="dz-panel" role="dialog" aria-label="Chat with Dearie">
      <div class="dz-head"><span style="width:40px;height:38px;display:block">${face.replace('class="dz-svg"', 'class="dz-svg" style="filter:none"')}</span><span><b>Dearie</b><small>Dearest's little helper · replies instantly</small></span><button type="button" class="dz-snd" aria-label="Sound on" title="Sound">🔔</button><button type="button" class="dz-close" aria-label="Close chat" style="margin-left:0">×</button></div>
      <div class="dz-log" aria-live="polite"></div>
      <div class="dz-chips"></div>
      <form class="dz-form" autocomplete="off"><input type="text" maxlength="200" placeholder="Ask me anything…" aria-label="Your question"><button type="submit" aria-label="Send">➤</button></form>
      <div class="dz-foot">Instant answers from Dearie. <button type="button" class="dz-act dz-person" data-go="help">Message a person 💬</button> <button type="button" class="dz-hide">Hide Dearie</button></div>
    </div>
    <button type="button" class="dz-btn" aria-label="Chat with Dearie, Dearest's helper">${face}</button>`;
  const tip = root.querySelector('.dz-tip'), tipt = root.querySelector('.dz-tipt'), log = root.querySelector('.dz-log'), chips = root.querySelector('.dz-chips'), input = root.querySelector('.dz-form input');
  let moodT = 0, tipT = 0, lastTip = 0;

  function mood(m, ms = 2600) { clearTimeout(moodT); root.dataset.mood = m; if (m !== 'idle') moodT = setTimeout(() => { root.dataset.mood = 'idle'; }, ms); }
  function burst(n = 10, set = ['💗', '✨', '💖', '🌸']) {
    if (calm) return; const r = root.querySelector('.dz-btn').getBoundingClientRect();
    for (let i = 0; i < n; i++) { const s = document.createElement('span'); s.className = 'dz-burst'; s.textContent = set[i % set.length];
      s.style.left = (r.left + r.width / 2 - 8) + 'px'; s.style.top = (r.top + 10) + 'px';
      const a = -Math.PI / 2 + (Math.random() - .5) * 2.2, d = 50 + Math.random() * 60;
      s.style.setProperty('--dx', Math.cos(a) * d + 'px'); s.style.setProperty('--dy', Math.sin(a) * d + 'px');
      document.body.appendChild(s); setTimeout(() => s.remove(), 950); }
  }
  function say(html, opt = {}) {
    if (root.classList.contains('open') || root.classList.contains('gone')) return false;
    if (!opt.force && Date.now() - lastTip < (opt.gap ?? 12000)) return false;
    if (root.classList.contains('asleep')) root.classList.remove('asleep');
    lastTip = Date.now(); tipt.innerHTML = html; tip.classList.add('on'); mood(opt.mood || 'happy', opt.moodMs || 2600);
    clearTimeout(tipT); tipT = setTimeout(() => tip.classList.remove('on'), opt.ms || 8000); return true;
  }
  const once = (key, fn) => { if (ss.get('dz-' + key)) return; if (fn() !== false) ss.set('dz-' + key, '1'); };

  /* ---------- the chat ---------- */
  function addMsg(html, who) { const m = document.createElement('div'); m.className = 'dz-m ' + who; m.innerHTML = html; log.appendChild(m); log.scrollTop = log.scrollHeight; return m; }
  function paintChips(ids) { chips.innerHTML = ids.map((id) => { const e = KB.find((x) => x.id === id); return e && e.q ? `<button type="button" data-q="${id}">${esc(e.q)}</button>` : ''; }).join(''); }
  function reply(e, asked) {
    const t = document.createElement('div'); t.className = 'dz-typing'; t.innerHTML = '<i></i><i></i><i></i>'; log.appendChild(t); log.scrollTop = log.scrollHeight;
    root.dataset.mood = 'think';
    setTimeout(() => {
      t.remove();
      if (e) { addMsg(e.a(), 'bot'); mood('happy', 1800); paintChips(SUGGEST.filter((id) => id !== e.id).slice(0, 5)); }
      else { lastAsk = asked; addMsg('Hmm, I\'m not sure about that one 🤔 I\'m still learning! Want to ask the Dearest team? We\'ll reply by email.<br><button type="button" class="dz-act" data-go="help">Message the team 💬</button>', 'bot'); mood('wow', 1600); paintChips(SUGGEST); }
    }, calm ? 150 : 550 + Math.random() * 350);
  }
  /* "help me create a website" → start right here in the chat: a few quick questions, then the form opens filled in */
  const START_RE = /\b(create|make|build|design|start|begin|order|bana\w*)\b.*\b(website|web ?site|site|page|surprise|invite|invitation|one|it)\b|^\s*(start|get started|let'?s (start|begin|go|do it|make it)|i want (one|a page|a website|to make|to order)|make one|help me)\s*[.!?]*\s*$/i;
  const OCC_EMO = { 'Birthday surprise': '🎂', 'Best friend': '🫶', 'Apology': '🥺', 'Farewell & thank you': '👋', 'Congratulations': '🎉', 'Anniversary': '💞', 'Proposal': '💍', 'Wedding invite': '💒', 'Something else': '✨' };
  /* two ways to make a page: Dearie Studio designs it from a description, or Dearie helps fill the form here */
  const WED_RE = /\b(wedding|shaadi|shadi|vivah|marriage|engagement|haldi|mehendi|mehndi|sangeet|nikah)\b|शादी|विवाह|పెళ్లి|கல்யாண|বিয়ে|लग्न|લગ્ન|ಮದುವೆ|വിവാഹ|ਵਿਆਹ/i;
  let wayText = '';
  function chooseWay(text) {
    text = (text || '').trim();
    if (!window.__studioOpen) { startMaking(); return; }   // Dearie Studio is not open to everyone yet
    if (WED_RE.test(text) && !/anniversar/i.test(text)) { startMaking(); return; }   // wedding invites are made through the form for now
    wayText = text.length > 25 && !START_RE.test(text) ? text : (text.length > 40 ? text : '');
    addMsg('Yay, let\'s make it! 💗 Pick how you\'d like to do it:'
      + '<br><button type="button" class="dz-act" data-go="studio">🎨 Describe it, I design it (about 1 min)</button>'
      + '<br><button type="button" class="dz-act" data-go="form">📝 Answer a few questions here</button>'
      + '<br><small style="opacity:.75">With 🎨 you see your page right away and change anything by chatting. Wedding invites use 📝 for now.</small>', 'bot');
    mood('happy', 1800); chips.innerHTML = '';
  }
  function startMaking() {
    const f = readForm() || {}, steps = [], occs = [...document.querySelectorAll('#f input[name=occ]')].map((i) => i.value);
    if (!(f.name || '').trim()) steps.push({ q: 'Yay, let\'s make it together! 💗 First, what\'s <b>your</b> name?', chips: [], type: 'Type your name…', done: (v) => D().setField('#name', v.trim().slice(0, 80)) });
    if (!f.occ) steps.push({ q: (steps.length ? 'Lovely! ' : 'Yay, let\'s make it together! 💗 ') + 'What\'s the occasion?', chips: occs.map((o) => [(OCC_EMO[o] || '💗') + ' ' + o, o]), type: 'Or type it, e.g. birthday',
      done: (v) => { const o = occs.find((x) => x.toLowerCase() === v.toLowerCase()) || occs.find((x) => new RegExp(v.trim().split(/\s+/)[0].replace(/[^\w]/g, ''), 'i').test(x)) || 'Something else';
        const r = document.querySelector(`#f input[name=occ][value="${o.replace(/"/g, '\\"')}"]`); if (r) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); }
        if (o === 'Something else' && !occs.some((x) => x.toLowerCase() === v.toLowerCase())) D().setField('#other', v.trim().slice(0, 120)); } });
    const forEl = document.getElementById('for');
    if (forEl && !forEl.value.trim()) steps.push({ q: 'And who is it for? Their name, and who they are to you (e.g. "Ananya, my sister").', chips: [], type: 'e.g. Ananya, my sister', skip: () => (readForm() || {}).occ === 'Wedding invite', done: (v) => D().setField('#for', v.trim().slice(0, 120)) });
    const finish = () => { addMsg(magic('Done! ✨ I\'ve filled that in and opened the form at the next step. Just keep going, I\'m right here if you need me 💗'), 'bot');
      const d = readForm() || {}; const needOther = (d.occ === 'Congratulations' || d.occ === 'Something else') && !(d.other || '').trim();
      const target = !(d.name || '').trim() ? 'name' : (!d.occ || needOther) ? 'occasion' : (d.occ === 'Wedding invite' || (forEl && !forEl.value.trim())) ? 'who' : 'sections';
      setTimeout(() => { if (matchMedia('(max-width:700px)').matches) closeChat(); document.getElementById('brief')?.scrollIntoView({ behavior: calm ? 'auto' : 'smooth' }); D().goStep(target); }, calm ? 50 : 1300); };
    if (!steps.length) { finish(); return; }
    runFlow(steps); flow.onEnd = finish;
  }
  function ask(text) { text = text.trim(); if (!text) return; addMsg(esc(text), 'me'); if (story) { storyAnswer(text); return; } if (flow) { flowPick(text, text); return; } if (START_RE.test(text) && !/\bhow\b|\bkaise\b|\?$/.test(text.replace(/^help me\b.*/i, ''))) { chooseWay(text); return; } if (navTo(text)) return; reply(answer(text), text); }
  /* while the chat is open the page behind it stays still (only the chat scrolls) */
  const lockPage = (on) => { document.documentElement.classList.toggle('dz-noscroll', on); };
  document.addEventListener('touchmove', (e) => { if (!root.classList.contains('open')) return; const sc = e.target.closest && e.target.closest('.dz-log,.dz-chips,.dz-help textarea,.dz-form input'); if (!sc) e.preventDefault(); }, { passive: false });
  function openChat() {
    root.classList.add('open'); tip.classList.remove('on'); lockPage(true);
    if (!log.children.length) { addMsg(`Hi${readForm() && readForm().name.trim() ? ' ' + esc(readForm().name.trim().split(/\s+/)[0]) : ''}! 💗 I'm <b>Dearie</b>, Dearest's little helper. Ask me anything about making a page, or tap a question.`, 'bot'); paintChips(SUGGEST); }
    mood('wave', 2200); setTimeout(() => { if (matchMedia('(pointer:fine)').matches) input.focus(); }, 200);
  }
  const closeChat = () => { root.classList.remove('open'); lockPage(false); mood('idle'); root.querySelector('.dz-btn').focus(); };
  root.querySelector('.dz-btn').addEventListener('click', () => { const was = root.classList.contains('asleep'); wake(true); eyeGlow(); if (root.classList.contains('open')) closeChat(); else { chime(); openChat(); if (was) addMsg('*yawns* Oh hi! 😴💗 I was just resting my eyes. How can I help?', 'bot'); } });
  root.querySelector('.dz-close').addEventListener('click', closeChat);
  root.querySelector('.dz-x').addEventListener('click', () => tip.classList.remove('on'));
  root.querySelector('.dz-form').addEventListener('submit', (e) => { e.preventDefault(); const v = input.value; input.value = ''; ask(v); });
  chips.addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return;
    if (b.dataset.flow) { if (flow) flowPick(b.dataset.flow, b.textContent); return; }
    if (b.dataset.story) { if (!story) return; if (b.dataset.story === 'skip') { addMsg('Skip', 'me'); storyAnswer(''); } else { addMsg('Stop', 'me'); finishStory(); } return; }
    const k = KB.find((x) => x.id === b.dataset.q); addMsg(esc(k.q), 'me'); if (k.id === 'make') { chooseWay(''); return; } reply(k, k.q); });
  root.querySelector('.dz-hide').addEventListener('click', () => { store.set('dearie-hide', String(Date.now() + 7 * 86400e3)); closeChat(); root.classList.add('gone'); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && root.classList.contains('open')) closeChat(); });
  root.addEventListener('click', (e) => {
    const tc = e.target.closest('.dz-tc'); if (tc && !tc.disabled) { tc.classList.toggle('on'); return; }
    const b = e.target.closest('.dz-act'); if (!b) return;
    if (b.dataset.scroll) { closeChat(); document.getElementById(b.dataset.scroll)?.scrollIntoView({ behavior: calm ? 'auto' : 'smooth' }); return; }
    if (b.dataset.go === 'start') { closeChat(); document.getElementById('brief')?.scrollIntoView({ behavior: calm ? 'auto' : 'smooth' }); return; }
    if (b.dataset.auto) { autoFix(b.dataset.auto); return; }
    if (b.dataset.go === 'help') { openHelp(); return; }
    if (b.dataset.go === 'studio') { addMsg('🎨 Design it for me', 'me'); addMsg('Opening Dearie Studio… ✨', 'bot'); location.href = '/create/' + (wayText ? '?p=' + encodeURIComponent(wayText.slice(0, 1500)) : ''); return; }
    if (b.dataset.go === 'form') { addMsg('📝 Answer questions here', 'me'); if (!document.querySelector('#f')) { location.href = '/#brief'; return; } startMaking(); return; }
    if (b.dataset.go === 'fixall') { tip.classList.remove('on'); fixAll(); return; }
    if (b.dataset.theme) { D() && D().addTheme(b.dataset.theme); b.disabled = true; addMsg(magic('Done! ✨ Your theme is in. Add anything you like in your own words too 💗') + ' ' + goBtn(themeStep(), 'See my theme'), 'bot'); return; }
    if (b.dataset.fix) { const fx = b.dataset.fix; tip.classList.remove('on');
      if (fx === 'story-help') { startStory(); return; } if (fx === 'theme') { if (!root.classList.contains('open')) openChat(); addMsg(themeCard(), 'bot'); return; }
      closeChat(); if (fx.startsWith('step:')) D() && D().goStep(fx.slice(5)); else if (fx.startsWith('field:')) D() && D().fixField(fx.slice(6)); return; }
    if (b.dataset.go === 'theme-add') { const card = b.closest('.dz-m'); const picked = {}; card.querySelectorAll('.dz-tc.on').forEach((c) => { (picked[c.dataset.g] = picked[c.dataset.g] || []).push(c.dataset.v); });
      if (!Object.keys(picked).length) { addMsg('Tap a few things you like first 💗', 'bot'); return; }
      const text = Object.entries(picked).map(([g, v]) => `${g}: ${v.join(', ').toLowerCase()}`).join('. ') + '.';
      D() && D().addTheme(text); card.querySelectorAll('button').forEach((x) => { x.disabled = true; });
      addMsg(`Added to your theme: <i>${esc(text)}</i><br>Add anything else in your own words too, like a palace you love or her favourite flower 💗 ` + goBtn(themeStep(), 'See my theme'), 'bot'); mood('cheer', 1800); burst(8, ['🎨', '✨', '💗']); return; }
    if (b.dataset.go === 'story-help') { tip.classList.remove('on'); startStory(); return; }
    if (b.dataset.go === 'pick') { tip.classList.remove('on'); const n = pickForMe(); if (n) say(`Done! I picked <b>${esc(n.join(', '))}</b>. Change anything you like 💗`, { force: true, mood: 'cheer', ms: 7000 }); return; }
    if (b.dataset.go && b.dataset.go.startsWith('step:')) { closeChat(); tip.classList.remove('on'); D() && D().goStep(b.dataset.go.slice(5)); return; }
    if (b.dataset.go === 'save') { tip.classList.remove('on'); try { D().go(0); $('remindEarly').checked || $('saveBox').click(); setTimeout(() => $('emailEarly').focus(), 400); } catch (x) {} }
  });

  /* ---------- keep clear of the floating "Start now" bar and the Pay button ---------- */
  const bar = $('mcta');
  const lift = () => root.classList.toggle('lift', !!(bar && bar.classList.contains('on')));
  if (bar) new MutationObserver(lift).observe(bar, { attributes: true, attributeFilter: ['class'] }); lift();
  /* on phones, sit just above the form's Back / Next / Pay buttons when they reach the bottom of the screen */
  const avoid = () => [$('fNav'), $('payBtn')].filter((el) => el && el.offsetParent);
  let raf = 0;
  function place() {
    raf = 0; let up = 0;
    if (innerWidth < 700) for (const el of avoid()) { const r = el.getBoundingClientRect(); if (r.bottom > innerHeight - 100 && r.top < innerHeight) up = Math.max(up, innerHeight - r.top + 8); }
    root.style.bottom = up ? up + 'px' : '';
  }
  const queue = () => { if (!raf) raf = requestAnimationFrame(place); };
  addEventListener('scroll', queue, { passive: true }); addEventListener('resize', queue);
  document.addEventListener('dearest:step', () => setTimeout(place, 600)); setTimeout(place, 500);

  /* ---------- reacting to the form ---------- */
  const TIPS = {
    who: () => 'Tip: write their name the way you call them. Nicknames are perfect 🥰',
    sections: () => 'Pick <b>1 motion magic</b> first. It\'s the part everyone remembers! ✨ Not sure? I can choose the perfect ones for you.<br><button type="button" class="dz-act" data-go="pick">Pick for me ✨</button>',
    media: () => isWed() ? 'This step decides how your invite looks 💍 Describe your theme, and add screenshots or reels you love. Not sure how to describe it? I\'ll help.<br><button type="button" class="dz-act" data-fix="theme">Build my theme 🎨</button>' : 'No photos handy? Tick <b>"add later"</b>. We\'ll send a draft with illustrations first 📸',
    story: () => 'Write it like you\'d tell a friend. Short points and Hinglish are totally fine! Or let me ask you a few quick questions 💌<br><button type="button" class="dz-act" data-go="story-help">Write it with me ✍️</button>',
    details: () => 'Almost done! Your link arrives by email, usually within a few hours 💗',
    agree: () => { const b = brief(); return b && b.score < 85 ? meterHTML() : preflight(); },
  };
  /* moving on from a step that is still thin: one friendly nudge with a fix (once per step) */
  let prevStep = '';
  document.addEventListener('dearest:step', (e) => { const s = e.detail && e.detail.step, steps = D() ? D().steps : [];
    const left = prevStep; prevStep = s;
    if (left && steps.indexOf(s) > steps.indexOf(left)) { const b = brief(); const miss = b ? b.items.filter((x) => !x.ok && x.step === left && x.weight >= 2) : [];
      if (miss.length && !ss.get('dz-nudge-' + left)) { ss.set('dz-nudge-' + left, '1'); const it = miss.sort((a, c) => c.weight - a.weight)[0];
        setTimeout(() => say(`Quick tip before you go on 💡 ${esc(it.tip)}<br>${fixBtn(it)}`, { force: true, mood: 'think', moodMs: 1800, ms: 12000 }), 700); return; } }
  });

  /* ---------- "message the team": a small form in the chat, emailed to us (we reply by email) ---------- */
  let lastAsk = '';
  function helpForm() {
    const f = readForm() || {};
    return `<form class="dz-help" novalidate><b>Message the Dearest team 💬</b><span>We'll reply to your email, usually within a few hours.</span>
      <input name="email" type="email" inputmode="email" autocomplete="email" maxlength="120" placeholder="Your email" value="${esc((f.email || '').trim())}" required aria-label="Your email">
      <input name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" placeholder="WhatsApp number (optional)" value="${esc((f.phone || '').trim())}" aria-label="WhatsApp number, optional">
      <textarea name="message" rows="3" maxlength="1500" placeholder="How can we help?" required aria-label="Your message">${esc(lastAsk)}</textarea>
      <input name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="dz-hp">
      <button type="submit" class="dz-act">Send message 💌</button><em class="dz-herr" role="alert"></em></form>`;
  }
  function openHelp() { if (!root.classList.contains('open')) openChat(); tip.classList.remove('on'); if (flow || story) { flow = null; story = null; input.placeholder = 'Ask me anything…'; chips.innerHTML = ''; } const m = addMsg(helpForm(), 'bot');
    const fm = m.querySelector('form'); const first = [...fm.querySelectorAll('input[name=email],textarea')].find((x) => !x.value.trim()); setTimeout(() => (first || fm.message).focus(), 150); }
  root.addEventListener('submit', async (e) => { const fm = e.target.closest('.dz-help'); if (!fm) return; e.preventDefault(); e.stopPropagation();
    const err = fm.querySelector('.dz-herr'), btn = fm.querySelector('button'); err.textContent = '';
    const email = fm.email.value.trim(), message = fm.message.value.trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { err.textContent = 'Please enter your email so we can reply.'; fm.email.focus(); return; }
    if (message.length < 5) { err.textContent = 'Write a few words about what you need.'; fm.message.focus(); return; }
    btn.disabled = true; btn.textContent = 'Sending…'; const f = readForm() || {};
    try { const res = await fetch('/api/help.php', { method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, phone: fm.phone.value.trim(), message, website: fm.website.value, name: (f.name || '').trim(), occ: f.occ || '', at: D() ? D().step : '', page: location.pathname }) });
      const j = await res.json().catch(() => ({}));
      if (!res.ok || !j.ok) throw new Error(j.error || 'Something went wrong.');
      fm.querySelectorAll('input,textarea,button').forEach((x) => { x.disabled = true; }); btn.textContent = 'Sent ✓'; lastAsk = '';
      addMsg(magic(`Sent! ✅ The Dearest team will reply to <b>${esc(email)}</b>, usually within a few hours. We also emailed you a confirmation 💌`), 'bot');
    } catch (x) { btn.disabled = false; btn.textContent = 'Send message 💌'; err.innerHTML = esc(x.message) + ' You can also email <a href="mailto:hello@fromdearest.tech">hello@fromdearest.tech</a>.'; }
  });
  /* ---------- live coach: Dearie reads along as they type the theme or story and suggests what to add ---------- */
  const STYLES = [
    { id: 'south', re: /south ?indian|tamil|telugu|kerala|malayal|kannad|temple|kanjeevaram|kanchi|chettinad|andhra|madras/i, name: 'South Indian temple style 🛕',
      Motifs: ['Jasmine (mallige) strings', 'Banana leaves', 'Mango leaf torans', 'Temple bells', 'Brass lamps (kuthuvilakku)', 'Kolam borders', 'Gopuram arches', 'Lotus', 'Kanjeevaram silk borders'],
      Colours: ['Temple gold & maroon', 'Kanjeevaram red & gold', 'Mango yellow & green', 'Ivory & gold'],
      Fonts: ['Tamil script for the names', 'Telugu script for the names', 'Kannada script for the names', 'Malayalam script for the names', 'Elegant gold serif'],
      Animations: ['Temple doors opening', 'Brass lamps lighting up one by one', 'Jasmine petals falling', 'Bells gently swaying', 'Kolam drawing itself'] },
    { id: 'raj', re: /rajasthan|royal|palace|jaipur|udaipur|rajput|haveli|jharokh|maharaj/i, name: 'Royal Rajasthani style 👑',
      Motifs: ['Palace arches & jharokhas', 'Peacocks', 'Elephants', 'Marigold garlands', 'Diyas', 'Mirror work', 'Chandeliers'],
      Colours: ['Maroon & gold', 'Royal red & gold', 'Pink city pink & gold', 'Emerald & gold'], Fonts: ['Hindi calligraphy for the names', 'Elegant gold script', 'Classic serif'],
      Animations: ['Palace doors opening', 'Curtains drawing back', 'Petals showering', 'Diyas lighting up', 'Peacock feathers unfolding'] },
    { id: 'bengali', re: /bengal|bangla|kolkata|alpana|shola|shubho/i, name: 'Bengali style 🐟',
      Motifs: ['Alpana patterns', 'Shola crowns (topor)', 'Red & white sarees', 'Conch shells', 'Rajnigandha flowers', 'Terracotta art'],
      Colours: ['Red & white', 'Red & gold', 'Ivory & red'], Fonts: ['Bengali script for the names', 'Elegant serif'], Animations: ['Alpana drawing itself', 'Petals falling', 'Lamps lighting up'] },
    { id: 'punjabi', re: /punjab|sikh|anand karaj|phulkari|gurdwara|lohri/i, name: 'Punjabi style 🌾',
      Motifs: ['Phulkari embroidery', 'Kaleeras', 'Dhol', 'Mustard fields', 'Marigolds'], Colours: ['Phulkari pink & orange', 'Mustard yellow & green', 'Red & gold'],
      Fonts: ['Gurmukhi script for the names', 'Bold festive fonts'], Animations: ['Dhol beats with confetti', 'Phulkari pattern unfolding', 'Petals showering'] },
    { id: 'marathi', re: /marath|maharashtr|paithani|nauvari|mundavalya/i, name: 'Maharashtrian style 🌼',
      Motifs: ['Paithani peacocks', 'Mundavalya', 'Rangoli', 'Banana leaves', 'Marigolds'], Colours: ['Paithani green & purple', 'Yellow & green', 'Maroon & gold'],
      Fonts: ['Marathi (Devanagari) script for the names', 'Elegant serif'], Animations: ['Rangoli drawing itself', 'Petals falling', 'Lamps lighting up'] },
    { id: 'guj', re: /gujarat|garba|kutch|bandhani|navratri|dandiya/i, name: 'Gujarati style 🪔',
      Motifs: ['Bandhani patterns', 'Kutch mirror work', 'Dandiya sticks', 'Torans', 'Elephants'], Colours: ['Bandhani red & yellow', 'Pink & orange', 'Maroon & gold'],
      Fonts: ['Gujarati script for the names', 'Bold festive fonts'], Animations: ['Garba dancers swirling', 'Mirror sparkles', 'Petals falling'] },
    { id: 'church', re: /church|christian|white wedding|catholic|chapel|gown/i, name: 'Classic white wedding style 💒',
      Motifs: ['White roses', 'Lilies', 'Church arches', 'Doves', 'Lace', 'Candles'], Colours: ['White & gold', 'Ivory & sage', 'Blush & white'],
      Fonts: ['Elegant script', 'Classic serif'], Animations: ['Doves flying', 'Bells ringing', 'Petals falling', 'Candles flickering'] },
    { id: 'nikah', re: /nikah|walima|islamic|mughal|arabic|urdu/i, name: 'Mughal style 🌙',
      Motifs: ['Mughal arches', 'Lanterns', 'Crescent moon', 'Jaali patterns', 'Roses'], Colours: ['Emerald & gold', 'Ivory & gold', 'Deep blue & gold'],
      Fonts: ['Urdu calligraphy for the names', 'Elegant script'], Animations: ['Lanterns glowing', 'Jaali pattern revealing', 'Stars twinkling'] },
    { id: 'beach', re: /beach|goa|seaside|ocean|island/i, name: 'Beach style 🌊',
      Motifs: ['Seashells', 'Palm leaves', 'Waves', 'Sunset', 'Fairy lights'], Colours: ['Sea blue & sand', 'Coral & white', 'Sunset orange & pink'],
      Fonts: ['Breezy handwritten', 'Modern clean'], Animations: ['Waves rolling', 'Sunset fading in', 'Bubbles rising'] },
  ];
  const ASPECT = {
    Colours: /\b(red|maroon|gold|golden|pink|blue|green|yellow|ivory|white|black|purple|lavender|peach|mint|orange|silver|beige|cream|teal|emerald|pastel|rose ?gold|colou?rs?|sage|coral|navy|magenta)\b/i,
    Motifs: /flower|floral|marigold|rose|jasmine|mallige|lotus|peacock|elephant|arch|lamp|diya|bell|lea(f|ves)|kolam|rangoli|alpana|mandala|heart|star|balloon|butterfl|moon|polaroid|confetti|doodle|paisley|mehendi|mehndi|motif|lantern|garland|toran|shell|palm|candle|dove/i,
    Fonts: /font|script|calligraph|typograph|serif|handwrit|lettering/i,
    Animations: /petals? fall|doors? open|light(ing)? up|unfold|drawing itself|curtain|shower|sway|flying|glow|twinkl|confetti burst|fireworks/i,
  };
  const ANIM_ANY = ['Petals falling', 'Doors opening to reveal the names', 'Lamps lighting up one by one', 'Fireworks at the end', 'Names writing themselves in gold'];
  const ANIM_FUN = ['Hearts floating up', 'Confetti burst', 'Envelope opening', 'Balloons rising', 'Polaroids dropping in'];
  const coachCSS = `.dz-coach{display:flex;gap:10px;margin:10px 0 4px;padding:12px 12px 10px;border-radius:16px;border:1.5px dashed rgba(232,90,130,.55);background:rgba(243,155,180,.12);font:14.5px/1.5 Figtree,system-ui,sans-serif;animation:dzIn .35s ease both}
  .dz-coach[hidden]{display:none}.dz-coach .dz-cf{flex:0 0 34px;height:33px}.dz-coach .dz-cb{flex:1;min-width:0}.dz-coach b{font-weight:700}
  .dz-coach .dz-cg{margin-top:8px}.dz-coach .dz-cg small{display:block;font-size:12px;letter-spacing:.04em;text-transform:uppercase;opacity:.7;margin-bottom:4px}
  .dz-coach .dz-cc{display:inline-block;margin:0 5px 6px 0;padding:5px 10px;border-radius:999px;border:1.5px solid rgba(232,90,130,.6);background:transparent;color:inherit;font:inherit;font-size:13.5px;cursor:pointer;-webkit-tap-highlight-color:transparent}
  .dz-coach .dz-cc.on{background:#c8365f;border-color:#c8365f;color:#fff}.dz-coach .dz-cc.on::before{content:'✓ '}
  .dz-coach .dz-cx{float:right;border:0;background:none;color:inherit;opacity:.6;font-size:18px;line-height:1;cursor:pointer;padding:0 0 4px 8px}
  @keyframes dzIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}`;
  { const st = document.createElement('style'); st.textContent = coachCSS; document.head.appendChild(st); }
  const miniFace = face.replace('class="dz-svg"', 'class="dz-svg" style="filter:none;width:34px;height:33px"');
  function coachBox(field) { let box = field.parentNode.querySelector(':scope > .dz-coach[data-for="' + field.id + '"]');
    if (!box) { box = document.createElement('div'); box.className = 'dz-coach'; box.dataset.for = field.id; box.hidden = true; box.setAttribute('aria-live', 'polite'); field.insertAdjacentElement('afterend', box);
      box.addEventListener('click', (e) => { const x = e.target.closest('.dz-cx'); if (x) { box.hidden = true; box.dataset.closed = '1'; return; }
        const c = e.target.closest('.dz-cc'); if (!c || c.classList.contains('on')) return; c.classList.add('on'); addTo(field, c.dataset.add, c.dataset.mode); }); }
    return box; }
  let silent = false;
  function addTo(field, text, mode) { silent = true;
    if (mode === 'line') { field.value = field.value.replace(/\s+$/, '') + (field.value.trim() ? '\n' : '') + text; field.dispatchEvent(new Event('input', { bubbles: true })); field.focus(); try { field.setSelectionRange(field.value.length, field.value.length); } catch (e) {} }
    else { const v = field.value.trim().replace(/[.,;]$/, ''); field.value = (v ? v + ', ' : '') + text.charAt(0).toLowerCase() + text.slice(1); field.dispatchEvent(new Event('input', { bubbles: true })); }
    silent = false; glow(field); mood('cheer', 1400); if (D()) D().setField('#' + field.id, field.value); }
  const chipsOf = (title, list, have) => { const L = list.filter((x) => !have.src.toLowerCase().includes(x.toLowerCase().replace(/ \(.*\)/, ''))).slice(0, 5); return L.length ? `<div class="dz-cg"><small>${title}</small>${L.map((x) => `<button type="button" class="dz-cc" data-add="${esc(x)}">${esc(x)}</button>`).join('')}</div>` : ''; };
  function coachTheme(field) {
    const t = field.value.trim(), box = coachBox(field); if (t.length < 6 || box.dataset.closed) { box.hidden = true; return; }
    const st = STYLES.find((x) => x.re.test(t)), wed = isWed(), base = wed ? THEME.wed : THEME.any;
    const has = Object.fromEntries(Object.entries(ASPECT).map(([k, re]) => [k, re.test(t)]));
    const wantsAnim = /animat|motion|moving|effect/i.test(t);
    const sig = (st ? st.id : '-') + Object.values(has).map(Number).join('') + (wantsAnim ? 'a' : '') + (t.length >= 40 ? 'L' : '');
    if (box.dataset.sig === sig && !box.hidden) return; box.dataset.sig = sig;
    const seen = []; if (has.Colours) seen.push((t.match(ASPECT.Colours) || [])[0].toLowerCase()); if (has.Motifs) seen.push((t.match(ASPECT.Motifs) || [])[0].toLowerCase().replace(/^flower$/, 'flowers'));
    let head = st ? `Love it! I can picture a <b>${st.name}</b>${seen.length ? ' with ' + esc(seen.join(' and ')) : ''}.` : seen.length ? `Nice, <b>${esc(seen.join(' and '))}</b> noted 💗` : 'Lovely start 💗';
    const src = { test: true, src: t }; const groups = [];
    const pack = st || base;
    if (wantsAnim || !has.Animations) groups.push(['Which animations? ✨', st ? st.Animations : wed ? ANIM_ANY : ANIM_FUN]);
    groups.push([has.Motifs ? (st ? 'More ' + st.name.replace(/ style.*$/, '') + ' details' : 'More details') : 'Motifs', pack.Motifs]);
    if (!has.Colours) groups.push(['Colours', pack.Colours]);
    if (!has.Fonts) groups.push(['Fonts', pack.Fonts]);
    const body = groups.slice(0, 3).map(([g, l]) => chipsOf(g, l, src)).join('');
    const ask = wantsAnim && !has.Animations ? ' Tell us <b>which animations</b> you imagine, so we get it right:' : ' Tap anything below to add it, so the designer gets every detail:';
    box.innerHTML = `<span class="dz-cf">${miniFace}</span><div class="dz-cb"><button type="button" class="dz-cx" aria-label="Hide suggestions">×</button>${head}${body ? ask + body : ' This is a great brief!'}</div>`;
    box.hidden = false; mood('happy', 1600);
  }
  const STORY_ADD = [
    [/\bmet\b|first saw|first time|college|school|office|class|instagram|tinder|bumble|hinge|introduced/i, 'How we met: ', 'How you met'],
    [/remember|trip|that day|first date|when we|once|night|holiday/i, 'A memory I never forget: ', 'A favourite memory'],
    [/joke|😂|🤣|funny|nickname|call (her|him|me)|teases?|steal/i, 'Our inside joke: ', 'An inside joke or nickname'],
    [/(she|he) (is|always)|love (how|that|the way)|kind|caring|smile|laugh/i, 'What I love about them: ', 'What you love about them'],
    [/want (her|him|them)|wish|promise|thank|sorry|forever|always be/i, 'What I want them to feel: ', 'What you want to tell them'],
  ];
  function coachStory(field) {
    const t = field.value.trim(), box = coachBox(field); if (t.length < 15 || box.dataset.closed) { box.hidden = true; return; }
    const miss = STORY_ADD.filter(([re]) => !re.test(t)); const sig = miss.map((m) => m[2]).join('|') + (t.length >= 200 ? 'L' : '');
    if (box.dataset.sig === sig && !box.hidden) return; box.dataset.sig = sig;
    if (!miss.length) { box.innerHTML = `<span class="dz-cf">${miniFace}</span><div class="dz-cb"><button type="button" class="dz-cx" aria-label="Hide">×</button>This is beautiful 🥹 It has everything we need to make it feel personal.</div>`; box.hidden = false; mood('cheer', 1600); return; }
    box.innerHTML = `<span class="dz-cf">${miniFace}</span><div class="dz-cb"><button type="button" class="dz-cx" aria-label="Hide suggestions">×</button>${t.length < 200 ? 'Nice start! ✍️' : 'Lovely 💗'} The best pages have little real details. Tap one to add a line, then finish it in your words (Hinglish is fine):<div class="dz-cg">${miss.slice(0, 4).map(([, add, label]) => `<button type="button" class="dz-cc" data-mode="line" data-add="${esc(add)}">+ ${esc(label)}</button>`).join('')}</div></div>`;
    box.hidden = false; mood('happy', 1600);
  }
  const COACH = { inspoNote: coachTheme, msg: coachStory };
  const coachT = {};
  document.addEventListener('input', (e) => { const el = e.target; if (!el || !COACH[el.id] || silent) return;
    tip.classList.remove('on'); if (root.dataset.mood === 'idle') mood('think', 1500); clearTimeout(coachT[el.id]); coachT[el.id] = setTimeout(() => COACH[el.id](el), 1300); }, true);
  /* show suggestions for text that is already there (restored drafts) when they reach the field */
  document.addEventListener('focusin', (e) => { const el = e.target; if (el && COACH[el.id] && el.value.trim()) setTimeout(() => COACH[el.id](el), 400); });
  /* about to describe a theme with an empty box: offer the builder */
  document.addEventListener('focusin', (e) => { if (e.target && e.target.id === 'inspoNote' && !e.target.value.trim()) once('themefocus', () => say('Not sure how to describe it? Tap what you like and I\'ll write it for you 🎨<br><button type="button" class="dz-act" data-fix="theme">Build my theme 🎨</button>', { force: true, mood: 'happy', ms: 10000 })); });
  document.addEventListener('dearest:step', (e) => { const s = e.detail && e.detail.step; if (TIPS[s]) once('tip-' + s, () => say(TIPS[s](), { force: true, mood: s === 'agree' ? 'cheer' : 'happy', ms: s === 'agree' ? 11000 : (s === 'sections' || s === 'story') ? 12000 : 8000 })); armIdle(); });
  document.addEventListener('dearest:pick', (e) => {
    const d = e.detail || {}; burst(d.kind === 'motion' ? 8 : 10); mood('cheer', 1800);
    if (d.kind === 'occasion' && d.value) once('occ', () => say(d.value === 'Wedding invite' ? 'A wedding! 💍 Congratulations to the couple!' : d.value === 'Apology' ? 'Aww, making up is sweet. They\'ll love this 🥺💗' : d.value === 'Congratulations' ? 'Yay, a celebration! 🎉 Tell me what we\'re celebrating and I\'ll help make it special.' : `Ooh, ${esc(d.value.toLowerCase())}! Someone's very lucky 💌`, { force: true, mood: 'cheer', ms: 4500 }));
    if (d.kind === 'motion') once('motion', () => say('Great choice! That\'s going to make them smile so much ✨', { force: true, mood: 'cheer', ms: 4000 }));
  });
  document.addEventListener('dearest:paid', () => { if (isHidden()) return; root.classList.remove('gone'); burst(16, ['💗', '🎉', '✨', '💖']); mood('cheer', 4000); say('Yay! 🎉 We\'re making your page now. Watch your inbox 💌', { force: true, mood: 'cheer', ms: 12000 }); });

  /* gone quiet in the middle of the form: offer to email a link (once) */
  let idleT = 0;
  function armIdle() {
    clearTimeout(idleT);
    idleT = setTimeout(() => {
      const s = D() ? D().step : '';
      if (!s || s === 'agree' || ($('remindEarly') && $('remindEarly').checked) || document.hidden) return;
      const r = $('brief') && $('brief').getBoundingClientRect(); if (!r || r.bottom < 0 || r.top > innerHeight) return;
      once('idle', () => say('Need a little break? I can email you a link so you can finish later 💌<br><button type="button" class="dz-act" data-go="save">Email me a link</button>', { force: true, mood: 'wave', ms: 15000 }));
    }, 75000);
  }
  document.addEventListener('input', (e) => { if (e.target.closest && e.target.closest('#f')) armIdle(); }, true);


  /* ---------- alive: blinking, eyes that follow you, glowing eyes on tap, sleeping, a little chime ---------- */
  const look = root.querySelector('.dz-btn .dz-look');
  let lookT = 0;
  function lookAt(x, y, hold = 1800) { if (!look || root.classList.contains('asleep')) return; const b = root.querySelector('.dz-btn').getBoundingClientRect();
    const cx = b.left + b.width / 2, cy = b.top + b.height * 0.5, dx = x - cx, dy = y - cy, d = Math.hypot(dx, dy) || 1, k = Math.min(1, d / 160);
    look.style.transform = `translate(${(dx / d * 2.6 * k).toFixed(2)}px,${(dy / d * 2.4 * k).toFixed(2)}px)`;
    clearTimeout(lookT); lookT = setTimeout(() => { look.style.transform = ''; }, hold); }
  const lookEl = (el) => { if (!el || !el.getBoundingClientRect) return; const r = el.getBoundingClientRect(); lookAt(r.left + Math.min(r.width, 200) / 2, r.top + r.height / 2, 2600); };
  if (matchMedia('(pointer:fine)').matches) { let raf2 = 0; addEventListener('pointermove', (e) => { if (raf2) return; raf2 = requestAnimationFrame(() => { raf2 = 0; lookAt(e.clientX, e.clientY, 2500); }); }, { passive: true }); }
  addEventListener('pointerdown', (e) => { if (!root.contains(e.target)) lookAt(e.clientX, e.clientY, 1600); }, { passive: true });
  document.addEventListener('focusin', (e) => { if (e.target.closest && e.target.closest('#f')) lookEl(e.target); });
  document.addEventListener('input', (e) => { if (e.target.closest && e.target.closest('#f') && Math.random() < 0.25) lookEl(e.target); }, true);
  let lastY = scrollY; addEventListener('scroll', () => { const d = scrollY - lastY; lastY = scrollY; if (Math.abs(d) > 4 && look && !root.classList.contains('asleep')) { look.style.transform = `translate(0,${d > 0 ? 2.2 : -2.4}px)`; clearTimeout(lookT); lookT = setTimeout(() => { look.style.transform = ''; }, 900); } }, { passive: true });
  /* natural blinking: random gaps, sometimes a double blink */
  function blink() { if (!root.classList.contains('asleep')) { root.classList.add('blink'); setTimeout(() => root.classList.remove('blink'), 130);
      if (Math.random() < 0.22) setTimeout(() => { root.classList.add('blink'); setTimeout(() => root.classList.remove('blink'), 120); }, 260); }
    setTimeout(blink, 2200 + Math.random() * 4200); }
  if (!calm) setTimeout(blink, 2500);
  function eyeGlow() { root.classList.remove('eyeglow'); void root.offsetWidth; root.classList.add('eyeglow'); clearTimeout(eyeGlow.t); eyeGlow.t = setTimeout(() => root.classList.remove('eyeglow'), 1900); burst(5, ['✨', '⭐', '✨']); }
  /* a soft magic chime (made in the browser, no file), only when they tap Dearie; can be turned off */
  let actx = null; const sndOn = () => store.get('dz-sound') !== 'off';
  function chime() { if (!sndOn()) return; try { actx = actx || new (window.AudioContext || window.webkitAudioContext)(); if (actx.state === 'suspended') actx.resume();
      const t0 = actx.currentTime, out = actx.createGain(); out.gain.value = 0.11; out.connect(actx.destination);
      [1046.5, 1318.5, 1568, 2093, 2637].forEach((fq, i) => { const o = actx.createOscillator(), g = actx.createGain(), t = t0 + i * 0.075;
        o.type = i % 2 ? 'triangle' : 'sine'; o.frequency.setValueAtTime(fq, t); o.frequency.exponentialRampToValueAtTime(fq * 1.01, t + 0.5);
        g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(0.9 - i * 0.12, t + 0.012); g.gain.exponentialRampToValueAtTime(0.0008, t + 0.9 + i * 0.08);
        o.connect(g); g.connect(out); o.start(t); o.stop(t + 1.2); });
      const sh = actx.createOscillator(), sg = actx.createGain(); sh.type = 'sine'; sh.frequency.setValueAtTime(3136, t0 + 0.32); sh.frequency.exponentialRampToValueAtTime(4186, t0 + 0.8);
      sg.gain.setValueAtTime(0, t0 + 0.32); sg.gain.linearRampToValueAtTime(0.18, t0 + 0.36); sg.gain.exponentialRampToValueAtTime(0.0005, t0 + 1.1); sh.connect(sg); sg.connect(out); sh.start(t0 + 0.32); sh.stop(t0 + 1.2);
    } catch (e) {} }
  const sndBtn = root.querySelector('.dz-snd');
  const paintSnd = () => { sndBtn.textContent = sndOn() ? '🔔' : '🔕'; sndBtn.setAttribute('aria-label', sndOn() ? 'Turn sound off' : 'Turn sound on'); };
  sndBtn.addEventListener('click', () => { store.set('dz-sound', sndOn() ? 'off' : 'on'); paintSnd(); if (sndOn()) chime(); }); paintSnd();
  /* sleeping: when someone comes back to the site, Dearie is napping, and wakes up when they do something.
     Also dozes off after a few quiet minutes. */
  let sleptAt = 0, quietT = 0;
  function sleep() { if (root.classList.contains('open') || tip.classList.contains('on') || root.classList.contains('gone')) return; root.classList.add('asleep'); sleptAt = Date.now(); if (look) look.style.transform = ''; }
  function wake(byTap) { if (!root.classList.contains('asleep')) return false; root.classList.remove('asleep'); mood('wow', 900);
    setTimeout(() => { mood('wave', 2200); if (!byTap && Date.now() - sleptAt > 2500) welcomeBack(); }, 900); return true; }
  function welcomeBack() { const f = readForm(); const started = f && (f.name || '').trim();
    once('welcomeback', () => say(started ? `Oh! You're back 😊💗 Your progress is saved, so you can pick up right where you left off.<br><button type="button" class="dz-act" data-go="start">Continue my page</button>` : 'Oh! You\'re back 😊💗 Tap me if you need anything!', { force: true, mood: 'wave', ms: 9000 })); }
  const QUIET = 150000;
  const stir = () => { clearTimeout(quietT); if (root.classList.contains('asleep') && Date.now() - sleptAt > 2200) wake(false); quietT = setTimeout(sleep, QUIET); };
  ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((ev) => addEventListener(ev, stir, { passive: true }));
  if (matchMedia('(pointer:fine)').matches) addEventListener('mousemove', () => { if (root.classList.contains('asleep') && Date.now() - sleptAt > 4000) stir(); }, { passive: true });
  const lastVisit = +store.get('dz-visit') || 0; store.set('dz-visit', String(Date.now()));
  const returning = lastVisit && Date.now() - lastVisit > 20 * 60e3 && !ss.get('dz-awake'); ss.set('dz-awake', '1');
  if (returning) root.dataset.ret = '1';
  if (returning && !calm) { sleep(); sleptAt = Date.now(); }
  quietT = setTimeout(sleep, QUIET);
  /* hello on the home page, once per visit */
  let busy = false; document.addEventListener('focusin', (e) => { if (e.target.closest && e.target.closest('#f')) busy = true; });
  setTimeout(() => !busy && !root.classList.contains('asleep') && !(+store.get('dz-visit') && returningVisit()) && once('hello', () => say('Hi! I\'m Dearie 💗 Making something for someone special? Tap me if you have any questions!', { force: true, mood: 'wave', ms: 9000 })), 7000);

  function returningVisit() { return root.dataset.ret === '1'; }
  if (isHidden()) root.classList.add('gone');
  document.body.appendChild(root);
  window.Dearie = { say, mood, open: openChat, ask };
})();
