/* Dearest: a quick draft written in the browser from the visitor's prompt.
   Used when the AI writer is not available (no key yet, busy, offline, or the GitHub staging copy). */
(function(){
var EMO=[[/cat|kitten|meow/,'🐱'],[/dog|puppy|doggo/,'🐶'],[/chai|tea/,'☕'],[/coffee/,'☕'],[/k-?drama|series|netflix|show/,'📺'],[/movie|film|cinema/,'🎬'],[/song|music|arijit|playlist|sing/,'🎧'],[/cricket/,'🏏'],[/football|soccer/,'⚽'],[/travel|trip|travell/,'✈️'],[/beach|goa|sea/,'🏖️'],[/mountain|trek|hill/,'🏔️'],[/sunset/,'🌅'],[/rain|monsoon/,'🌧️'],[/biryani/,'🍛'],[/pizza/,'🍕'],[/maggi|noodle/,'🍜'],[/chocolate/,'🍫'],[/ice ?cream/,'🍦'],[/cake|bak/,'🧁'],[/food|eat|foodie/,'🍜'],[/book|read/,'📚'],[/danc/,'💃'],[/gym|workout|fitness/,'💪'],[/art|paint|draw/,'🎨'],[/photo|camera/,'📷'],[/gam(e|ing)|pubg|bgmi/,'🎮'],[/shop/,'🛍️'],[/flower|plant|garden/,'🌸'],[/star|moon|sky/,'🌙']];
function emo(s,d){s=(s||'').toLowerCase();for(var i=0;i<EMO.length;i++)if(EMO[i][0].test(s))return EMO[i][1];return d||'💗'}
var REL=['best friend','bestie','bff','sister','sis','didi','brother','bro','bhai','wife','husband','girlfriend','boyfriend','fiance','fiancee','mom','mother','mummy','maa','dad','father','papa','friend','teacher','colleague','boss','partner','love','cousin','grandma','grandpa','nani','dadi','son','daughter','team','manager','mentor','roommate'];
var STOP=/^(Son|Son's|Daughter|Kid|Baby|Spiderman|Spider|Marvel|Avengers|Batman|Superman|Hulk|Iron|Frozen|Elsa|Barbie|Disney|Pokemon|Minecraft|Party|Invitation|Invite|RSVP|Venue|Games|Please|To|Confirm|There|Join|Theme|I|I'm|Im|My|Me|We|She|He|They|Her|His|Our|The|A|An|And|But|For|From|To|In|On|At|Of|With|Happy|Birthday|Anniversary|Sorry|Thank|Thanks|Make|Create|Page|Website|Surprise|Proposal|Please|Want|Who|Is|Was|Loves|Likes|This|That|It|So|Very|Mrs|Mr|Ms|Dr|Miss|Sir|Ma'am|Mam|College|School|Office|Jaipur|Mumbai|Delhi|Pune|Goa|Bangalore|Bengaluru|Hyderabad|Chennai|Kolkata|Vizag|Christmas|Diwali|January|February|March|April|May|June|July|August|September|October|November|December|Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday|Arijit|Netflix|K-drama|KDrama)$/;
function cap(s){return s.charAt(0).toUpperCase()+s.slice(1)}
function ord(n){n=+n;var s=['th','st','nd','rd'],v=n%100;return n+(s[(v-20)%10]||s[v]||s[0])}
var MON={jan:1,feb:2,mar:3,apr:4,may:5,jun:6,jul:7,aug:8,sep:9,oct:10,nov:11,dec:12};
function pad(n){return String(n).padStart(2,'0')}
function findDate(l){var m=l.match(/\b(\d{1,2})(?:st|nd|rd|th)?\s+(?:of\s+)?(jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)[a-z]*\.?,?\s*((?:20)\d{2})?/)||null,d,mo,y;
  if(m){d=+m[1];mo=MON[m[2]];y=m[3]}else{m=l.match(/\b(jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)[a-z]*\.?\s+(\d{1,2})(?:st|nd|rd|th)?,?\s*((?:20)\d{2})?/);if(m){mo=MON[m[1]];d=+m[2];y=m[3]}else{m=l.match(/\b(\d{1,2})[\/.-](\d{1,2})[\/.-]((?:20)?\d{2})\b/);if(m){d=+m[1];mo=+m[2];y=m[3].length===2?'20'+m[3]:m[3]}}}
  if(!d||!mo||d>31||mo>12)return '';var now=new Date();if(!y){y=now.getFullYear();if(new Date(y,mo-1,d)<now)y++}return y+'-'+pad(mo)+'-'+pad(d)}
function findTime(l){var m=l.match(/\b(\d{1,2})(?::|\.)?(\d{2})?\s*(am|pm)\b/);if(!m)return '';return (+m[1])+(m[2]?':'+m[2]:':00')+' '+m[3].toUpperCase()}
/* characters belong to their owners: we make an original look in the same spirit and tell the customer why */
var CHAR=[[/spider|marvel|avenger|iron ?man|hulk|captain america|thor\b|batman|superman|justice league|dc comics|super ?hero/,'hero','superhero'],[/frozen|elsa|disney|princess|barbie|cinderella|moana|encanto/,'candy','princess'],[/pok[eé]mon|pikachu|minecraft|paw patrol|peppa|doraemon|chhota bheem|cocomelon|bluey|mickey|minnie|harry potter|hogwarts|star wars/,'','character']];
function charTheme(l){for(var i=0;i<CHAR.length;i++){var m=l.match(CHAR[i][0]);if(m)return {theme:CHAR[i][1],word:m[0],kind:CHAR[i][2]}}return null}
window.localDraft=function(prompt){
  var p=String(prompt||'').trim(),l=p.toLowerCase();
  var invite=/invit|rsvp|confirm (your|the)? ?(presence|attendance)|confirm if|join us|you are invited|you're invited|venue|housewarming|griha|baby shower|reunion|get.?together|puja|pooja|ceremony|kitty party|naming ceremony|mundan/.test(l)||(/\bparty\b/.test(l)&&!/surprise/.test(l));
  var occ=invite?'Party invite':/propos|marry me|ask (her|him) out|be my (girlfriend|boyfriend|valentine)/.test(l)?'Proposal':/anniversar/.test(l)?'Anniversary':/sorry|apolog|forgive/.test(l)?'Apology':/farewell|retir|leaving|goodbye|thank/.test(l)?'Farewell & thank you':/congrat|graduat|promotion|new job|passed|result|topped|clear(ed)? (the )?exam/.test(l)?'Congratulations':/birthday|bday|b'day|turns? \d|turning \d/.test(l)?'Birthday surprise':/best ?friend|bestie|bff|friendship/.test(l)?'Best friend':'Birthday surprise';
  var KID=p.match(/\b(?:[Ss]on|[Dd]aughter|[Kk]id|[Bb]aby|[Bb]oy|[Gg]irl|[Nn]ephew|[Nn]iece|[Ll]ittle one)(?:'s)?(?:\s+(?:birthday|bday|party|named|called|is))*,?\s+([A-Z][a-z]{1,15})\b/);
  var rel='';for(var i=0;i<REL.length;i++){if(new RegExp('\\b(my|our) '+REL[i]+'\\b').test(l)){rel=REL[i];break}}
  var to=KID&&!STOP.test(KID[1])?KID[1]:'',m=to?null:p.match(/\b(?:for|to)\s+(?:my |our )?(?:[a-z]+ ){0,2}([A-Z][a-z]{1,15})\b/);if(m&&!STOP.test(m[1].replace(/'s$/,'')))to=m[1];
  if(!to){var caps=p.match(/\b[A-Z][a-z]{2,15}\b(?!')/g)||[];for(var j=0;j<caps.length;j++)if(!STOP.test(caps[j])){to=caps[j];break}}
  if(!to)to=rel?cap(rel==='sis'?'Sis':rel):'You';
  var from='',fm=p.match(/\b(?:[Ff]rom|[Ll]ove,?|[Ss]igned|[Rr]egards,?|[Bb]y)\s+([A-Z][a-z]{1,15})\b/)||p.match(/\b(?:i'?m|my name is)\s+([A-Z][a-z]{1,15})\b/i);if(fm&&fm[1]!==to&&!STOP.test(fm[1]))from=cap(fm[1]);
  var age=(l.match(/\bturn(?:s|ing)? (\d{1,2})\b/)||l.match(/\b(\d{1,2})(?:st|nd|rd|th)? (?:birthday|bday)\b/)||[])[1];
  var yrs=(l.match(/\b(\d{1,2})(?:st|nd|rd|th)? (?:anniversary|year)/)||[])[1];
  var met=(l.match(/\b(?:since|in|from) ((?:19|20)\d{2})\b/)||l.match(/\b((?:19|20)\d{2})\b/)||[])[1];
  var likes=[];var lm=l.match(/(?:loves?|likes?|obsessed with|into|crazy about|fan of)\s+([^.!?]+)/);if(lm)likes=lm[1].split(/,|\band\b|&/).map(function(s){return s.replace(/\b(she|he|they|but|we|so|too|also|a lot|lot|really|very)\b.*$/,'').trim()}).filter(function(s){return s&&s.length<28}).slice(0,3);
  var L0=likes[0]||'',L1=likes[1]||'',L2=likes[2]||'';
  var S=from,T=to==='You'?'you':to;
  var d={occasion:occ,to:to,from:S,sign:S||'Me',vibe:'Fun and playful',theme:'rose',kicker:'',heading:'',subheading:'',closing:'',ask:null,sections:[],
    count:{label:'',date:met?met+'-01-01':'',mode:'since',kicker:'',after:''},cake:{candles:5,wish:'✨ Wish granted! ✨'},
    reasons:{title:'',items:[]},memories:{title:'Remember these?',items:[]},quiz:{title:'How well do you know me?',items:[]},scratch:{title:'',prize:'',detail:'',emoji:'🎁'},letter:''};
  var mem=[{emoji:'📸',caption:met?'Where it began, '+met:'The very beginning',note:'Swap in a photo of your first memory together. This is where the story starts.'},{emoji:emo(L0,'😂'),caption:L0?cap(L0)+' days':'That one day',note:L0?'Every time I see anything '+L0+', I think of you.':'The day we laughed so hard we couldn\'t breathe.'},{emoji:emo(L1,'🌙'),caption:'Late-night talks',note:'Hours of talking about everything and nothing. My favourite kind of night.'},{emoji:'🫶',caption:'Us, today',note:'Still my favourite person to do absolutely nothing with.'}];
  var quiz=[{q:'What do I love most about you?',options:['Your laugh','Your patience','Honestly, everything'],answer:2,right:'Correct. Obviously 😌',wrong:'Close, but it\'s everything 😌'},{q:L0?'Which one is '+T+' more obsessed with?':'What would '+T+' choose on a lazy Sunday?',options:L0?[cap(L0),'Sleeping in','Me 😇']:['Sleeping till noon','A long walk','Food. Lots of food.'],answer:0,right:'You know it 😄',wrong:'Hint: think again 😄'},{q:'Who texts first, usually?',options:['Me, always','You, always','Whoever misses the other more'],answer:2,right:'Aww, correct 🥹',wrong:'The real answer is cuter 🥹'}];
  if(occ==='Birthday surprise'){d.theme='rose';d.kicker='A page made just for you';d.heading=age?'Happy '+ord(age)+',':'Happy birthday,';d.subheading='Pop, tap and scroll. Everything here is for you.';d.closing='Here\'s to your best year yet 🎂';d.sections=['cake','reasons','scratch'];
    d.cake.candles=age?Math.min(9,Math.max(3,Math.round(age/5))):5;d.count={label:'You\'ve been making the world brighter for',date:'',mode:'since',kicker:'Fun fact',after:'days. And counting.'};
    d.reasons={title:'Reasons you\'re my favourite person',items:[{emoji:'😂',text:'You laugh at my worst jokes, every single time'},{emoji:emo(L0,'☕'),text:L0?'Your love for '+L0+' is honestly adorable':'You remember exactly how I like my chai'},{emoji:'🌧️',text:'You turn bad days into "remember that day?"'},{emoji:emo(L1,'🎧'),text:L1?'Nobody gets as excited about '+L1+' as you':'Your playlists. Enough said.'},{emoji:'🫶',text:'You show up. Always. No questions asked.'}]};
    d.scratch={title:'Scratch to see your gift',prize:'A day of your choice',detail:L0?'Plus all the '+L0+' you want 🎉':'Anything you want, I\'m paying 🎉',emoji:'🎁'};
    d.letter='Dear '+T+',\n\nHappy birthday! Thank you for every laugh, every late-night talk and every time you believed in me before I did.\n\nI hope this year gives you everything you keep giving everyone else.\n\nNow go have the best day ever.'}
  else if(occ==='Anniversary'){d.theme='rose';d.vibe='Romantic';d.kicker=yrs?ord(yrs)+' anniversary':'Our anniversary';d.heading=yrs?yrs+' years with you,':'Happy anniversary,';d.subheading='Every chapter is better with you in it.';d.closing='Here\'s to forever, and then some 💞';d.sections=['count','memories','reasons'];
    d.count={label:'Days I\'ve been lucky enough to call you mine',date:met?met+'-01-01':'',mode:'since',kicker:'Since day one',after:'days. My favourite number.'};
    d.reasons={title:'Things I love about you',items:[{emoji:'☀️',text:'How you make ordinary days feel special'},{emoji:'😂',text:'Your laugh, especially at your own jokes'},{emoji:emo(L0,'🍜'),text:L0?'Your love for '+L0:'How you always save me the last bite'},{emoji:'🏡',text:'With you, anywhere feels like home'},{emoji:'💞',text:'You still give me butterflies'}]};
    d.scratch={title:'One more surprise',prize:'Dinner date',detail:'This Saturday. Dress up 🥂',emoji:'🥂'};
    d.letter='My love,\n\nAnother year of you, and somehow I love you more than the last. Thank you for the patience, the laughter and the quiet moments I would not trade for anything.\n\nHere\'s to every year still to come.'}
  else if(occ==='Proposal'){d.theme='midnight';d.vibe='Romantic';d.kicker='Something I\'ve been meaning to ask';d.heading='Hey, it\'s you,';d.subheading='Take your time. Scroll slowly. There\'s a question at the end.';d.sections=['memories','reasons','quiz'];
    d.ask={question:'So… will you marry me, '+T+'?',yes:'Yes! 💍',no:'No',after:'You just made me the happiest person alive 💞'};
    d.reasons={title:'Why it\'s always been you',items:[{emoji:'✨',text:'You make the world feel softer'},{emoji:'😂',text:'Nobody makes me laugh like you do'},{emoji:emo(L0,'🌅'),text:L0?'Even '+L0+' is better with you':'Every sunset is better with you'},{emoji:'🫶',text:'You love me on my worst days too'},{emoji:'💍',text:'I can\'t imagine a future without you'}]};
    d.scratch={title:'A little hint',prize:'Look up 👀',detail:'I\'m right here',emoji:'💍'};
    d.letter='Dear '+T+',\n\n'+(met?'Since '+met+', ':'')+'you have been my favourite part of every single day. I have rehearsed this a hundred times and it still makes me nervous.\n\nSo I made you this, to ask properly.'}
  else if(occ==='Best friend'){d.theme='sunshine';d.kicker='For my partner in crime';d.heading='Hey bestie,';d.subheading='You\'re stuck with me forever. Here\'s proof.';d.closing='Best friends, forever. No refunds 😂';d.sections=['quiz','memories','scratch'];
    d.reasons={title:'Why you\'re the best',items:[{emoji:'😂',text:'Our inside jokes nobody else gets'},{emoji:emo(L0,'☕'),text:L0?'Your '+L0+' obsession':'Chai at 2am, always'},{emoji:'🤫',text:'You keep all my secrets (I hope)'},{emoji:'🫂',text:'You answer every call, even at 3am'},{emoji:'🌟',text:'You make me braver'}]};
    d.scratch={title:'Scratch for your treat',prize:L0?cap(L0)+' on me':'Treat on me',detail:'Anytime you want. Valid forever 🎉',emoji:emo(L0,'🍕')};
    d.letter='Hey '+T+',\n\nI don\'t say it enough, so here it is in writing: thank you for being my person. For the laughs, the gossip, the advice I never take, and for always picking up.\n\nLife is so much better with you in it.'}
  else if(occ==='Apology'){d.theme='cream';d.vibe='Emotional and heartfelt';d.kicker='I owe you this';d.heading='I\'m really sorry,';d.subheading='No excuses. Just a few things I should have said sooner.';d.sections=['reasons','memories','scratch'];
    d.ask={question:'Will you forgive me, '+T+'?',yes:'Okay, I forgive you 🫶',no:'Not yet',after:'Thank you. I promise to do better 🫶'};
    d.reasons={title:'Things I should have said',items:[{emoji:'🥺',text:'You didn\'t deserve that, and I know it'},{emoji:'🫶',text:'You matter more to me than being right'},{emoji:'🌱',text:'I\'m learning, and I\'ll keep trying'},{emoji:emo(L0,'☕'),text:L0?'Next '+L0+' is on me. And the one after':'I miss our chai breaks'},{emoji:'💛',text:'I\'m grateful you\'re in my life'}]};
    d.scratch={title:'A peace offering',prize:L0?cap(L0)+' + a hug':'Your favourite treat',detail:'Redeem anytime, no questions 🤝',emoji:'🕊️'};
    d.letter='Dear '+T+',\n\nI\'ve been thinking about what happened, and I\'m truly sorry. You deserved better from me.\n\nI don\'t want to lose what we have. I hope this page tells you how much you mean to me.'}
  else if(occ==='Farewell & thank you'){d.theme='forest';d.vibe='Emotional and heartfelt';d.kicker='With love and gratitude';d.heading='Thank you,';d.subheading='For everything you taught us, and everything you were.';d.closing='Wherever you go next, they\'re lucky to have you 🌻';d.sections=['memories','reasons','scratch'];
    d.reasons={title:'What you meant to us',items:[{emoji:'🌱',text:'You believed in us before we did'},{emoji:'😂',text:'You made even Mondays fun'},{emoji:'💡',text:'You taught us more than you know'},{emoji:'🤝',text:'You always had time for us'},{emoji:'🌻',text:'You leave the place a little kinder'}]};
    d.scratch={title:'A small thank-you',prize:'A lifetime of gratitude',detail:'And an open invite, always 🌻',emoji:'🌻'};
    d.letter='Dear '+T+',\n\nIt\'s hard to say goodbye to someone who made such a difference. Thank you for your patience, your kindness and every lesson along the way.\n\nWe\'ll miss you more than this page can say.'}
  else if(occ==='Party invite'){var date=findDate(l),time=findTime(l),kid=!!KID||/son|daughter|kid|child/.test(l);
    var ev=/housewarming|griha/.test(l)?'Housewarming':/baby shower/.test(l)?'Baby shower':/reunion/.test(l)?'Reunion':/puja|pooja/.test(l)?'Puja':/naming ceremony/.test(l)?'Naming ceremony':/kitty/.test(l)?'Kitty party':/anniversar/.test(l)?'Anniversary party':/get.?together/.test(l)?'Get-together':/birthday|bday/.test(l)?'':'Party';
    d.theme='candy';d.kicker='You\'re invited!';d.heading=age?T+' turns '+age+'!':'Join us to celebrate';d.to=age?'':to;if(!age)d.to=to+(/birthday|bday/.test(l)?'\'s birthday':'');d.subheading=kid?'Cake, games, laughter and a whole lot of fun. Bring the family!':'Food, music, games and good people. Don\'t miss it!';d.closing='See you there! 🎉';
    d.sections=['event','highlights','rsvp'];d.gateLine=(to==='You'?'A party':to+'\'s '+(age?ord(age)+' ':'')+(/birthday|bday/.test(l)?'birthday ':'')+'party')+' 🎉';
    d.event={kicker:'Save the date',title:'When & where',date:date,time:time,venue:'',note:''};
    var hi=[];if(/game|fun|activit/.test(l))hi.push({emoji:'🎯',text:kid?'Games for the kids':'Fun games'});if(/parent|adult|mom|dad/.test(l))hi.push({emoji:'🏆',text:'Games for parents too!'});hi.push({emoji:'🎂',text:'Cake cutting'});if(/magic|tattoo|bounc|dj|music|danc/.test(l))hi.push({emoji:'🎶',text:/dj|music|danc/.test(l)?'Music & dancing':'Fun surprises'});if(/food|dinner|lunch|snack|buffet/.test(l)||hi.length<4)hi.push({emoji:'🍕',text:'Yummy food & snacks'});if(hi.length<4)hi.push({emoji:'🎁',text:'Return gifts'});
    d.highlights={kicker:'What\'s happening',title:'The plan',sub:'',items:hi.slice(0,6)};
    d.rsvp={title:'Will you be there?',sub:'Please confirm a few days before so we can plan the fun',phone:'',button:'✅ Send my RSVP'};
    d.cake={candles:age?Math.min(9,+age):5,wish:'✨ Wish granted! ✨'};
    if(ev){var who=to!=='You'&&/shower|naming|anniversar/.test(ev.toLowerCase())?to+'\'s ':'';d.heading='Join us for';d.to=who+ev.toLowerCase().replace(/^./,function(c){return who?c:c.toUpperCase()});d.gateLine=(who+ev)+' 🎉';d.subheading=/housewarming/i.test(ev)?'Our new home is ready, and it isn\'t home until you visit!':/shower/i.test(ev)?'A little one is on the way! Come celebrate with games, food and lots of love.':/puja/i.test(ev)?'Join us for the puja and blessings, followed by prasad and lunch.':'Good food, good people and lots of fun. Don\'t miss it!';
      if(/housewarming|puja/i.test(ev))d.theme='festive';d.motifEmojis=/shower/i.test(ev)?['🍼','👶','🎀','🧸']:/housewarming/i.test(ev)?['🏡','🪔','✨','🌼']:/puja/i.test(ev)?['🪔','🌼','✨','🙏']:null;d.highlights.items=d.highlights.items.filter(function(x){return !/Cake cutting|Return gifts/.test(x.text)||!/housewarming|puja/i.test(ev)})}
    d.letter='Dear friends and family,\n\nWe would love for you to join us '+(ev?'for our '+ev.toLowerCase():'as we celebrate '+(to==='You'?'this special day':to+(age?' turning '+age:'\'s birthday')))+'. It wouldn\'t be the same without you.\n\nCome hungry, come ready to play, and bring your best smiles!';d.sign=from||'The family';d.from=from}
  else{d.theme='ocean';d.kicker='Big news deserves a big page';d.heading='Congratulations,';d.subheading='You worked so hard for this. Take a bow.';d.closing='So, so proud of you 🎉';d.sections=['reasons','memories','scratch'];
    d.reasons={title:'Why you deserved this',items:[{emoji:'💪',text:'All those late nights finally paid off'},{emoji:'🌟',text:'You never gave up, even when it was hard'},{emoji:'🧠',text:'Smartest person I know (don\'t let it go to your head)'},{emoji:'🫶',text:'You stayed kind the whole way'},{emoji:'🚀',text:'And this is just the beginning'}]};
    d.scratch={title:'Your celebration',prize:'Party on me',detail:'Pick the place. I\'ll bring the cake 🎂',emoji:'🎉'};
    d.letter='Dear '+T+',\n\nI watched you work for this, and I couldn\'t be prouder. You earned every bit of it.\n\nNow go celebrate. You deserve it.'}
  if(!d.count.label)d.count={label:'Days of '+(occ==='Farewell & thank you'?'memories together':'having you in my life'),date:met?met+'-01-01':'',mode:'since',kicker:'Fun fact',after:'days. And counting.'};
  d.memories.items=mem;d.quiz.items=quiz;
  if(!d.gateLine)d.gateLine='For '+to;
  var ch=charTheme(l);if(ch){if(ch.theme)d.theme=ch.theme;d.notice='We can\'t use "'+cap(ch.word)+'" or its characters on a page (they\'re owned by their studio), so we made an original '+ch.kind+' look in the same spirit'+(ch.theme==='hero'?': comic bursts, halftone dots and a night skyline. ':'. ')+'You can switch themes anytime.'}
  if(/romantic|love/.test(l)&&d.vibe==='Fun and playful')d.vibe='Romantic';
  return toV2(d,l);
};
/* the in-browser writer thinks in occasions; the page engine wants a look and a list of blocks */
var CAT={'Party invite':'Something else','Birthday surprise':'Birthday surprise','Anniversary':'Anniversary','Proposal':'Proposal','Best friend':'Best friend','Apology':'Apology','Farewell & thank you':'Farewell & thank you','Congratulations':'Congratulations'};
var GATE={'Party invite':'🎈','Birthday surprise':'🎁','Anniversary':'💌','Proposal':'💍','Best friend':'🫶','Apology':'🕊️','Farewell & thank you':'🌻','Congratulations':'🎉'};
var MOT={'Anniversary':['❤️','💖','💕','💗'],'Proposal':['❤️','💖','💍','💕'],'Apology':['🌸','🌷','🕊️','🌼'],'Farewell & thank you':['🌻','✨','💐','⭐']};
function toV2(d,l){var o=d.occasion,inv=o==='Party invite',hero=d.theme==='hero',em=d.motifEmojis||MOT[o];
  var v={v:2,category:CAT[o]||'Something else',category_other:inv?(d.gateLine||'Party').replace(/ 🎉$/,'')+' invitation':'',theme:d.theme,font:'',palette:{},
    motif:hero?{kind:'bursts',dots:true,skyline:true,hint:'💥 Tap the bursts!',done:'💥 Hero level unlocked! Scroll down ↓'}:em?{kind:'emoji',emojis:em,hint:'✨ Tap them',done:'💞 Scroll down ↓'}:{kind:'balloons',hint:'🎈 Pop the balloons',done:'🎉 All popped! Scroll down ↓'},
    gate:{emoji:hero?'🦸':GATE[o]||'🎁',line:d.gateLine||('For '+d.to),sub:inv?(d.from?d.from+' invites you…':'You\'re invited…'):(d.from?d.from+' made something for you…':'Something special for you…'),button:'Tap to open'},
    hero:{kicker:d.kicker,heading:d.heading,name:d.to==='You'?'':d.to,sub:d.subheading},blocks:[],closing:{title:d.ask?'':d.closing,sub:d.ask?'':(d.sign?'— '+d.sign:'')},notice:d.notice||''};
  if(hero)v.font='Bangers';
  (d.sections||[]).forEach(function(k){var b=null;
    if(k==='count')b={type:'countdown',kicker:d.count.kicker,title:d.count.label,date:d.count.date,time:'',mode:d.count.mode,after:d.count.after};
    else if(k==='cake')b={type:'cake',title:'Make a wish…',candles:d.cake.candles,wish:d.cake.wish};
    else if(k==='reasons')b={type:'reasons',title:d.reasons.title,items:d.reasons.items};
    else if(k==='memories')b={type:'memories',title:d.memories.title,items:d.memories.items};
    else if(k==='quiz')b={type:'quiz',title:d.quiz.title,items:d.quiz.items};
    else if(k==='scratch')b={type:'scratch',title:d.scratch.title,emoji:d.scratch.emoji,prize:d.scratch.prize,detail:d.scratch.detail};
    else if(k==='event')b={type:'event',kicker:'Save the date',title:'When & where',name:d.gateLine.replace(/ 🎉$/,''),date:d.event.date,time:d.event.time,venue:d.event.venue,note:hero?'Come dressed as your favourite superhero! 🦸':''};
    else if(k==='highlights')b={type:'cards',kicker:'What\'s happening',title:'The plan',items:d.highlights.items.map(function(x){return {emoji:x.emoji,title:x.text,text:''}})};
    else if(k==='rsvp')b={type:'rsvp',kicker:'RSVP',title:d.rsvp.title,sub:d.rsvp.sub,phone:'',button:d.rsvp.button};
    if(b)v.blocks.push(b)});
  if(d.letter)v.blocks.push({type:'letter',kicker:inv?'From the family':'One last thing',title:inv?'A little note':'A little letter',body:d.letter,sign:d.sign});
  if(d.ask)v.blocks.push({type:'ask',question:d.ask.question,yes:d.ask.yes,no:d.ask.no,after:d.ask.after});
  if(inv&&hero)v.hero.sub='Calling all superheroes! Cake, games and a whole lot of fun. Parents, your mission awaits too 💪';
  return v}
})();
