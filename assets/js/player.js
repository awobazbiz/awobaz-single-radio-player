(function(){
  'use strict';
  const one=(el,s)=>el.querySelector(s);
  function init(root){
    let cfg={};
    try{cfg=JSON.parse(root.dataset.config||'{}');}catch(e){return;}
    const audio=one(root,'[data-asrp-audio]');
    const toggle=one(root,'[data-asrp-toggle]');
    const now=one(root,'[data-asrp-now]');
    const art=one(root,'[data-asrp-art]');
    const mute=one(root,'[data-asrp-mute]');
    const volume=one(root,'[data-asrp-volume]');
    const share=one(root,'[data-asrp-share]');
    if(!audio||!cfg.stream)return;

    const labels=(window.ASRP&&ASRP.labels)||{};
    audio.src=cfg.stream;
    audio.volume=.85;

    function setPlaying(on){
      root.classList.toggle('is-playing',!!on);
      if(on)root.classList.remove('is-error');
      if(toggle)toggle.setAttribute('aria-label',on?(labels.pause||'Pause radio'):(labels.play||'Play radio'));
    }
    function play(){
      const result=audio.play();
      if(result&&typeof result.catch==='function')result.catch(function(){setPlaying(false);});
    }

    if(toggle)toggle.addEventListener('click',function(){audio.paused?play():audio.pause();});
    audio.addEventListener('playing',function(){setPlaying(true);});
    audio.addEventListener('pause',function(){setPlaying(false);});
    audio.addEventListener('waiting',function(){root.classList.add('is-loading');});
    audio.addEventListener('canplay',function(){root.classList.remove('is-loading');});
    audio.addEventListener('error',function(){
      root.classList.add('is-error');
      setPlaying(false);
      if(now)now.textContent=labels.unavailable||'Stream unavailable';
    });

    if(volume)volume.addEventListener('input',function(){audio.volume=Number(volume.value);audio.muted=false;if(mute)mute.classList.remove('is-muted');});
    if(mute)mute.addEventListener('click',function(){audio.muted=!audio.muted;mute.classList.toggle('is-muted',audio.muted);});

    if(share)share.addEventListener('click',async function(){
      const data={title:cfg.name||document.title,text:'Listen live to '+(cfg.name||'this radio station'),url:cfg.website||window.location.href};
      try{
        if(navigator.share){await navigator.share(data);}
        else if(navigator.clipboard){await navigator.clipboard.writeText(data.url);share.setAttribute('aria-label',labels.copied||'Link copied');}
      }catch(e){}
    });

    async function metadata(){
      if(!window.ASRP||!ASRP.rest)return;
      try{
        const response=await fetch(ASRP.rest,{credentials:'same-origin',cache:'no-store'});
        if(!response.ok)return;
        const data=await response.json();
        if(data&&data.available){
          if(now)now.textContent=data.text||[data.artist,data.title].filter(Boolean).join(' — ');
          if(art&&data.art){
            let img=art.querySelector('img');
            if(!img){img=document.createElement('img');img.alt=cfg.name||'Station artwork';art.insertBefore(img,art.firstChild);}
            if(img.src!==data.art)img.src=data.art;
          }
        }else if(now&&!root.classList.contains('is-playing')){
          now.textContent=labels.ready||'Tap play to listen';
        }
      }catch(e){}
    }

    metadata();
    window.setInterval(metadata,15000);
    if(cfg.autoplay)window.setTimeout(play,220);
  }
  function start(){document.querySelectorAll('[data-asrp]').forEach(init);}
  document.readyState==='loading'?document.addEventListener('DOMContentLoaded',start):start();
})();
