/* Dearest Wish Week: snow + festive logo (+ a staging tag when not on fromdearest.tech) */
(function(){
  var RM=matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* festive animated logo in the top bar */
  var nm=document.getElementById('navmark');
  if(nm){var im=new Image();im.src='assets/festive/logo-festive.webp';im.alt='';im.className='fest-logo';im.width=40;im.height=47;
    im.onload=function(){nm.replaceWith(im)};}
  var hm=document.getElementById('heroMain');if(hm){var h=new Image();h.src='assets/festive/hat.webp';h.alt='';h.className='fest-hat';hm.appendChild(h)}
  /* secret wishes open at midnight, 25 Dec (IST) */
  var sb=document.getElementById('wwSecretBtn');
  if(sb){var AT=Date.parse('2026-12-25T00:00:00+05:30');(function t(){var ms=AT-Date.now();if(ms<=0){sb.textContent='Send a secret wish · ₹99';return}
    var h=Math.floor(ms/3600000),m=Math.floor(ms%3600000/60000);sb.textContent='🔒 Opens at midnight · in '+(h?h+'h ':'')+m+'m';setTimeout(t,30000)})()}
  /* staging tag */
  if(location.hostname!=='fromdearest.tech'&&location.hostname!=='www.fromdearest.tech'){
    var m=document.createElement('meta');m.name='robots';m.content='noindex,nofollow';document.head.appendChild(m);
    var b=document.createElement('div');b.className='stagebar';b.innerHTML='<i></i>Staging preview · not the live site';document.body.appendChild(b);
  }
  /* string lights for the Wish Week section */
  var L=document.querySelector('.ww-lights');
  if(L){var cols=['#ffd36e','#ff6f91','#8fe3b0','#9fd0ff','#ffb36b'],n=24,svg='<svg viewBox="0 0 1200 46" preserveAspectRatio="none"><path d="M0 6 Q25 26 50 6 '+Array.from({length:n-1},function(_,k){return 'T'+(k+2)*50+' 6'}).join(' ')+'" fill="none" stroke="rgba(255,255,255,.35)" stroke-width="1.5"/>';
    for(var k=0;k<n;k++){var cx=k*50+25,c=cols[k%cols.length];svg+='<g class="bulb" style="animation-delay:'+(-(k*0.37)%2.4).toFixed(2)+'s"><circle cx="'+cx+'" cy="21" r="9" fill="'+c+'" opacity=".28"/><rect x="'+(cx-4)+'" y="13" width="8" height="12" rx="4" fill="'+c+'"/></g>'}
    L.innerHTML=svg+'</svg>'}
  if(RM)return;
  /* snowfall: white on dark sections, rosy flakes with a white heart on light ones so they show everywhere */
  var c=document.createElement('canvas');c.id='snow';c.setAttribute('aria-hidden','true');document.body.appendChild(c);
  var x=c.getContext('2d'),W,H,DPR=Math.min(2,devicePixelRatio||1),F=[],dark=[];
  function lum(col){var m=col.match(/[\d.]+/g);if(!m||(m.length>3&&+m[3]<.5))return -1;return (.299*m[0]+.587*m[1]+.114*m[2])/255}
  var blocks=[].slice.call(document.querySelectorAll('body > nav, body > header, body > section, body > footer, body > div, body > main'));
  function mapDark(){dark=[];blocks.forEach(function(b){var l=lum(getComputedStyle(b).backgroundColor);var bg=getComputedStyle(b).backgroundImage;
      if((l>=0&&l<.4)||(l<0&&bg!=='none'&&b.id==='wishweek')){var r=b.getBoundingClientRect();if(r.bottom>0&&r.top<H)dark.push([r.top,r.bottom])}})}
  function isDark(y){for(var i=0;i<dark.length;i++)if(y>=dark[i][0]&&y<=dark[i][1])return true;return false}
  function size(){W=innerWidth;H=innerHeight;c.width=W*DPR;c.height=H*DPR;x.setTransform(DPR,0,0,DPR,0,0);mapDark()}
  size();addEventListener('resize',size);
  var N=innerWidth<700?12:24;
  function flake(top){var k=Math.random();return{x:Math.random()*W,y:top?-14:Math.random()*H,r:Math.random()*2.6+1.8,s:Math.random()*.6+.4,d:Math.random()*6.28,t:k<.3?'star':'dot',rot:Math.random()*6.28,vr:(Math.random()-.5)*.01,a:Math.random()*.35+.6}}
  for(var i=0;i<N;i++)F.push(flake(false));
  var last=scrollY,wind=0,mapT=0;
  addEventListener('scroll',function(){var y=scrollY,d=y-last;last=y;wind=Math.max(-3,Math.min(3,wind+d*.02))},{passive:true});
  function star(f,col,lw){x.save();x.translate(f.x,f.y);x.rotate(f.rot);x.strokeStyle=col;x.lineWidth=lw;x.lineCap='round';var R=f.r*2.6;
    for(var k=0;k<6;k++){x.rotate(Math.PI/3);x.beginPath();x.moveTo(0,0);x.lineTo(0,R);x.moveTo(0,R*.55);x.lineTo(R*.25,R*.78);x.moveTo(0,R*.55);x.lineTo(-R*.25,R*.78);x.stroke()}x.restore()}
  function draw(t){
    if(t-mapT>400){mapT=t;mapDark()}
    x.clearRect(0,0,W,H);wind*=.95;
    for(var i=0;i<F.length;i++){var f=F[i];
      f.y+=f.s+Math.abs(wind)*.15;f.x+=Math.sin(t/1600+f.d)*.35+wind*.3;f.rot+=f.vr;
      if(f.y>H+14||f.x<-20||f.x>W+20){F[i]=flake(true);continue}
      var dk=isDark(f.y);x.globalAlpha=f.a;
      if(f.t==='star'){star(f,dk?'#fff':'rgba(214,112,146,.75)',dk?1.2:1.5)}
      else if(f.t==='px'){var z=f.r*2.3;if(dk){x.fillStyle='rgba(249,198,211,.9)';x.fillRect(f.x-z/2-1.5,f.y-z/2-1.5,z+3,z+3);x.fillStyle='#fff';x.fillRect(f.x-z/2,f.y-z/2,z,z)}else{x.fillStyle='rgba(222,128,158,.6)';x.fillRect(f.x-z/2,f.y-z/2,z,z);x.fillStyle='#fff';x.fillRect(f.x-z/2+1.5,f.y-z/2+1.5,z/2,z/2)}}
      else{x.beginPath();x.arc(f.x,f.y,f.r,0,6.283);
        if(dk){x.fillStyle='#fff';x.fill()}else{x.fillStyle='rgba(222,128,158,.55)';x.fill();x.beginPath();x.arc(f.x-f.r*.25,f.y-f.r*.25,f.r*.45,0,6.283);x.fillStyle='rgba(255,255,255,.9)';x.fill()}}
    }
    x.globalAlpha=1;requestAnimationFrame(draw)}
  requestAnimationFrame(draw);
  document.addEventListener('visibilitychange',function(){c.style.display=document.hidden?'none':''});
})();
