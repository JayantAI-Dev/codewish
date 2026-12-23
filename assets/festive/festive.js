/* Dearest Wish Week: snow + festive logo (+ a staging tag when not on fromdearest.tech) */
(function(){
  var RM=matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* festive animated logo in the top bar */
  var nm=document.getElementById('navmark');
  if(nm){var im=new Image();im.src='assets/festive/logo-festive.webp';im.alt='';im.className='fest-logo';im.width=40;im.height=47;
    im.onload=function(){nm.replaceWith(im)};}
  var hm=document.getElementById('heroMain');if(hm){var h=new Image();h.src='assets/festive/hat.webp';h.alt='';h.className='fest-hat';hm.appendChild(h)}
  /* staging tag */
  if(location.hostname!=='fromdearest.tech'&&location.hostname!=='www.fromdearest.tech'){
    var m=document.createElement('meta');m.name='robots';m.content='noindex,nofollow';document.head.appendChild(m);
    var b=document.createElement('div');b.className='stagebar';b.innerHTML='<i></i>Staging preview · not the live site';document.body.appendChild(b);
  }
  if(RM)return;
  /* snowfall: soft round flakes + a few pixel flakes, like the logo */
  var c=document.createElement('canvas');c.id='snow';c.setAttribute('aria-hidden','true');document.body.appendChild(c);
  var x=c.getContext('2d'),W,H,DPR=Math.min(2,devicePixelRatio||1),F=[];
  function size(){W=innerWidth;H=innerHeight;c.width=W*DPR;c.height=H*DPR;x.setTransform(DPR,0,0,DPR,0,0)}
  size();addEventListener('resize',size);
  var N=Math.round(Math.min(90,Math.max(35,innerWidth/16)));
  function flake(top){return{x:Math.random()*W,y:top?-10:Math.random()*H,r:Math.random()*2.8+1.6,s:Math.random()*.6+.35,d:Math.random()*6.28,px:Math.random()<.18,a:Math.random()*.5+.45}}
  for(var i=0;i<N;i++)F.push(flake(false));
  var last=0,wind=0;
  addEventListener('scroll',function(){var y=scrollY,d=y-last;last=y;wind=Math.max(-3,Math.min(3,wind+d*.02))},{passive:true});
  function draw(t){
    x.clearRect(0,0,W,H);wind*=.95;
    for(var i=0;i<F.length;i++){var f=F[i];
      f.y+=f.s+Math.abs(wind)*.15;f.x+=Math.sin(t/1600+f.d)*.35+wind*.3;
      if(f.y>H+10||f.x<-20||f.x>W+20){F[i]=flake(true);continue}
      x.globalAlpha=f.a;
      if(f.px){var z=f.r*2.4;x.fillStyle='#f9c6d3';x.fillRect(f.x-z/2-1,f.y-z/2-1,z+2,z+2);x.fillStyle='#fff';x.fillRect(f.x-z/2,f.y-z/2,z,z)}
      else{x.fillStyle='#fff';x.shadowColor='rgba(163,23,74,.55)';x.shadowBlur=4;x.beginPath();x.arc(f.x,f.y,f.r,0,6.283);x.fill();x.shadowBlur=0}
    }
    x.globalAlpha=1;requestAnimationFrame(draw)}
  requestAnimationFrame(draw);
  document.addEventListener('visibilitychange',function(){c.style.display=document.hidden?'none':''});
})();
